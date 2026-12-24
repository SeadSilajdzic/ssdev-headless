# Changelog

All notable changes to this project are documented in this file. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.7.0] - 2026-12-24

### Added

- With the CRM on, people who book an appointment or place an order become contacts, unless a contact with their email exists; without an email the phone decides. Existing contacts are never changed. `crm.contacts_from_customers` turns it off.
- The setup page tells you when `APP_URL` is not the address you opened, which breaks uploaded images.

### Changed

- New projects take `tenancy.base_domain` and `tenancy.central_domain` from the host in `APP_URL` instead of `localhost`, so multi-tenancy answers on a Herd or Valet address right away. A published `config/headless.php` keeps its values.

### Fixed

- Installing a feature no longer stops when Composer installed its package but a script of the application failed afterwards, such as `boost:update` in a project without Laravel Boost.

## [1.6.0] - 2026-12-24

### Added

- A setup page at `/ssdev-headless`: pick modules, see the selection on the side and install them in the background. Modules that belong together are added together, with the reason on hover, and can be removed. It answers only the developer's own computer in the `local` environment; `setup.enabled` turns it off. `composer require` ends with a pointer to it.

### Changed

- `headless:install` no longer asks which features you want. It installs the core and the features in `--features`, and points to the setup page.
- The frontend build leaves out the pages of features that are off. `config/headless.php` is read for this, so run `npm run build` after changing `features`; a list that is not made of plain names keeps every page.
- `FeatureModule` has three new methods: `description()`, `group()` and `companions()`.

### Fixed

- When Composer cannot install a package a feature needs, `headless:install` and `headless:add` stop before they change anything. Before, the feature was turned on without its package and the application no longer started.

## [1.5.0] - 2026-12-23

### Added

- A CMS feature, off until you add it with `php artisan headless:add cms`: pages and blog posts written in Markdown, drafts, scheduled publishing, earlier versions and an image library, each with pages, a JSON API and contract tests. Visitors read published pages and the blog without an account. `cms.view`, `cms.edit`, `cms.publish` and `cms.delete` permissions and the `cms` options. With multi-tenancy every tenant has its own site.

## [1.4.0] - 2026-12-23

### Added

- A shop feature, off until you add it with `php artisan headless:add shop`: products with variants, stock and images, categories, shipping methods and orders, each with pages, a JSON API and contract tests. Customers browse, fill a cart and order on public pages without an account, and get emails. Cash on delivery and bank transfer are built in; your own classes add online payments. `shop.view`, `shop.edit`, `shop.orders` and `shop.settings` permissions, the `shop` options, `rate_limits.orders`, and `OrderPlaced`, `OrderPaid` and `OrderStatusChanged` events. With multi-tenancy every tenant has its own shop.

## [1.3.0] - 2026-12-23

### Added

- A booking feature, off until you add it with `php artisan headless:add booking`: services, providers with working hours and time off, a daily schedule and appointments, each with pages, a JSON API and contract tests. Customers book, see and cancel on a public page without an account, and get emails. `booking.view`, `booking.edit`, `booking.delete` and `booking.settings` permissions, the `booking` options, `rate_limits.bookings`, and `AppointmentBooked`, `AppointmentRescheduled` and `AppointmentCancelled` events. With multi-tenancy every tenant has its own calendar and booking page.

## [1.2.0] - 2026-12-23

### Added

- A CRM feature, off until you add it with `php artisan headless:add crm`: companies, contacts, deals on a board with stages of your own, notes, calls, meetings, emails and tasks, each with pages, a JSON API and contract tests. `crm.view`, `crm.edit`, `crm.delete` and `crm.settings` permissions, the `crm.currency` option and a `DealStageChanged` event. With multi-tenancy every tenant has its own records.
- `NavigationItem` takes a `section`, the route name prefix of the other pages on which the item stays marked as active.

### Fixed

- Dates on the users, tenants and API tokens pages follow the language of the application. In a browser set to Bosnian, and other languages Chrome and Edge have no month names for, they showed as "2027 M03 1".

## [1.1.0] - 2026-12-23

### Added

