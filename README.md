# Accredible Wallet Block Plugin

A Moodle block plugin that displays the Accredible Wallet for authenticated users, allowing them to view their digital credentials directly within Moodle.

## Overview

This plugin adds a block to Moodle that integrates with the Accredible API to provide users with access to their credential wallet. The wallet can be displayed either as an embedded iframe or as a button that opens in a new window.

## How It Works

1. **User Authentication**: The block checks if the user is logged in and has a valid email address.

2. **Configuration**: The plugin requires:
   - API Key: Your Accredible API key
   - API Endpoint: The base URL for the Accredible API (e.g., `https://api.accredible.com`)
   - Embed Mode: Toggle between embedded iframe or button view

3. **Fallback Configuration**: If the block settings are not configured, the plugin will automatically fall back to settings from the `mod_accredible` plugin (if installed).

4. **SSO Link Generation**: When a user views the block, it:
   - Calls the Accredible API to generate a single sign-on (SSO) link for the user's wallet
   - Uses the user's email address to identify them
   - Requests either an embedded or external link based on configuration

5. **Display**: The wallet is displayed either:
   - **Embedded**: As an iframe directly in the block (default 600px height, customizable per instance)
   - **Button**: As a button that opens the wallet in a new tab/window (with customizable button text)

## Installation

1. Copy the `accredible_wallet` folder to your Moodle `blocks/` directory
2. Log in as an administrator and navigate to Site administration → Notifications
3. Follow the installation prompts

## Configuration

### Global Configuration

1. Go to **Site administration → Plugins → Blocks → Accredible Wallet**
2. Configure the following settings:
   - **API Key**: Your Accredible API key
   - **API Endpoint**: The Accredible API base URL
   - **Embed Mode**: Enable to show wallet in iframe, disable for button view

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

- Moodle 4.5 or higher
- PHP with cURL support
- Valid Accredible API credentials

## Features

- Multiple block instances allowed
- Per-instance customization (title, iframe height, button text)
- Automatic fallback to `mod_accredible` plugin settings
- Permission-based access control
- Embedded or external wallet display options
- Secure SSO link generation

## Support

For issues or questions, contact Accredible support at dev@accredible.com

