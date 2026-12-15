<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * API client for wallet SSO links.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_accredible_wallet\local;

use block_accredible_wallet\event\api_request_failed;

/**
 * API client class for wallet SSO.
 *
 * Constructing this class never throws: callers get a wallet_link describing the
 * outcome, including the "not configured" case, so a misconfigured site cannot
 * break page rendering.
 *
 * @package    block_accredible_wallet
 * @copyright  Accredible <dev@accredible.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api_client {
    /** @var int Seconds to wait for the connection to be established. */
    const CONNECT_TIMEOUT = 5;

    /** @var int Seconds to wait for the whole request. */
    const REQUEST_TIMEOUT = 10;

    /**
     * @var string What the endpoint setting accepts: blank, or an https URL with no whitespace.
     *
     * The API key is sent to this endpoint, so plain http is refused. Core only treats a
     * setting's paramtype as a regex when it ends in "/", so there are no trailing
     * modifiers: (?i:) makes the scheme case insensitive, and \z, unlike $, does not
     * match before a final newline.
     */
    const ENDPOINT_PATTERN = '/^(?:(?i:https):\/\/\S+)?\z/';

    /** @var int Longest failure detail, in characters, that is logged. */
    const DETAIL_MAX_LENGTH = 255;

    /** @var string API base URL */
    private $apibase;

    /** @var string API key */
    private $apikey;

    /**
     * Constructor.
     * Reads API configuration from Moodle config.
     */
    public function __construct() {
        // The block's own settings win. Blank ones are resolved at request time, so a
        // change to mod_accredible's key or region reaches the block straight away.
        $apikey = get_config('block_accredible_wallet', 'apikey');
        $apibase = get_config('block_accredible_wallet', 'endpoint');

        if (empty($apikey)) {
            $apikey = self::inherited_api_key();
        }
        if (empty($apibase)) {
            $apibase = self::inherited_endpoint();
        }

        $this->apibase = empty($apibase) ? '' : rtrim($apibase, '/');
        $this->apikey = empty($apikey) ? '' : $apikey;
    }

    /**
     * The API key used when the block's own setting is blank.
     *
     * The mod_accredible plugin keeps its API key in core config ($CFG), not in its
     * plugin config. It is only ever read here, never written or copied.
     *
     * @return string The mod_accredible API key, or an empty string if there is none
     */
    public static function inherited_api_key() {
        global $CFG;

        return empty($CFG->accredible_api_key) ? '' : (string)$CFG->accredible_api_key;
    }

    /**
     * The endpoint used when the block's own setting is blank.
     *
     * Follows the region mod_accredible is configured for, which it also keeps in
     * core config, and defaults to the US endpoint when no region is set.
     *
     * @return string The API base URL
     */
    public static function inherited_endpoint() {
        global $CFG;

        return empty($CFG->is_eu) ? 'https://api.accredible.com/v1' : 'https://eu.api.accredible.com/v1';
    }

    /**
     * Whether usable API credentials were resolved.
     *
     * @return bool
     */
    public function is_configured() {
        return !empty($this->apikey) && !empty($this->apibase);
    }

    /**
     * Get wallet SSO URL for a user.
     *
     * @param string $email User email address
     * @param bool $embed Whether to embed the wallet
     * @return wallet_link Outcome of the resolution
     */
    public function get_wallet_url($email, $embed = true) {
        if (!$this->is_configured()) {
            return wallet_link::not_configured('no api key or endpoint resolved');
        }

        if (empty($email)) {
            return wallet_link::no_wallet('no email for this user');
        }

        $url = "{$this->apibase}/sso/generate_link";

        $payload = json_encode([
            // Lowercased because recipient lookup is case sensitive, and a mixed-case
            // Moodle email would otherwise look like "no wallet".
            'recipient_email' => strtolower($email),
            'wallet_view' => true,
            'embed' => $embed,
        ]);

        $curl = $this->create_curl();
        $curl->setHeader([
            "Authorization: Token {$this->apikey}",
            "Content-Type: application/json",
            "Accredible-Integration: Moodle",
        ]);
        $curl->setopt([
            'CURLOPT_CONNECTTIMEOUT' => self::CONNECT_TIMEOUT,
            'CURLOPT_TIMEOUT' => self::REQUEST_TIMEOUT,
        ]);

        $starttime = microtime(true);
        $response = $curl->post($url, $payload);
        $latencyms = (int)round((microtime(true) - $starttime) * 1000);

        $info = $curl->get_info();
        $httpcode = isset($info['http_code']) ? (int)$info['http_code'] : 0;

        // A host blocked by curl security sets no errno, only a zero status and a
        // "The URL is blocked." body, so a zero status is a transport failure too.
        if ($curl->get_errno() !== 0 || $httpcode === 0) {
            $reason = $curl->error ?: 'blocked by curl security';
            return $this->fail($url, 0, 'no HTTP response: ' . $reason, $latencyms);
        }

        return $this->classify_response($httpcode, $response, $url, $latencyms);
    }

    /**
     * Turn an HTTP status and body into an outcome.
     *
     * A 404 carrying one of the API's error bodies, or a success with no link, means
     * the email has no wallet - a normal state, so it is not logged as a request
     * failure. A 404 without one is more likely a wrong endpoint or a proxy page, so
     * it is treated like anything else that is not a success: an operator problem,
     * reported as unavailable and logged.
     *
     * @param int $httpcode HTTP status code
     * @param string $response Raw response body
     * @param string $url The endpoint that was called
     * @param int|null $latencyms How long the request took, in milliseconds
     * @return wallet_link
     */
    protected function classify_response($httpcode, $response, $url = '', $latencyms = null) {
        $decoded = json_decode($response);
        $invalidjson = json_last_error() !== JSON_ERROR_NONE;

        if ($httpcode < 200 || $httpcode > 299) {
            $message = self::normalize_error($decoded);
            return $this->classify_error($httpcode, $message, $url, $latencyms);
        }

        if (!is_object($decoded)) {
            $detail = $invalidjson ? 'invalid json response' : 'unexpected response format';
            return $this->fail($url, $httpcode, $detail, $latencyms);
        }

        if (empty($decoded->link)) {
            // A success body with no link: the email has no wallet.
            return wallet_link::no_wallet(self::normalize_error($decoded) ?? 'no link in response');
        }

        if (!self::is_safe_link($decoded->link)) {
            // The link goes straight into an iframe src or a link href, so anything
            // other than a well-formed https URL is treated as a fault, never rendered.
            return $this->fail($url, $httpcode, 'link in response is not an https url', $latencyms);
        }

        return wallet_link::ok($decoded->link);
    }

    /**
     * Turn a status that is not a success into an outcome.
     *
     * @param int $httpcode HTTP status code
     * @param string|null $message The error message from the body, if it carried one
     * @param string $url The endpoint that was called
     * @param int|null $latencyms How long the request took, in milliseconds
     * @return wallet_link
     */
    private function classify_error($httpcode, $message, $url, $latencyms) {
        if ($message === null) {
            return $this->fail($url, $httpcode, "HTTP {$httpcode}", $latencyms);
        }

        if ($httpcode === 404) {
            return wallet_link::no_wallet($message);
        }

        return $this->fail($url, $httpcode, $message, $latencyms);
    }

    /**
     * Whether a link from the API is safe to render as an iframe src or link href.
     *
     * @param mixed $link The link the API returned
     * @return bool True for a well-formed https URL with a host
     */
    public static function is_safe_link($link) {
        // The trim check matters: the $ in core's URL pattern also matches before a
        // final newline, so "https://example.com/x\n" would otherwise pass.
        if (!is_string($link) || trim($link) !== $link || clean_param($link, PARAM_URL) !== $link) {
            return false;
        }

        $scheme = parse_url($link, PHP_URL_SCHEME);
        $host = parse_url($link, PHP_URL_HOST);

        return is_string($scheme) && strtolower($scheme) === 'https' && !empty($host);
    }

    /**
     * Turn an error response body into a message, or null if it carries none.
     *
     * Covers each error body shape the Accredible API is known to return. Values
     * that are not scalars are JSON encoded rather than cast, so an unusual body
     * still produces a message instead of an error.
     *
     * @param \stdClass $response Decoded API response
     * @return string|null
     */
    public static function normalize_error($response) {
        if (!is_object($response)) {
            return null;
        }

        // Shape: a success flag with a data message (HTTP 401, 404).
        if (isset($response->success) && $response->success === false && isset($response->data)) {
            return self::to_text($response->data);
        }

        // Shape: a single error string under "error" (e.g. the SSO endpoints).
        if (isset($response->error) && is_string($response->error)) {
            return $response->error;
        }

        $message = self::errors_to_text($response->errors ?? null);
        if ($message !== null) {
            return $message;
        }

        // Shape: code, message and status fields (HTTP 400).
        if (isset($response->message)) {
            return self::to_text($response->message);
        }

        return null;
    }

    /**
     * Turn the "errors" field of an error body into a message, or null if it carries none.
     *
     * @param mixed $errors The "errors" field, or null when the body has none
     * @return string|null
     */
    private static function errors_to_text($errors) {
        // Shape: a single string (HTTP 403).
        if (is_string($errors)) {
            return $errors;
        }

        // Shape: a plain list of messages.
        if (is_array($errors)) {
            return implode('; ', array_map([self::class, 'to_text'], $errors));
        }

        // Shape: a field-keyed object of messages (HTTP 422 validation).
        if (!is_object($errors)) {
            return null;
        }

        $parts = [];
        foreach ($errors as $field => $messages) {
            $text = is_array($messages)
                ? implode(', ', array_map([self::class, 'to_text'], $messages))
                : self::to_text($messages);
            $parts[] = "{$field}: {$text}";
        }

        return $parts ? implode('; ', $parts) : null;
    }

    /**
     * Turn a value from an error body into text.
     *
     * @param mixed $value A value from a decoded response
     * @return string
     */
    private static function to_text($value) {
        return is_scalar($value) ? (string)$value : json_encode($value);
    }

    /**
     * Record a failed request and describe it as unavailable.
     *
     * Logging lives here rather than in the block so the endpoint, status and
     * timing are known at the point of failure.
     *
     * @param string $url The endpoint that was called
     * @param int $httpcode HTTP status code, 0 when curl reported none
     * @param string $detail What went wrong
     * @param int|null $latencyms How long the request took, in milliseconds
     * @return wallet_link
     */
    protected function fail($url, $httpcode, $detail, $latencyms = null) {
        global $USER;

        // The detail can be any text the API sent back, so a large error page is
        // capped before it reaches the log store.
        $detail = \core_text::substr($detail, 0, self::DETAIL_MAX_LENGTH);

        api_request_failed::create([
            'context' => \context_system::instance(),
            'relateduserid' => empty($USER->id) ? null : $USER->id,
            'other' => [
                'endpoint' => $url,
                'http_status' => $httpcode ?: null,
                'error' => $detail,
                'latencyms' => $latencyms,
            ],
        ])->trigger();

        return wallet_link::unavailable($detail);
    }

    /**
     * Build the curl instance used for API calls.
     *
     * Overridable so tests can substitute a stub.
     *
     * @return \curl
     */
    protected function create_curl() {
        global $CFG;

        // The curl class lives in filelib.php, which not every entry point loads
        // (CLI scripts, for one). Without it the block falls back to "unavailable".
        require_once($CFG->libdir . '/filelib.php');

        return new \curl();
    }
}