- A database per tenant: with `tenancy.separate_databases` new tenants get a database of their own, created, migrated and dropped with the tenant. `headless:tenants:migrate` migrates them all. Off by default, and existing tenants stay in the shared database.
- Impersonation: with the new `users.impersonate` permission an admin can sign in as another user from the user page and return with one click. Only active users who hold no permission the admin lacks; pages that ask for the password stay closed; blocking the admin, changing their password or signing them out everywhere ends it at once. `ImpersonationStarted` and `ImpersonationEnded` events.
- `registration.fields` adds your own fields to the sign-up page and to `auth/register`, each saved to the users column of the same name.
- `pagination.per_page` and `pagination.max_per_page` set the page size of the users, roles and tenants lists.
- `headless:diff` lists your published frontend files and whether the package changed them since, and compares one with the package version. `headless:publish` records what each copy started from in `resources/js/vendor/headless/published.json`, and `headless:upgrade` names the copies that may miss a change.

### Changed

- Choosing a filter or a sort order on the users, roles and tenants lists adds a step to the browser history, so Back returns to the previous one. Typing a search does not.

### Fixed

- An owner of a team with other members who tried to delete their account was signed out and never saw why it was refused. The account itself was kept.
- Deleting your account opens the application's home page; when that was not an Inertia page, it appeared in a modal over the old one.
- **Back to dashboard** on the error pages opens the dashboard; it opened the application's home page.
- Too many two-factor attempts with a recovery code show the message under that field; before, the code only disappeared.
- The sign-in page shows why a session ended when the server sent the visitor there, for example after a block.
- Page links on the users, roles and tenants lists keep `per_page`; without it the second page could come up empty.

### Security

- Laravel Fortify 1.45 is the minimum, as earlier versions let the login throttle be bypassed with characters the database collation ignores.

## [1.0.1] - 2026-11-09

### Fixed

- `headless:install` and `headless:add` link `public/storage` when it is missing and the avatars disk is local. Nothing created that link before, so on a fresh install uploaded profile photos did not load and the pages showed initials instead.

## [1.0.0] - 2026-11-06

The first stable release. From here on, breaking changes to the API, the config and the swappable classes wait for a major version.

### Changed

- The package archive no longer contains the `phpstan/` directory, which only the package's own analysis uses.

### Fixed

- On the pages, changing a user and sending them a password reset link count towards `rate_limits.invitations`, and creating a tenant towards `rate_limits.owner_invitations`. Each sends mail, and a new email on an invited user sent a new invitation past the limit.
- Every filter on the users and tenants pages has a visible label, and their search fields get the full width they were meant to have, which no longer cuts off the placeholder.
- `BaseSelect` passes `id` and `aria-*` attributes to its trigger. It lost them before, so screen readers had no name for the filters on the users and tenants pages, and the role select on a team invitation was not tied to its label or its error.

## [0.5.2] - 2026-11-06

### Added

- `PUT users/{user}/roles` takes an optional `known_roles`, the role ids the client last read, and answers 422 when they no longer match. The user page sends it, so two managers saving at once cannot overwrite each other.

### Changed

- Only the package's own guest pages send signed-in users to its dashboard; the application's own `guest` routes keep Laravel's default redirect.
- A wrong method on an existing API route answers 405 with an `Allow` header instead of 404.
- The role filter on the users list is ignored without `roles.view`.
- New installs turn off the font fallbacks in `vite.config.ts` that need the optional `fontaine` package, which removes the warning during builds.

### Fixed

- On a tenant's host, signing in, the two-factor challenge, confirming a password and verifying an email return to the page that was asked for instead of the dashboard, and an invitee who has to sign in comes back to the team invitation. Inside a tenant only its own host counts as internal, and on the central level the central domain counts instead of `app.url`.
- An intended URL with control characters or a backslash no longer counts as internal after sign-in: `https://evil.test\@example.com` reads as `example.com` to PHP and as `evil.test` to a browser.
- `headless:install` and `headless:add` edit a `User.php` with Windows line endings, and keep them.
- A crafted request can no longer log out the current browser session through the single-session route.
- A failed save no longer leaves the new avatar file behind.
- With a custom API prefix, an error raised before the API middleware stays JSON on a request that does not ask for it.
- Copying a new API token without HTTPS no longer raises an error; the token stays on screen.
- A recovery code works once also when two challenges arrive at the same moment, on the web and over the API.
- Downloading recovery codes works in older Firefox.
- An invitation whose mail cannot be sent leaves no account behind, and two invitations for one email at the same moment answer a validation error instead of a server error.
- On the session map, a location without a city or country reads "Unknown location", rows can be selected with the keyboard, the current-device pulse respects `prefers-reduced-motion`, and IPv4 addresses written as IPv6 (`::ffff:81.2.69.160`) get a location.

