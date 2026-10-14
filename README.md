# Accredible Wallet Block Plugin

A Moodle block plugin that displays the Accredible Wallet for authenticated users, allowing them to view their digital credentials directly within Moodle.

## Overview

This plugin adds a block to Moodle that integrates with the Accredible API to provide users with access to their credential wallet. The wallet can be displayed either as an embedded iframe or as a button that opens in a new window.

## How It Works

1. **User Authentication**: The block checks if the user is logged in and has a valid email address.

2. **Configuration**: The plugin uses:
   - API key: Your Accredible API key (optional, see below)
   - API endpoint: The base URL for the Accredible API, for example `https://api.accredible.com/v1` (optional, see below)
   - Embed mode: Toggle between embedded iframe or button view

3. **Fallback Configuration**: The API key and the endpoint each fall back separately. A blank API key uses
   the key from the `mod_accredible` plugin, and a blank endpoint uses the region (US or EU) set in
   `mod_accredible`, or the US endpoint when no region is set. Both are read every time the block loads,
   so changing the key or region in `mod_accredible` reaches the block straight away.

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
   - **API key**: Your Accredible API key, available from the settings page of the
     [Accredible dashboard](https://dashboard.accredible.com). Leave blank to use the key from `mod_accredible`.
   - **API endpoint**: The Accredible API base URL, for example `https://api.accredible.com/v1`. Only `https`
     URLs are accepted. Leave blank to use the region set in `mod_accredible`. If you set an endpoint but
     leave the API key blank, the `mod_accredible` key is sent to this endpoint.
   - **Embed mode**: Enable to show wallet in iframe, disable for button view. The embedded wallet needs a wide
     area such as the Dashboard's main content. In narrow areas, like a course's block drawer, the wallet is
     cut off, so use the button there.

### Instance-Specific Configuration

Each block instance can be customized individually:

1. Add the block to a page
2. Click the **Configure block** icon (gear icon) on the block
3. Configure the following per-instance settings:
   - **Custom block title**: Override the default block title for this instance (leave blank to use default)
   - **Custom iframe height**: Set a custom height in pixels for the embedded iframe (default: 600px, between 200px and 3000px, only applies when embed mode is enabled)
   - **Custom button text**: Override the default button text (only applies when embed mode is disabled)
   - **Show a message when the user has no wallet**: By default the block is hidden for users with no wallet. Enable this to show a short message instead

## Permissions

The block respects Moodle's capability system. Users need the `block/accredible_wallet:view` capability to see the block content.

## Requirements

- Moodle 4.5 (LTS) or higher. Tested on Moodle 4.5, 5.1, 5.2 and 5.3
- PHP 8.1 or higher, with cURL support (each Moodle version's own PHP requirements apply)
- PostgreSQL, MySQL or MariaDB
- Valid Accredible API credentials

## Features

- Multiple block instances allowed
- Per-instance customization (title, iframe height, button text, no-wallet message)
- Automatic fallback to `mod_accredible` plugin settings
- Permission-based access control
- Embedded or external wallet display options
- Secure SSO link generation

## Contributing

Setting up a development site, running the tests, the manual release checks and how releases are
published are all covered in
[CONTRIBUTING.md](https://github.com/accredible/moodle-block_accredible_wallet/blob/main/CONTRIBUTING.md).

## Support

For issues or questions, contact Accredible support at dev@accredible.com

