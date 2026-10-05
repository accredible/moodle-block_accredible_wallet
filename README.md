# Accredible Wallet Block Plugin

A Moodle block plugin that displays the Accredible Wallet for authenticated users, allowing them to view their digital credentials directly within Moodle.

## Overview

This plugin adds a block to Moodle that integrates with the Accredible API to provide users with access to their credential wallet. The wallet can be displayed either as an embedded iframe or as a button that opens in a new window.

## How It Works

1. **User Authentication**: The block checks if the user is logged in and has a valid email address.

2. **Configuration**: The plugin requires:
   - API key: Your Accredible API key
   - API endpoint: The base URL for the Accredible API (e.g., `https://api.accredible.com/v1`)
   - Embed mode: Toggle between embedded iframe or button view

3. **Fallback Configuration**: If the block settings are not configured, the plugin will automatically fall back to settings from the `mod_accredible` plugin (if installed).

4. **SSO Link Generation**: When a user views the block, it:
   - Calls the Accredible API to generate a single sign-on (SSO) link for the user's wallet
   - Uses the user's email address to identify them
   - Requests either an embedded or external link based on configuration

5. **Display**: The wallet is displayed either:
   - **Embedded**: As an iframe directly in the block (default 600px height, customizable per instance)
   - **Button**: As a button that opens the wallet in a new tab/window (with customizable button text)

## Installation

1. Download the ZIP from the [latest release](https://github.com/accredible/moodle-block_accredible_wallet/releases/latest) and install it via Site administration → Plugins → Install plugins,
   or clone this repository into your Moodle `blocks/accredible_wallet` directory:
   `git clone https://github.com/accredible/moodle-block_accredible_wallet.git blocks/accredible_wallet`
2. Log in as an administrator and navigate to Site administration → Notifications
3. Follow the installation prompts

## Configuration

### Global Configuration

1. Go to **Site administration → Plugins → Blocks → Accredible Wallet**
2. Configure the following settings:
   - **API key**: Your Accredible API key
   - **API endpoint**: The Accredible API base URL
   - **Embed mode**: Enable to show wallet in iframe, disable for button view. The embedded wallet needs a wide
     area such as the Dashboard's main content. In narrow areas, like a course's block drawer, the wallet is
     cut off, so use the button there.

### Instance-Specific Configuration

Each block instance can be customized individually:

1. Add the block to a page
2. Click the **Configure block** icon (gear icon) on the block
3. Configure the following per-instance settings:
   - **Custom block title**: Override the default block title for this instance (leave blank to use default)
   - **Custom iframe height**: Set a custom height in pixels for the embedded iframe (default: 600px, only applies when embed mode is enabled)
   - **Custom button text**: Override the default button text (only applies when embed mode is disabled)

## Permissions

The block respects Moodle's capability system. Users need the `block/accredible_wallet:view` capability to see the block content.

## Requirements

- Moodle 4.5 (LTS) or higher. Tested on Moodle 4.5, 5.1, 5.2 and 5.3
- PHP 8.1 or higher, with cURL support (each Moodle version's own PHP requirements apply)
- PostgreSQL, MySQL or MariaDB
- Valid Accredible API credentials

## Features

- Multiple block instances allowed
- Per-instance customization (title, iframe height, button text)
- Automatic fallback to `mod_accredible` plugin settings
- Permission-based access control
- Embedded or external wallet display options
- Secure SSO link generation

## Testing

Tests are run inside a Moodle container using [moodle-docker](https://github.com/moodlehq/moodle-docker). This provides a consistent testing environment with all required dependencies.

### Prerequisites

1. Set up moodle-docker following the [quick start guide](https://github.com/moodlehq/moodle-docker#quick-start)
2. Ensure your Moodle instance is running with the plugin installed at `blocks/accredible_wallet`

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

### Manual testing

Before tagging a release, install the release ZIP on a clean site and check every state the block can be in.
The examples use moodle-docker, run from its folder, with the web container named `webserver`.

#### Build the ZIP

From this repository, build the same ZIP the release workflow publishes:

```bash
git archive --format=zip --prefix=accredible_wallet/ -o block_accredible_wallet.zip HEAD
```

#### Install it

Either way works, with the site's developer debugging and `debugdisplay` on so that any notice is visible:

- **Through the UI:** *Site administration → Plugins → Install plugins*, upload the ZIP, then follow the upgrade
  prompts. This is the path the Moodle Plugins directory reviewers use.
- **From the command line:** unzip into `blocks/` and run the upgrade:

  ```bash
  docker cp block_accredible_wallet.zip "$(bin/moodle-docker-compose ps -q webserver)":/tmp/
  bin/moodle-docker-compose exec webserver bash -c \
    'cd blocks && unzip -q /tmp/block_accredible_wallet.zip && php ../admin/cli/upgrade.php --non-interactive'
  ```

To reinstall, uninstall the block first in *Site administration → Plugins → Plugins overview*.
If you only remove the folder, the database still holds the old version.

#### Configure it

- If `mod_accredible` is installed and configured, the block uses its API key and region, so no setup is
  needed. Otherwise, set an API key in *Site administration → Plugins → Blocks → Accredible Wallet*.
- To test against a non-production Accredible environment, set the block's *API endpoint* to it.
  The block does not read `mod_accredible`'s `ACCREDIBLE_DEV_API_ENDPOINT` environment variable.

#### Checklist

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

### Additional Information

- All tests are executed inside the `webserver` container
- The test environment is automatically configured by moodle-docker
- For more information about moodle-docker, see the [official documentation](https://github.com/moodlehq/moodle-docker)

## Support

For issues or questions, contact Accredible support at dev@accredible.com

