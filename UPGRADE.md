# Upgrade Guide

Within a minor version, upgrading is always the same four commands:

```bash
composer update ssdev/laravel-headless
php artisan headless:upgrade
php artisan migrate
npm run build
```

`headless:upgrade` publishes the migrations a new version added and leaves the ones you already have alone. Anything else that needs your attention is listed below, per version.

## Upgrading to 1.7

If you use the CRM together with booking or the shop, new customers now become contacts, which everyone with `crm.view` can see. Set `crm.contacts_from_customers` to `false` in `config/headless.php` if you do not want that. Earlier customers are not added.

## Upgrading to 1.6

- In the `local` environment the package now answers at `/ssdev-headless`, where you can add modules from the browser. Set `'setup' => ['enabled' => false]` in `config/headless.php` if you do not want the page.
- `headless:install` no longer asks which features you want. Scripts that pass `--features` work as before.
- The frontend build contains only the pages of the features in `config/headless.php`. Run `npm run build` after you change that list by hand.
- If you wrote your own `FeatureModule`, add `description()`, `group()` and `companions()`.

## Upgrading to 1.5

Nothing needs a change. The CMS is off until you run `php artisan headless:add cms --migrate`; then give its permissions to whoever should use it. Turning it on also opens the public addresses `/blog` and `/pages/{link}`. If your application already uses them, set `cms.blog_path` and `cms.pages_path` in `config/headless.php`, or `cms.public` to `false` to keep only the staff pages and their API.

## Upgrading to 1.4

Nothing needs a change. The shop is off until you run `php artisan headless:add shop --migrate`; then give its permissions to whoever should use it. Turning it on also opens the public shop at `/shop`. If your application already uses that path, set `shop.path` in `config/headless.php`, or `shop.public` to `false` to keep only the staff pages.

## Upgrading to 1.3

Nothing needs a change. Booking is off until you run `php artisan headless:add booking --migrate`; then give its permissions to whoever should use it. Turning it on also opens the public booking page at `/book`. If your application already uses that path, set `booking.path` in `config/headless.php`, or `booking.public` to `false` to leave booking to staff.

## Upgrading to 1.2

Nothing needs a change. The CRM is off until you run `php artisan headless:add crm --migrate`; then give its permissions to whoever should use it, on the roles page or with `php artisan headless:permissions:grant admin@example.com crm.view`. To use a currency other than the euro, add `'crm' => ['currency' => 'USD']` to `config/headless.php`.

## Upgrading to 1.1

Run `php artisan headless:upgrade` and `php artisan migrate`. With tenancy on, this adds a `database` column to `tenants`; it stays empty unless you turn on `tenancy.separate_databases`. Nothing else needs a change.

- Your `config/headless.php` lacks the new options, and they stay off until you add them: `registration.fields`, `tenancy.separate_databases`, `tenancy.database_prefix` and `tenancy.migration_paths`. The page sizes in `pagination` apply without it. Copy what you need from the package's `config/headless.php`.
- `users.impersonate` is a new permission nobody has yet. To use it, run `php artisan headless:permissions:sync` and give it from the console: `php artisan headless:permissions:grant admin@example.com users.impersonate`.
- Copies of `layouts/AppLayout.vue` and `layouts/AuthLayout.vue` need `<ImpersonationBanner />`, or an admin signed in as another user has no button to return and can only log out. A copy of `pages/Users/Show.vue` needs the new button.

Files you published before 1.1 have no record of the version they came from, so `headless:upgrade` and `headless:diff` show those that differ from the package as `unknown`. Compare each one once with `php artisan headless:diff <file>` and confirm it with `--reviewed`; from then on only real package changes are reported.

## Upgrading to 1.0.1

Profile photos load through the `public/storage` link, which `headless:install` and `headless:add` now create when it is missing. If your project shows initials instead of uploaded photos, run `php artisan storage:link` once, and add it to your deploy if it is not there yet.

## Upgrading to 1.0 from 0.5

```bash
composer require ssdev/laravel-headless:^1.0
php artisan headless:upgrade
npm run build
```

There are no new migrations or config keys, and nothing changes in the API. Two things can still reach you:

- On the pages, changing a user and sending them a password reset link now count towards `rate_limits.invitations`, and creating a tenant towards `rate_limits.owner_invitations`. Both default to 10 a minute per user, and going over answers 429. Raise them in `config/headless.php` if your admins do more.
- A copy of `BaseSelect.vue` in `resources/js/vendor/headless/` needs `defineOptions({ inheritAttrs: false })` and `v-bind="$attrs"` on `SelectTrigger`. Without them, the filters on the users and tenants pages have a visible label that is not tied to the select.