## [0.5.1] - 2026-11-05

### Fixed

- `headless:install` and `headless:add` run `composer require` in the project instead of in the directory the command started from.

## [0.5.0] - 2026-11-05

### Added

- Multi-tenancy (`tenancy`) on `spatie/laravel-multitenancy`: tenants on subdomains, one database with `tenant_id` and the `BelongsToTenant` scope, accounts, sessions, API tokens, reset links, cache, rate limits, files and queued jobs kept apart per tenant, closed sign-up inside tenants, and suspended tenants.
- `Ssdev\Headless\Support\Isolation` for keeping files and keys apart.
- Tenants panel on the central domain (`tenants.view`, `tenants.manage`): create tenants on a checked subdomain with an owner who sets up their account through an invitation, rename, suspend and resume, delete for good after typing the subdomain again (`TenantDeleting` lets the application delete its own rows), the same over the API (`tenants`), and `TenantCreated`, `TenantSuspended`, `TenantResumed` and `TenantDeleted` events.
- User management, roles and teams inside tenants, separate from the central level: roles and teams per tenant (`TenantRole`), Spatie's permission cache per tenant, and the tenant owner in the tenant's `Administrator` role when roles are on.
- A team invitation lets someone without an account create one from the link, also with sign-up closed.

### Changed

- With tenancy on, sign-up on the central domain is closed; central accounts come from `headless:create-admin` and user management invitations.

### Fixed

- Two sign-ups with the same email at once no longer break an application's own surrounding database transaction on PostgreSQL.

## [0.4.0] - 2026-11-04

### Added

- Two-factor authentication, the first selectable feature (`two-factor`): setup with a QR code and a confirmation code, recovery codes shown once, a sign-in challenge on the web and over the API (`auth/two-factor-challenge`), management through `me/two-factor`, and an optional requirement for everyone or for users with given permissions.
- `headless:add` command that adds a feature to an installed project.
- Features declare their migrations, `User` model traits and API contract tests; `headless:install`, `headless:add` and `headless:upgrade` publish them.
- Roles and permissions (`roles`): a roles page under Administration, roles built only from permissions the actor holds, members added by email, a guard that keeps the last role that manages roles, the same over the API (`permissions`, `roles`, `roles/{role}/members`), `RoleAssigned` and `RoleRevoked` events, and `headless:roles:assign`.
- With roles on, `headless:create-admin` gives the admin an `Administrator` role that holds every permission.
- User management (`users`): a users list with search, filters and sorting; invitations that let people choose their own password; changing the name and email; blocking that ends every session and token; password reset links; signing someone out everywhere; soft deletes; roles on the user page; the same over the API (`users`); `UserInvited`, `UserBlocked`, `UserUnblocked` and `UserDeleted` events.
- The roles and users pages ask for the password first.
- Teams (`teams`): create teams and switch between them, invite people with signed links, hand teams over, team roles with a global context for application-wide permissions (`GlobalPermission`), personal teams on registration, and the same over the API.
- Session map on the security page: a world map with a point for every browser session, log out from the map, and the city next to each session. Locations come from an `IpLocator` you configure, with a built-in `MaxMindLocator` for a local GeoLite2 City database; off by default.

### Changed

- Page actions (the `actions` slot of `AppLayout`) sit next to the page title instead of in the top bar.
- Deleting your own account removes it for good, also when the `User` model uses `SoftDeletes`.
- Searches ignore case and treat `%` and `_` as text on SQLite, MySQL and PostgreSQL alike.
- `headless:install` keeps installed features when it runs again and preselects them.
- `ApiTokenAuthenticator::issue()` is split into `authenticate()` and `issueToken()`.

