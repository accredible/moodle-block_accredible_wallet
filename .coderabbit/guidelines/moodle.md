# block_accredible_wallet review guidelines

Rules for reviewing this plugin. Flag code that breaks them; don't restate them when it doesn't.
Adapted from moodle-mod_accredible's guidelines.

## Sources

These guidelines cover what is specific to this plugin. For anything they don't cover, follow
the Moodle developer docs:

- Coding style: https://moodledev.io/general/development/policies/codingstyle
- Security: https://moodledev.io/general/development/policies/security
- Blocks: https://moodledev.io/docs/apis/plugintypes/blocks
- Privacy API: https://moodledev.io/docs/apis/subsystems/privacy
- PHPUnit: https://moodledev.io/general/development/tools/phpunit

moodledev.io describes the latest Moodle by default. When it recommends an API or syntax that
doesn't work on Moodle 4.5 or PHP 8.1, the Compatibility section below wins: don't suggest it.

## Compatibility

The plugin supports Moodle 4.5 to 5.3 on PHP 8.1 to 8.4 (`$plugin->requires` and `supported` in
`version.php`, and the CI matrix in `.github/workflows/moodle-ci.yml`).

- No PHP syntax or functions newer than 8.1: `readonly` classes, DNF types and standalone
  `null`/`true`/`false` types (8.2), typed class constants, `#[\Override]` and `json_validate()`
  (8.3), property hooks and asymmetric visibility (8.4).
- No Moodle API newer than 4.5 without a version check or fallback.
- Tests run on PHPUnit 9.6 (Moodle 4.5) and 11.5 (Moodle 5.x): keep the doc-comment tags
  (`@covers`, `@dataProvider`) next to the PHP attributes, with `#[CoversClass]` above the class
  doc-comment.

## Security

- `get_content()` checks `block/accredible_wallet:view` on the block context before showing the
  wallet, and shows nothing to guests or users without an email address. Capabilities are
  checked in the block's context, never the system context, except `moodle/site:config` for
  admin-only messages.
- Settings use the narrowest `PARAM_*` type. Flag `PARAM_RAW` and any direct use of `$_GET`,
  `$_POST` or `$_REQUEST`.
- Output is escaped with `s()`, `format_string()` or `format_text()`, and URLs with
  `moodle_url`/`html_writer`. The wallet URL from the API is only rendered after `api_client` has
  checked it's a well-formed https URL; anything else is treated as a failure.

## Accredible API

- Calls to the Accredible API go through `classes/local/api_client.php`, which uses Moodle's
  `\curl` class (so the site's curl security rules apply), never raw `curl_*` functions or a new
  HTTP client.
- The API key (the block's `apikey` setting, or mod_accredible's `$CFG->accredible_api_key`) must
  never be logged, put in an exception or event, or sent to the browser. Settings may show its
  last four characters at most.
- The block reads mod_accredible's key and region but never writes mod_accredible's settings.
- API failures must not break the page the block is on. The client returns
  `wallet_link::unavailable()` instead of throwing, records the failure with the
  `api_request_failed` event, and `get_content()` still catches `Throwable` as a last resort.
- Sending new personal data to Accredible (today: the user's email address), or storing user
  data locally, needs a matching update to `classes/privacy/provider.php` and its lang strings.

## Capabilities and versions

- Capabilities are `block/accredible_wallet:*`, defined in `db/access.php`. A new capability needs
  a lang string (`accredible_wallet:<name>`) and a version bump.
- Every change to `db/`, and every release, bumps `$plugin->version` in `version.php`. A schema
  change needs `db/install.xml` and an upgrade step in `db/upgrade.php` ending with
  `upgrade_block_savepoint()`.
- A release also sets `$plugin->release` and adds a `## <release>` section to `CHANGES.md`
  (CONTRIBUTING.md, "Releasing").

## Strings

- User-facing text goes through `get_string()` with the key in
  `lang/en/block_accredible_wallet.php`. Flag hard-coded English in PHP or HTML output.
- Developer-facing text stays in plain English, as it does in Moodle core: `debugging()`
  messages, event descriptions in logs, code comments and docblocks.

## Code style

CI runs `phpcs` and `phpdoc` with zero warnings allowed, so:

- Every file has the GPL header with `@package block_accredible_wallet`, `@copyright` and
  `@license`.
- Every class, method and property has a docblock with `@param`, `@return` and `@var` types.
- Moodle coding style: four-space indent, short array syntax, lower-case names; variable names
  run words together with no underscores (`$walleturl`, not `$wallet_url`).

## Tests

- PHPUnit tests extend `\advanced_testcase`, are `final`, and call `$this->resetAfterTest()`.
- Tests never make real HTTP calls: they substitute a stub `api_client` (the block's
  `get_client()` is overridable for this) or a mocked `\curl`.
- New behaviour, especially permission checks and API error handling, needs a test. Test what
  the code does, not how it does it.

## Release workflows

- Values from the GitHub event (branch names, PR titles, inputs) reach `run:` scripts through
  `env:`, never inline `${{ }}`, to avoid script injection.
- Release rules live in `.github/scripts/release-check.sh`, shared by CI and the release
  workflows; don't duplicate them inline.
- Workflows ask for the least `permissions` they need.
