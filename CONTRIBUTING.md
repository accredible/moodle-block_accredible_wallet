# Contributing to the Accredible Wallet block

This guide is for people working on the plugin itself. For installing and configuring it, see the
[README](README.md).

## Development setup

Development and testing use a Moodle site running in [moodle-docker](https://github.com/moodlehq/moodle-docker),
which provides a consistent environment with all the required dependencies.

1. Set up moodle-docker following the [quick start guide](https://github.com/moodlehq/moodle-docker#quick-start).
2. Install the plugin at `blocks/accredible_wallet`, for example by cloning this repository there.

All the commands below run from the moodle-docker folder, inside the `webserver` container. For more on
moodle-docker, see its [documentation](https://github.com/moodlehq/moodle-docker).

## Automated tests

CI runs these on every pull request, across every supported Moodle version, PHP version and database
(see `.github/workflows/moodle-ci.yml`). To run them locally:

### Initializing PHPUnit

Before running tests for the first time, you need to initialize the PHPUnit environment:

```bash
bin/moodle-docker-compose exec webserver php admin/tool/phpunit/cli/init.php
```

### Running Tests

#### Run the Full Test Suite

To run all tests for the block:

```bash
bin/moodle-docker-compose exec webserver vendor/bin/phpunit --testsuite block_accredible_wallet_testsuite
```

#### Run Individual Tests

To run a specific test file:

```bash
bin/moodle-docker-compose exec webserver vendor/bin/phpunit blocks/accredible_wallet/tests/block_accredible_wallet_test.php
```

To run a specific test method:

```bash
bin/moodle-docker-compose exec webserver vendor/bin/phpunit --filter test_get_wallet_url blocks/accredible_wallet/tests/block_accredible_wallet_test.php
```

### Code checks

CI also runs moodle-plugin-ci's code checks. They all fail the job on any error or warning except
PHPMD, which only reports. The PHPMD step stays non-blocking on purpose: its thresholds are
guidance, and some of its warnings come from Moodle's own APIs.

Fix new PHPMD warnings when the fix makes the code simpler. These ones are accepted:

| Warning | Why it stays |
|---|---|
| `api_client` overall class complexity | Getting under the limit means splitting the class, for no gain in clarity. |
| Boolean flag `$embed` on `api_client::get_wallet_url()` | It maps straight to the API's `embed` field. |
| Short method name `wallet_link::ok()` | Named for its state, alongside `no_wallet()` and `unavailable()`. |
| Unused parameters in `classes/privacy/provider.php` | The privacy interfaces require them, and the block stores no personal data. |
| Too many (public) methods in the test classes | Each test is a public method. |

## Manual testing

Before tagging a release, install the release ZIP on a clean site and check every state the block can be in.
The examples use moodle-docker, run from its folder, with the web container named `webserver`.

### Build the ZIP

From this repository, build the same ZIP the release workflow publishes:

```bash
git archive --format=zip --prefix=accredible_wallet/ -o block_accredible_wallet.zip HEAD
```

### Install it

Either way works, with the site's developer debugging and `debugdisplay` on so that any notice is visible:

- **Through the UI:** *Site administration → Plugins → Install plugins*, upload the ZIP, then follow the upgrade
  prompts. This is the path Moodle Marketplace reviewers use.
- **From the command line:** unzip into `blocks/` and run the upgrade:

  ```bash
  docker cp block_accredible_wallet.zip "$(bin/moodle-docker-compose ps -q webserver)":/tmp/
  bin/moodle-docker-compose exec webserver bash -c \
    'cd blocks && unzip -q /tmp/block_accredible_wallet.zip && php ../admin/cli/upgrade.php --non-interactive'
  ```

To reinstall, uninstall the block first in *Site administration → Plugins → Plugins overview*.
If you only remove the folder, the database still holds the old version.

### Configure it

- If `mod_accredible` is installed and configured, the block uses its API key and region, so no setup is
  needed. Otherwise, set an API key in *Site administration → Plugins → Blocks → Accredible Wallet*.
- To test against a non-production Accredible environment, set the block's *API endpoint* to it.
  The block does not read `mod_accredible`'s `ACCREDIBLE_DEV_API_ENDPOINT` environment variable.

### Checklist

- [ ] As an admin, add the block on the Dashboard and on a course page, with no capability error.
- [ ] **Working wallet** (a user who has credentials): in embed mode, the iframe is full width at the
      instance's height. In button mode, the button is centred and opens the wallet in a new tab.
- [ ] **No wallet:** the block is hidden. When the instance's *Show a message when the user has no
      wallet* setting is on, it shows a short message instead.
- [ ] **Not configured** (no API key here or in `mod_accredible`): admins see the notice, and other users see nothing.
- [ ] **Unavailable** (set a wrong API key): viewers see "temporarily unavailable", and an
      `api_request_failed` event appears in the logs.
- [ ] **Iframe height:** heights of 0, 50, 5000 and an empty field are rejected. 200, 800 and 3000 save.
- [ ] *Site administration → Users → Privacy and policies → Plugin privacy registry* lists Accredible as an
      external location receiving the email field.
- [ ] No error page or PHP notice appears anywhere above.

Repeat on the oldest and newest supported Moodle versions, and on both PostgreSQL and MySQL.

## Releasing

Releases go through a `release/<version>` branch and a pull request into `main`. Feature work keeps
going into `develop`.

1. Branch `release/<version>` from `develop`, for example `release/1.0.1`.
2. Add a section for the new version to `CHANGES.md`, headed `## <version> (YYYY-MM-DD)`.
3. In `version.php`, bump `$plugin->version` and set `$plugin->release` to the new version.
4. Go through the [manual testing](#manual-testing) checklist on the final code.
5. Open a pull request into `main`. Before merging, update the date in the `CHANGES.md` heading to the
   release day if it has changed.
6. Merge it. Don't tag by hand: the merge does the rest.
7. Submit the ZIP from the GitHub release to [Moodle Marketplace](https://marketplace.moodle.com).

On a pull request into `main`, the `release-check` CI job (`.github/scripts/release-check.sh`) compares
`version.php` with `main`, the last release, and fails unless:

- the branch is `release/<release>`, named after `$plugin->release`;
- `$plugin->release` changed, and isn't a release that's already tagged;
- `$plugin->version` went up;
- `CHANGES.md` has a `## <release>` section with notes.

Run it locally with `.github/scripts/release-check.sh pr origin/main release/<version>`.

Merging the pull request starts `.github/workflows/create-release.yml`, which:

- tags `main` with `v<release>`;
- calls `.github/workflows/release.yml`, which builds the plugin ZIP and publishes a GitHub release with
  the version's `CHANGES.md` section as the notes;
- opens a pull request from `main` into `develop`, to bring the release back. Merge it with
  **"Create a merge commit"**, not squash or rebase, so `develop` keeps `main`'s history and the next
  release branch merges cleanly. Its checks already ran when the release merged into `main`.

For a hotfix, branch `release/<version>` from `main` instead and follow the same steps. If a release needs
redoing, both workflows can be run by hand from the Actions tab: `create-release.yml` tags the release
in `version.php` on `main`, and `release.yml` publishes an existing tag. `release.yml` refuses a tag that
doesn't match `version.php` or isn't on `main`.

The workflow does not submit anything to Moodle Marketplace, which replaced the Moodle Plugins directory in
July 2026. That is a manual step: the first version registers the plugin and goes through Moodle's approval
review, and each later version is added on the plugin's Marketplace page with the same ZIP and the version's
`CHANGES.md` section as its release notes.