## [0.3.1] - 2026-10-21

### Fixed

- Settings that a release adds to a config group (for example `rate_limits.api`) now apply to applications that published `config/headless.php` earlier, instead of a limit of zero.

## [0.3.0] - 2026-10-21

### Added

- JSON API under `/api/v1` with Laravel Sanctum: token sign-in and sign-out, account (`me`), password, photo, account deletion, verification email, registration, forgot password and personal API tokens.
- API tokens settings page: create tokens with chosen permissions, see the new token once, revoke tokens.
- Token abilities are permission names; a token never has more rights than its owner.
- A password change revokes every other API token, a password reset revokes all of them.
- One JSON error format for the API (`{message}`, plus `errors` for 422) without class names, SQL or stack traces.
- API contracts: every API response is snapshotted in strict mode with `ssdev/laravel-api-contracts`; the installer sets up contract tests in the application.
- Installer publishes the Sanctum token table, adds `HasApiTokens` to the `User` model and registers the API error renderer.
- `api` options and an `api` rate limit in `config/headless.php`.

## [0.2.0] - 2026-10-21

### Added

- Sign in, registration, forgot and reset password, email verification and password confirmation through Laravel Fortify, served by package routes.
- Registration and password reset that never reveal whether an email has an account.
- Rate limits for login (per email and IP, and per IP), registration, password reset, verification, password checks and email changes, configured in `config/headless.php`.
- Honeypot field on public forms.
- Profile settings: name, email change confirmed through the new address, photo upload, password change and account deletion.
- Security settings: browser sessions with log out per device and for every other device.
- Code-defined permissions on `spatie/laravel-permission`, shared with the frontend as `auth.permissions` and checked with `useCan()`.
- Commands `headless:permissions:sync`, `headless:permissions:grant`, `headless:create-admin` and `headless:upgrade`.
- Installer steps that publish migrations, prepare the `User` model and check session settings; `--migrate` runs the migrations and offers to create the first admin.
- Events `PasswordChanged`, `EmailChanged` and `AccountDeleted`.
- `SECURITY.md` with the security matrix and `UPGRADE.md`.

### Changed

- Account links (profile, security) are no longer repeated in the app sidebar; they live in the user menu and the settings navigation.

### Fixed

- Form fields now pass their `id` and ARIA attributes to the input element, so labels and error messages are linked for screen readers.
- Sign-in pages fill the full screen height; the toast region no longer adds an empty row to the page grid.
- Buttons and the user menu show a pointer cursor again (Tailwind 4 defaults buttons to the arrow cursor).

## [0.1.1] - 2026-10-21

### Changed

- `headless:install` explains that no optional features are available yet instead of silently skipping the feature selection.

## [0.1.0] - 2026-10-21

### Added

- `headless:install` command: feature selection, Inertia middleware, Inertia error pages, Vite/Vue/TypeScript scaffolding and npm dependencies; idempotent and never overwrites changed files without confirmation.
- `headless:publish` command to copy a single page, component or layout into the application.
- Feature registry for optional systems, enabled through `config/headless.php`.
- Vite plugin that resolves `@headless/...` imports, preferring published copies in `resources/js/vendor/headless`.
- Theme for Tailwind CSS 4 and a UI kit built on Reka UI.
- App, auth and settings layouts, dashboard page and error pages for 403, 404, 419, 429, 500 and 503.
- Shared Inertia props: authenticated user, navigation, enabled features, translations and flash messages.

[Unreleased]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v1.7.0...HEAD
[1.7.0]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v1.6.0...v1.7.0
[1.6.0]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v1.5.0...v1.6.0
[1.5.0]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v1.4.0...v1.5.0
[1.4.0]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v1.0.1...v1.1.0
[1.0.1]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v0.5.2...v1.0.0
[0.5.2]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v0.5.1...v0.5.2
[0.5.1]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v0.5.0...v0.5.1
[0.5.0]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v0.3.1...v0.4.0
[0.3.1]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/SeadSilajdzic/ssdev-headless/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/SeadSilajdzic/ssdev-headless/releases/tag/v0.1.0
