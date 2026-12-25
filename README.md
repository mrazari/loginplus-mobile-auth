<div align="center">

<img src="assets/images/icon.png" width="100" alt="LoginPlus logo">

# LoginPlus Mobile Auth

Mobile-first authentication for WordPress and WooCommerce.

[![WordPress.org version](https://img.shields.io/wordpress/plugin/v/loginplus-mobile-auth)](https://wordpress.org/plugins/loginplus-mobile-auth/)
[![Active installs](https://img.shields.io/wordpress/plugin/installs/loginplus-mobile-auth)](https://wordpress.org/plugins/loginplus-mobile-auth/)
[![WordPress rating](https://img.shields.io/wordpress/plugin/rating/loginplus-mobile-auth)](https://wordpress.org/support/plugin/loginplus-mobile-auth/reviews/)
[![Tested up to](https://img.shields.io/wordpress/plugin/tested/loginplus-mobile-auth)](https://wordpress.org/plugins/loginplus-mobile-auth/)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](LICENSE)

[Download from WordPress.org](https://wordpress.org/plugins/loginplus-mobile-auth/) · [Official website](https://fa.mrazari.com/loginplus/) · [فارسی](README.fa.md)

</div>

## About

LoginPlus replaces the guest authentication experience on a selected account page with a customizable, React-based mobile login and registration interface. It is designed with Persian websites and right-to-left layouts in mind.

This repository snapshot documents **v0.2.0**. The WordPress.org badges reflect the live directory listing, which may be newer than this snapshot.

## What's new in v0.2.0

- Optional SMS password recovery in password and hybrid login modes across all three themes. Successful resets revoke prior sessions and sign the user in.
- One optional backup SMS gateway, with separate delivery tests for the primary and backup gateways.
- Bale Safir can deliver verification codes independently even when SMS fails.
- A 60-second resend cooldown independent of OTP expiration; rejected resends preserve the previous valid code.
- Separate request limits and delivery quotas, with quota restoration after definite failures and concurrency safeguards.
- Verification attempt handling, single-use registration token protection and improved 404 handling for blocked WordPress login/admin URLs.

See the [changelog](CHANGELOG.md) for details.

## Features

- Mobile number login and registration with SMS one-time passwords (OTP).
- Mobile number and password login, hybrid login, and optional SMS password recovery.
- Three configurable authentication themes, including branding, colors, typography and text.
- Configurable registration fields and custom fields.
- WooCommerce account and optional checkout integration.
- Optional authentication requirements for selected protected content and redirect settings.
- Primary and optional backup SMS gateway; welcome SMS and optional independent Bale Safir OTP delivery.
- Configurable OTP expiry, sending limits and authentication attempt limits.
- Optional hidden WordPress login route and country notice (using available Cloudflare headers or local WooCommerce geolocation).
- Persian and RTL support.

## Themes

<table>
  <tr>
    <td align="center"><img src="assets/images/theme-previews/theme1.jpg" width="260" alt="Theme 1 preview"><br>Theme 1</td>
    <td align="center"><img src="assets/images/theme-previews/theme2.jpg" width="260" alt="Theme 2 preview"><br>Theme 2</td>
    <td align="center"><img src="assets/images/theme-previews/theme3.jpg" width="260" alt="Theme 3 preview"><br>Theme 3</td>
  </tr>
</table>

These previews are bundled with version 0.2.0.

## SMS providers

| Provider | Website |
| --- | --- |
| Melipayamak | [melipayamak.com](https://www.melipayamak.com/) |
| Faraz SMS (IranPayamak) | [iranpayamak.com](https://iranpayamak.com/) |
| IPPanel | [ippanel.co](https://ippanel.co/) |
| SMS.ir | [sms.ir](https://sms.ir/) |

An account with a supported provider is needed for SMS delivery. Third-party charges may apply. Configure one optional backup provider. It is used if the primary is not configured or explicitly rejects the request; an uncertain result or timeout does not trigger a second SMS. Optional [Bale Safir](https://safir.bale.ai/gateway) delivery is independent of SMS.

## Installation

**Requirements:** WordPress 6.4 or newer and PHP 8.0 or newer. The original release metadata declares testing through WordPress 7.2. WooCommerce is optional.

1. Install the plugin from WordPress.org, or upload the installable ZIP via **Plugins → Add New → Upload Plugin**.
2. Activate LoginPlus Mobile Auth and open **LoginPlus** in the WordPress admin menu.
3. Select the primary SMS provider, configure credentials and message patterns, and test delivery. Optionally select and test a backup provider.
4. Configure authentication, registration and appearance.
5. Explicitly select the account page in general settings. Fresh activation does not automatically select one. In OTP-based modes, the original guest page remains available until the required gateway settings are present.
6. Test login, registration, optional SMS password recovery, backup delivery and any enabled WooCommerce or protected-content features on a staging site.

## Development

Requirements for building the React applications: **Node.js 22.22.2+** and **npm 10+** (as declared in package.json).

```bash
npm ci
npm run build
```

For development builds:

```bash
npm run start
```

Available lint commands:

```bash
npm run lint:js
npm run lint:css
```

Readable React source lives in `assets/src/admin/` and `assets/src/frontend/`. Webpack generates production JavaScript, CSS and WordPress dependency metadata in `build/`; the postbuild script also organizes generated RTL assets. PHP classes are under `src/`, templates under `templates/`. The bootstrap provides its own autoloader; the production plugin includes compiled assets and does not require npm on the WordPress host.

Keep the generated build files and dependency lockfile in version control.

## Privacy and external services

The configured gateway, or backup gateway when used, receives information needed to deliver verification, SMS password recovery or welcome messages. Optional Bale delivery also sends verification data to Bale. Review the external-service details in [readme.txt](readme.txt), the [privacy policy](https://fa.mrazari.com/loginplus/privacy/) and [terms of service](https://fa.mrazari.com/loginplus/terms/) before enabling these services. Country detection does not call an external IP lookup API.

## Support and contributions

- [WordPress support forum](https://wordpress.org/support/plugin/loginplus-mobile-auth/)
- [GitHub issues](https://github.com/mrazari/loginplus-mobile-auth/issues)
- [Contribution guide](CONTRIBUTING.md)
- [Security reporting](SECURITY.md)
- [Changelog](CHANGELOG.md)

## License

LoginPlus plugin code is licensed under **GPL-2.0-or-later**; see [LICENSE](LICENSE). Bundled fonts have separate license notices in [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md). The optional hidden login route is inspired by the GPL-licensed WPS Hide Login project; see the original credits in [readme.txt](readme.txt).

Developed by [Mohammadreza Azari (mrazari)](https://profiles.wordpress.org/mrazari/).
