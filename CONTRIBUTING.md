# Contributing to LoginPlus

Bug reports, translations, documentation improvements and focused pull requests are welcome.

## Report a problem

Use [GitHub Issues](https://github.com/mrazari/loginplus-mobile-auth/issues) for non-sensitive reports. Include plugin, WordPress, PHP and WooCommerce versions (if applicable), expected/actual behavior and reproducible steps. Redact mobile numbers, OTPs, API keys, passwords, cookies and identifying logs. Report vulnerabilities privately as described in [SECURITY.md](SECURITY.md).

## Develop locally

1. Fork the repository and create a feature branch.
2. Use a disposable WordPress site (6.4+, PHP 8.0+) with WooCommerce when relevant.
3. Use Node.js 22.22.2+ and npm 10+; run `npm ci`.
4. Edit PHP in `src/`, React/CSS in `assets/src/` and templates in `templates/`; do not hand-edit compiled bundles.
5. Run `npm run lint:js`, `npm run lint:css` and `npm run build` where applicable. Review generated assets and keep them in the change when source modifications require them.
6. Check PHP syntax with `php -l` on modified PHP files. Follow WordPress coding standards, use capability checks and validate, sanitize and escape appropriately.
7. Test the affected authentication flow, failed/expired OTPs, password recovery, primary/backup delivery, rate limits, Persian/RTL rendering and any affected WooCommerce paths. Never use real customer data.

Open a pull request describing the change, testing performed and known limitations. Keep one logical change per PR. Preserve copyright and third-party license notices. Contributions to the plugin code should be compatible with GPL-2.0-or-later.
