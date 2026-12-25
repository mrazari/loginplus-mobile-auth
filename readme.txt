=== LoginPlus Mobile Auth ===
Contributors: mrazari
Tags: login, register, mobile, otp, woocommerce
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let users sign in and register on WordPress and WooCommerce with SMS codes. Support SMS password resets and fallback gateways.

== Description ==

With **LoginPlus**, users can sign in with an Iranian mobile number and a one-time SMS code without having to remember a username or password. After verifying their number, new users fill out only the registration fields you select.

= Login and password recovery =

* Offer a one-time password (OTP) or a mobile number and password. In hybrid mode, users choose how to sign in.
* Optionally enable password resets by SMS in password and hybrid login modes.
* Recognize existing Digits users by the mobile number saved in their account.

= Customize login and registration forms =

Choose from **three themes** and change the logo, fonts, colors and button labels without writing code. The React forms support Persian, right-to-left layouts and Persian, Arabic and Western digits.

* Make first name, last name, email and Iranian national ID optional or required, and add custom fields.
* Choose how to generate usernames, assign a default role to new members and set where users go after login or registration.

= Primary and fallback SMS gateways =

LoginPlus supports **Melipayamak, Faraz SMS (IranPayamak), IPPanel and SMS.ir**. Choose one optional backup gateway, test the primary and backup independently, and welcome new members by SMS.

Enable **Bale Safir** to send the same verification code through Bale Messenger independently of SMS, including when SMS delivery fails.

= SMS login for WooCommerce =

Replace the login form guests see on the My Account page. If you require customers to sign in at checkout, they return to checkout after signing in to complete their purchase. You can also send customers straight to checkout when they add a product to their cart.

= Security and access control =

* Set the code length (4 to 6 digits), expiration time (1 to 10 minutes) and maximum number of verification attempts.
* Limit hourly code requests by mobile number, IP address or both.
* Restrict selected posts and pages to signed-in users.
* Change the WordPress admin login URL and hide the default login route.

LoginPlus creates a WordPress account after the user verifies their number and uses standard WordPress authentication cookies for sign-in. Before verification, the code request form does not reveal whether the number is already registered.

[LoginPlus website](https://fa.mrazari.com/loginplus/) | [Support](https://wordpress.org/support/plugin/loginplus-mobile-auth/) | [Terms](https://fa.mrazari.com/loginplus/terms/) | [Privacy](https://fa.mrazari.com/loginplus/privacy/)

== Installation ==

1. Go to Plugins > Add New Plugin, search for `LoginPlus Mobile Auth`, then install and activate it.
2. Under LoginPlus > SMS Gateway, select your primary gateway, enter your credentials and verification code template, then send a test SMS.
3. Configure the login method and fields under Login and Registration. Choose a theme under Appearance and Branding.
4. Select your account page under General. Checkout settings are under Redirects.
5. Save your settings and test registration, login and password recovery in a private browser window.

== Frequently Asked Questions ==

= Is LoginPlus free? =

Yes. The plugin is free and open source. To send codes by SMS or Bale, you need an account with the relevant provider. Provider fees may apply.

= Why do I still see the original login form? =

LoginPlus does not select an account page automatically. Select one under General and open it while signed out. SMS and hybrid modes also require at least one configured SMS gateway or a configured Bale delivery channel.

= When does a fallback gateway send the code? =

If the primary gateway is unconfigured or explicitly rejects a request, LoginPlus tries the configured backup gateway, if available. If a gateway accepts the request or the outcome is uncertain, LoginPlus stops to avoid sending duplicate messages.

= When does LoginPlus ask users to turn off their VPN? =

The warning appears only when enabled and the detected country is outside Iran. LoginPlus uses Cloudflare country information or local WooCommerce geolocation data. It does not send IP addresses to an external service for country detection.

== External services ==

LoginPlus contacts the selected SMS gateway for tests, login, registration, password resets and optional welcome messages. Each gateway used, including a fallback, receives its own API key or account credentials, the recipient’s number, template details, sender ID if required, and the code or welcome value (name, username or number). Activation alone sends no requests.

* [Melipayamak](https://www.melipayamak.com/) — [Terms](https://www.melipayamak.com/rules/)
* [Faraz SMS (IranPayamak)](https://iranpayamak.com/) — [Terms](https://farazsms.com/terms-conditions/)
* [IPPanel](https://ippanel.co/) — [Terms and privacy rules](https://ippanel.co/privacy/)
* [SMS.ir](https://sms.ir/) — [Terms](https://sms.ir/terms-and-conditions/)

[Bale Safir](https://safir.bale.ai/gateway) is off by default. For tests or configured code delivery, it receives the Iranian mobile number and code. LoginPlus sends the API key and bot ID, or exchanges the legacy client ID and secret for a token cached locally until shortly before expiry. [Bale terms](https://bale.ai/terms)

For privacy details not covered by the linked terms, check your account agreement or contact the provider.

== Development ==

React sources are in `assets/src/admin` and `assets/src/frontend`. With Node.js 22.22.2+ and npm 10+, run `npm ci` then `npm run build` in the plugin root, or `npm run start` for development. Compiled files are included in `build/`.

== Third-party resources ==

* [Vazirmatn](https://github.com/rastikerdar/vazirmatn) — Copyright 2015 The Vazirmatn Project Authors. SIL OFL 1.1.
* [Estedad](https://github.com/aminabedi68/Estedad) — Copyright 2022 The Estedad Project Authors. SIL OFL 1.1.
* [Shabnam](https://github.com/rastikerdar/shabnam-font) — Saber Rastikerdar. [License and credits](https://github.com/rastikerdar/shabnam-font/blob/master/LICENSE)
* [Tanha](https://github.com/rastikerdar/tanha-font) — Saber Rastikerdar. [License and credits](https://github.com/rastikerdar/tanha-font/blob/master/LICENSE)

See THIRD-PARTY-NOTICES.md and the font-specific license files in assets/fonts for bundled-version notices.

== Credits ==

The optional custom login URL was inspired by WPS Hide Login (GPL) by WPServeur, NicolasKulka and wpformation. LoginPlus uses its own implementation without modifying WordPress core.

== Changelog ==

= 0.2.0 =

* Added optional SMS password recovery for password and mixed login modes across all three themes. Resetting a password ends previous sessions and signs the user in.
* Added one optional backup SMS gateway and separate tests for both gateways. The backup sends the same code if the primary gateway is unconfigured or rejects the request. A timeout does not trigger a second SMS.
* Fixed Bale delivery so it can still send the verification code when SMS delivery fails.
* Separated the 60-second resend timer from code expiration. If a resend is rejected, the previous code remains valid until it expires.
* Separated request limits from delivery quotas. Concurrent requests now share the same limits, and a confirmed delivery failure restores one quota unit.
* Fixed verification codes locking one attempt too early and prevented concurrent registrations from reusing the same verification token.
* Fixed blocked WordPress login and admin URLs to show a 404 page without the plugin name in the URL.

= 0.1.0 =

* Initial release.
