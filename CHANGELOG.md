# Changelog

Changes to LoginPlus Mobile Auth are documented here.

## 0.2.0

### Added
- Optional SMS password recovery for password and mixed login modes across all three themes. Successful resets revoke previous sessions and sign the user in.
- One optional backup SMS gateway, with independent test controls for primary and backup providers. The backup uses the same code after an unconfigured primary or explicit rejection; uncertain results and timeouts do not trigger another SMS.

### Changed
- Separate the 60-second resend cooldown from code expiration.
- Separate request limits from delivery quotas and restore quota after confirmed delivery failures.

### Fixed
- Bale delivery can proceed independently when SMS delivery fails.
- Rejected resends preserve the previous unexpired code.
- Concurrent requests share quota limits; verification codes no longer lock one attempt too early.
- Concurrent registrations cannot reuse the same verification token.
- Blocked default WordPress login/admin routes return a 404 without adding the plugin name to the URL.

## 0.1.0

- Initial public release.
- Mobile OTP registration and login, and mobile/password authentication.
- Three customizable React-based authentication themes and registration fields.
- Support for Melipayamak, Faraz SMS, IPPanel and SMS.ir.
- Optional Bale Safir delivery, welcome SMS, WooCommerce integration, content protection, redirects and hidden login route.
- Persian/RTL support and configurable authentication limits.