## Upgrading to 0.5 from 0.4

```bash
composer require ssdev/laravel-headless:^0.5
php artisan headless:install
npm run build
```

Multi-tenancy is optional. Add it with `php artisan headless:add tenancy --migrate`, set `tenancy.base_domain` and `tenancy.central_domain` in `config/headless.php`, and run `npm run build`. The migrations add `tenant_id` to `users`, `roles` and `teams` and make emails and role names unique per tenant; existing accounts, roles and teams become central ones (`tenant_id` 0). With a role model of your own in `permission.models.role`, add `Ssdev\Headless\Features\Tenancy\BelongsToTenant` to it. Sign-up on the central domain is closed with tenancy on; create central admins with `php artisan headless:create-admin`, or give existing ones the new `tenants.view` and `tenants.manage` with `php artisan headless:permissions:grant admin@example.com --all`. Create tenants on the tenants panel or through the `tenants` API.

- New config keys: `tenancy` (with `tenancy.reserved_subdomains`, `tenancy.owner_invitation_expire_minutes` and `tenancy.disks`) and `rate_limits.owner_invitations`. A published `config/headless.php` picks up their defaults; add them only to change them.

## Upgrading to 0.4 from 0.3

```bash
composer require ssdev/laravel-headless:^0.4
php artisan headless:install
npm run build
```

Two-factor authentication is optional. Add it with `php artisan headless:add two-factor --migrate`, then run `npm run build`.

Roles are optional too. Add them with `php artisan headless:add roles --migrate` and run `npm run build`. Admins created before have their permissions directly, but not the new `roles.view` and `roles.manage`; give them every permission with `php artisan headless:permissions:grant admin@example.com --all`, or create a new admin with `php artisan headless:create-admin`, who gets the `Administrator` role.

User management is optional as well. Add it with `php artisan headless:add users --migrate` and run `npm run build`; it adds `SoftDeletes` to `app/Models/User.php`, the `invited_at`, `blocked_at` and `deleted_at` columns and a `user_invitation_tokens` table. Give existing admins the new `users.*` permissions with `php artisan headless:permissions:grant admin@example.com --all`.

Teams are optional too. Add them with `php artisan headless:add teams --migrate` and run `npm run build`. The migration adds a `team_id` column to Spatie's permission tables and keeps every existing assignment global. Scope your own data to the user's `current_team_id`, and implement `Ssdev\Headless\Permissions\GlobalPermission` on permission enums that must never be given inside a team.

- Deleting your own account now removes it for good even if your `User` model already used `SoftDeletes`.
- With teams on, deleting an account that owns a team with other members is refused until the team is handed over.
- The roles and users pages ask for the password before they open, like the API tokens page.
- If your code calls `Ssdev\Headless\Account\ApiTokenAuthenticator::issue()`, call `authenticate()` and then `issueToken()` instead.
- New config keys: `two_factor`, `users`, `teams`, `rate_limits.two_factor`, `rate_limits.invitations` and `rate_limits.team_invitations`. A published `config/headless.php` picks up their defaults; add them only to change them.

## Upgrading to 0.3 from 0.2

```bash
composer require ssdev/laravel-headless:^0.3
php artisan headless:install --migrate
npm run build
```

For 0.3, `headless:install`:

- publishes the Sanctum migration `create_personal_access_tokens_table` (skipped if `php artisan install:api` already published it);
- adds `Laravel\Sanctum\HasApiTokens` to `app/Models/User.php`;
- adds `\Ssdev\Headless\Api\ApiErrorRenderer::register($exceptions);` to `bootstrap/app.php`;
- installs `ssdev/laravel-api-contracts` as a dev dependency and creates `tests/Feature/HeadlessApiContractTest.php` with its snapshots.

The API lives under `/api/v1`. If your application already serves routes there, move one of them with `api.prefix` in `config/headless.php`.

## Upgrading to 0.2 from 0.1

Require the new minor version explicitly, because `^0.1` never installs 0.2:

```bash
composer require ssdev/laravel-headless:^0.2
php artisan headless:install
npm run build
```

`headless:install` skips everything already in place. For 0.2 it also:

- publishes the new migrations `create_permission_tables` (spatie/laravel-permission) and `add_avatar_path_to_users_table`, and offers to run them;
- adds `HasRoles` and `MustVerifyEmail` to `app/Models/User.php`;
- checks your session settings (browser sessions need `SESSION_DRIVER=database`);
- offers to create the first admin account.

Remove any temporary `login` route from your own `routes/web.php`: the package now registers `login`, `register`, `logout` and the password routes itself.
