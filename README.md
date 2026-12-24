# Laravel Headless

An installable Laravel foundation: authentication, user management, roles and permissions, teams, two-factor authentication, multi-tenancy, a CRM, booking, a shop and a CMS — each shipped with a Vue + Inertia UI and a JSON API, plus contract tests for that API in your project.

The code stays in the package, so security fixes and improvements reach your app through `composer update`. Anything you want to change, you publish and own.

## Requirements

- PHP 8.3+
- Laravel 12 or 13
- Node 20+

## Installation

Start from a fresh Laravel application:

```bash
laravel new my-app
cd my-app
composer require ssdev/laravel-headless
php artisan serve
```

Open `http://localhost:8000/ssdev-headless` (or `/ssdev-headless` on your Herd or Valet address), pick the modules you need and press **Install**. The page shows what you picked on the side and adds the modules that belong with it: two-factor authentication brings user management, the CRM brings roles. Hover the question mark to see why, and remove what you do not want; every module also works on its own. The installation runs in the background, and the page follows it and says what is left for you to do. Come back at any time to add more.

Then create the first account with every permission:

```bash
php artisan headless:create-admin
```

A module that is off adds no routes, tables or permissions, and its pages are left out of your frontend build. The code of all modules comes with the package; a third-party package, such as the one behind multi-tenancy, is downloaded only with the module that needs it.

The setup page needs no sign-in, so it answers only in the `local` environment, only requests from the same computer (or from the host of Laravel Sail) and only on a local host name: `localhost`, `*.localhost`, `*.test` or the host of `APP_URL`. Requests through a tunnel or a proxy get a 404. Turn it off with `setup.enabled` in `config/headless.php`.

### What the installation does

It wires up Inertia, Vue, Tailwind and the error pages, and never overwrites a file you changed without asking first: the setup page lists the files it would replace before you start. It is safe to run again.

It also publishes the migrations, adds `HasRoles` (and `MustVerifyEmail` when email verification is on) to `app/Models/User.php`, checks your session settings, links `public/storage` for profile photos, runs the migrations and builds the frontend.

Laravel's `.gitignore` leaves `public/storage` out, so run `php artisan storage:link` as part of each deploy, or uploaded profile photos will not load on the server.

### From the terminal

`php artisan headless:install` installs the core and asks before it migrates and builds. Name the features to install them as well; in CI and scripts add the other options:

```bash
php artisan headless:install --features=teams,two-factor --no-interaction --force --migrate --npm
php artisan headless:create-admin
```

`headless:create-admin` always asks for the password in a hidden prompt, so it never ends up in your shell history.

Add a feature to a project that already has the core:

```bash
php artisan headless:add two-factor --migrate
npm run build
```

`headless:add` runs the same steps as the installer for that feature: config, migrations, `User` model traits and its API contract test. Features installed before stay installed; running it twice changes nothing.

## What the core gives you

- Sign in, registration, forgot and reset password, email verification and password confirmation, with Laravel Fortify doing the work behind package routes.
- Profile settings: name, email (confirmed through a link sent to the new address), photo, password and account deletion.
- Security settings: browser sessions, with log out per device or for every other device. Sessions are listed when `SESSION_DRIVER=database`.
- Permissions with `spatie/laravel-permission`, always available, so `can('...')` works with or without the roles feature.
- A JSON API (`/api/v1`) for everything above, with personal API tokens managed from the settings page.

Registration and password reset never reveal whether an email has an account. Passwords follow `Password::defaults()`, which you configure in your `AppServiceProvider`.

## Configuration

`config/headless.php` covers:

- `features` — the features installed in this project, e.g. `two-factor`.
- `api.enabled`, `api.prefix`, `api.token_expiration` — turn the JSON API off, move it, or make new tokens expire after a number of minutes.
- `two_factor.required`, `two_factor.required_for_permissions`, `two_factor.challenge_expiration` — make two-factor authentication mandatory for everyone or for users with one of the listed permissions, and set how many minutes an API sign-in challenge stays valid.
- `registration.enabled` — turn public sign-up off.
- `registration.fields` — your own sign-up fields, on the page and in `auth/register`, each saved to the `users` column of the same name (add the column with a migration): `'phone' => ['label' => 'Phone', 'type' => 'tel', 'rules' => ['required', 'string', 'max:30']]`. `type` is an HTML input type. Accounts created from an invitation skip them, so keep the column nullable.
- `pagination.per_page`, `pagination.max_per_page` — rows per page of the users, roles and tenants lists, and the most `per_page` may ask for.
- `email_verification` — require a verified email for the dashboard.
- `honeypot.field` — name of the hidden field that traps bots.
- `rate_limits` — attempts per minute for login (per email and IP, and per IP), registration, password reset, verification, password checks, email changes, two-factor codes and the API in general.
- `avatars` — disk, directory, maximum size and dimensions, allowed formats.
- `session_locations.locator`, `session_locations.maxmind_database`, `session_locations.cache_minutes` — turn on the session map (see below).
- `permissions` — your own permission enums (see below).

## Permissions

Permissions are defined in code as backed enums, so every permission the UI offers is one the code actually checks:

```php
use Ssdev\Headless\Permissions\HeadlessPermission;

enum ReportPermission: string implements HeadlessPermission
{
    case View = 'reports.view';
    case Export = 'reports.export';

    public function group(): string
    {
        return 'reports';
    }
}
```

Register the enum in `config/headless.php` (`'permissions' => [ReportPermission::class]`), then:

```bash
php artisan headless:permissions:sync
php artisan headless:permissions:grant ada@example.com reports.view
php artisan headless:permissions:grant ada@example.com --all
```

Check access with permissions, never with role names: `$user->can('reports.view')` in PHP and `useCan()` in Vue:

```ts
import { useCan } from '@headless/composables/useCan';

const can = useCan();
// v-if="can('reports.view')"
```

## JSON API

Everything lives under `/api/v1` and authenticates with Sanctum bearer tokens.

```bash
curl -X POST https://app.test/api/v1/auth/token \
  -H "Accept: application/json" \
  -d email=ada@example.com -d password=secret -d device_name=cli
# {"data":{"token":"1|…","token_type":"Bearer","expires_at":null}}

curl https://app.test/api/v1/me -H "Authorization: Bearer 1|…"
```

| Method | Path | |
|---|---|---|
| POST | `auth/token` | sign in, returns a token |
| DELETE | `auth/token` | revoke the current token |
| POST | `auth/register` | sign up (answers the same for new and existing emails) |
| POST | `auth/forgot-password` | send a reset link (answers the same for every email) |
| GET, PUT, DELETE | `me` | read, update or delete your account (`current_password` / `password` where needed) |
| PUT | `me/password` | change your password |
| POST, DELETE | `me/avatar` | upload or remove your photo |
| POST | `me/email/verification-notification` | resend the verification email |
| GET, POST | `tokens` | list tokens, create one (`password` required) |
| DELETE | `tokens/{id}` | revoke one of your tokens |

Token abilities are permission names. A token never has more rights than its owner: it can use a permission only when it was given that permission and its owner still has it. Tokens created at sign-in get `*`, which means "whatever the owner may do".

Abilities limit permission checks only: every token can read and update its owner's account and list or revoke the owner's tokens, while changing the email or password, deleting the account and creating a token still need the password. A password change revokes every other token, and a password reset revokes all of them.

Every error has one shape: `{"message": "..."}`, plus `"errors"` for 422 validation errors. Errors never include class names, SQL or stack traces outside debug mode, and the API answers in JSON even without an `Accept` header.

A single-page app on the same domain can use Sanctum's cookie mode instead of tokens; enable it with `$middleware->statefulApi()` in `bootstrap/app.php`.

The installer adds `ssdev/laravel-api-contracts` to your project with `tests/Feature/HeadlessApiContractTest.php` and its snapshots, so a customisation that changes an API response shows up as a failing contract.

## Two-factor authentication

Pick it on the setup page at `/ssdev-headless` or run `php artisan headless:add two-factor --migrate`. It adds `Laravel\Fortify\TwoFactorAuthenticatable` to `app/Models/User.php` and publishes Fortify's `add_two_factor_columns_to_users_table` migration.

Users turn it on under **Settings → Two-factor authentication**, after confirming their password: they scan the QR code (or type the setup key), confirm with a code from their app, and see their recovery codes once. Regenerating the recovery codes and turning it off sit behind the same password confirmation. Every code works once, a used recovery code is replaced, and code entry is rate limited.

To make it mandatory, set `two_factor.required` to `true`, or list permissions in `two_factor.required_for_permissions`. Until those users turn it on, every page sends them to the setup and every API request answers 403, except signing out, password confirmation and the two-factor endpoints. This covers your own routes too.

Over the API, a user with two-factor authentication gets a challenge instead of a token:

```bash
curl -X POST https://app.test/api/v1/auth/token -H "Accept: application/json" \
  -d email=ada@example.com -d password=secret -d device_name=cli
# 202 {"data":{"two_factor":true,"challenge_token":"…","expires_at":"…"}}

curl -X POST https://app.test/api/v1/auth/two-factor-challenge -H "Accept: application/json" \
  -d challenge_token=… -d code=123456
# 201 {"data":{"token":"2|…","token_type":"Bearer","expires_at":null}}
```

Send `recovery_code` instead of `code` to use a recovery code. A challenge stays valid for `two_factor.challenge_expiration` minutes and lives in the cache, so several servers need a shared cache store.

| Method | Path | |
|---|---|---|
| POST | `auth/two-factor-challenge` | answer a sign-in challenge with `code` or `recovery_code` |
| GET | `me/two-factor` | status: `disabled`, `pending` or `enabled` |
| POST | `me/two-factor` | start the setup (`password`); returns the secret, `otpauth_url` and a QR code |
| POST | `me/two-factor/confirm` | finish the setup with a `code`; returns the recovery codes |
| POST | `me/two-factor/recovery-codes` | create new recovery codes (`password`) |
| DELETE | `me/two-factor` | turn it off (`password`) |

Fortify's events fire for the web and the API alike, so you can log them: `TwoFactorAuthenticationEnabled`, `TwoFactorAuthenticationConfirmed`, `TwoFactorAuthenticationDisabled`, `RecoveryCodesGenerated`, `RecoveryCodeReplaced`, `TwoFactorAuthenticationChallenged`, `TwoFactorAuthenticationFailed` and `ValidTwoFactorAuthenticationCodeProvided`.

## Roles

Pick it on the setup page at `/ssdev-headless` or run `php artisan headless:add roles --migrate`. A role groups permissions, so many people can get the same access at once. People with `roles.view` see **Administration → Roles**; people with `roles.manage` as well also create, change and delete roles and add or remove their members by email. The pages ask for the password first, like the API tokens page.

Three rules keep roles from becoming a way around permissions:

- Nobody can give a role a permission they do not hold themselves, and only someone who holds every permission of a role can change it, delete it or hand it out.
- Some role that manages roles always keeps a member, so the last person who can manage roles cannot be removed or demoted.
- Access is still checked with permissions, never with role names: `$user->can('reports.view')` and `useCan()` work the same whether a permission comes from a role or was granted directly.

With roles on, `headless:create-admin` puts the new admin into an `Administrator` role that holds every registered permission. Give someone an existing role from the console with:

```bash
php artisan headless:roles:assign ada@example.com Editor
```

Over the API (`auth:sanctum`; token abilities limit what a token may do):

| Method | Path | |
|---|---|---|
| GET | `permissions` | the permissions you can give a role, grouped (`roles.view` or `roles.manage`) |
| GET | `roles` | roles with member and permission counts; `search`, `sort` (`name`, `users_count`, `created_at`), `direction`, `per_page` (`roles.view`) |
| POST | `roles` | create a role from `name` and `permissions` (`roles.manage`) |
| GET | `roles/{role}` | one role with its permissions (`roles.view`) |
| PUT | `roles/{role}` | change the `name` and `permissions` (`roles.manage`) |
| DELETE | `roles/{role}` | delete the role (`roles.manage`) |
| GET | `roles/{role}/members` | the members, 20 per page (`roles.view`) |
| POST | `roles/{role}/members` | add a member by `email` (`roles.manage`) |
| DELETE | `roles/{role}/members/{user}` | remove a member (`roles.manage`) |

`Ssdev\Headless\Features\Roles\Events\RoleAssigned` and `RoleRevoked` fire whenever someone gets or loses a role, with the role, the user and the actor (`null` when it came from the console). Inside a database transaction they wait for the commit, so a change that is rolled back is never announced.

## User management

Pick it on the setup page at `/ssdev-headless` or run `php artisan headless:add users --migrate`. It adds `Illuminate\Database\Eloquent\SoftDeletes` to `app/Models/User.php`, three columns to `users` (`invited_at`, `blocked_at` and `deleted_at`) and a `user_invitation_tokens` table, so invitation links never mix with password reset links. People with `users.view` see **Administration → Users**: a list with search, filters for status, verified email, role and registration date, sorting and paging. The pages ask for the password first.

| Permission | Lets you |
|---|---|
| `users.view` | see the list and the details of a user |
| `users.create` | invite people and send an invitation again |
| `users.update` | change the name and email, send a password reset link, sign someone out everywhere (needs the `database` session driver) |
| `users.block` | block and unblock |
| `users.delete` | delete |
| `users.impersonate` | sign in as another user |

- **Invitations.** An admin enters a name and an email; the person gets a link to choose their own password, so nobody else ever knows it. The link works once, only for that email, and expires after `users.invitation_expire_minutes` (a week); sending it again replaces the old one. Invitations are limited by `rate_limits.invitations` per minute; on the pages, changing a user and sending a password reset link count towards the same limit, because each can send mail.
- **Blocking** signs the person out everywhere at once, revokes their API tokens and ends "remember me". They cannot sign in again, on the web or over the API, until someone unblocks them.
- **Deleting** is a soft delete: the account stays in the database, cannot sign in and keeps its email taken. Deleting your own account from the profile page still removes it for good.
- Nobody can block or delete themselves. The last active user with `users.block` cannot be deleted, and with roles on, neither can the last member of the last role that manages roles.
- **Signing in as a user** opens the application as that person sees it, with a banner to return to your own account. It works only for active users who hold no permission you lack, in any team, so it never adds permissions. Your password confirmation does not carry over, so whatever asks for the password (email, password, two-factor, API tokens, administration, deleting the account) stays closed; everything else is done as that user. It ends at once when you are blocked, lose the permission, change your password or are signed out everywhere, and is not available over the API.
- With roles on, the user page also shows the user's roles; people with `roles.manage` can change those they fully hold.

Over the API (`auth:sanctum`, same permissions):

| Method | Path | |
|---|---|---|
| GET | `users` | users; `search`, `status` (`active`, `invited`, `blocked`), `verified`, `role`, `registered_from`, `registered_to` (`Y-m-d`), `sort` (`name`, `email`, `created_at`), `direction`, `per_page` |
| POST | `users` | invite (`name`, `email`) |
| GET | `users/{user}` | one user |
| PUT | `users/{user}` | change `name` and `email`; a new email has to be verified again |
| DELETE | `users/{user}` | delete |
| POST, DELETE | `users/{user}/block` | block, unblock |
| POST | `users/{user}/invitation` | send the invitation again |
| POST | `users/{user}/password-reset` | send a password reset link |
| DELETE | `users/{user}/sessions` | sign out everywhere |
| GET, PUT | `users/{user}/roles` | the user's roles; set them with `roles` (role ids), and send `known_roles` (the ids you last read) to get a 422 instead of overwriting someone else's change. Only with roles on |

`Ssdev\Headless\Features\Users\Events\UserInvited`, `UserBlocked`, `UserUnblocked`, `UserDeleted`, `ImpersonationStarted` and `ImpersonationEnded` carry the user and the admin who acted. Log the last two if you need a record of who acted as whom; `ImpersonationEnded` does not fire when the session just expires.

## Teams

Pick it on the setup page at `/ssdev-headless` or run `php artisan headless:add teams --migrate`. It adds the `teams`, `team_user` and `team_invitations` tables, a `current_team_id` column on `users`, and a `team_id` column to Spatie's permission tables; assignments made before stay global.

- Anyone can create teams and switch between them with the switcher under the logo. The current team is the user's `current_team_id`; scope your own data to it.
- The owner renames and deletes the team, invites people by email, removes members and hands the team over to another member. The owner cannot leave without handing it over, and an account that owns a team with other members cannot be deleted until it does.
- Only the owner sees the members' email addresses; other members see names, and their own address.
- An invitation is a signed link that expires after `teams.invitation_expire_minutes` (a week), works once and only for the address it was sent to, once that address is verified; another account that opens it sees neither the team nor the address. Someone without an account creates one from the link, even with sign-up closed, and inside a tenant the account belongs to that tenant; someone with an account signs in first. Inviting the same address again refreshes the invitation. Invitations are limited by `rate_limits.team_invitations` per minute.
- With `teams.personal_team` on, every new account gets a team of its own.

With roles on, permissions follow Spatie's teams mode with a global context:

- Roles given on the roles page or the user page are global and count in every team. Roles the owner gives a member on the team page count only in that team.
- A permission that implements `Ssdev\Headless\Permissions\GlobalPermission` (all of `users.*` and `roles.*`) counts only when given globally. Inside a team it can neither be given nor used, so owning a team never leads to managing users or roles. Implement the interface on your own permission enums for permissions that must work the same way.
- Create global roles through the roles page or `Role::query()->create()`; Spatie's `Role::create()` stamps the current team (0) on the role, and such a role cannot be given inside a team.

Over the API (`auth:sanctum`):

| Method | Path | |
|---|---|---|
| GET, POST | `teams` | your teams; create one (`name`) |
| GET, PUT, DELETE | `teams/{team}` | one team; rename; delete (owner) |
| PUT | `me/current-team` | switch (`team_id`) |
| GET | `teams/{team}/members` | the members; `email` is null unless you own the team or it is yours |
| DELETE | `teams/{team}/members/{user}` | remove a member (owner) |
| DELETE | `teams/{team}/membership` | leave the team |
| PUT | `teams/{team}/owner` | hand the team over (`user_id`, owner) |
| GET, POST | `teams/{team}/invitations` | pending invitations; invite (`email`, `role` with roles on) |
| DELETE | `teams/{team}/invitations/{invitation}` | cancel an invitation |
| POST | `team-invitations/{invitation}/accept` | accept, sending the `expires` and `signature` of the mailed link |
| PUT | `teams/{team}/members/{user}/roles` | set a member's team roles (`roles`, owner, roles on) |

`Ssdev\Headless\Features\Teams\Events\TeamMemberRolesUpdated` fires after a member's team roles change.

## Multi-tenancy

Pick it on the setup page at `/ssdev-headless` or run `php artisan headless:add tenancy --migrate`. It installs `spatie/laravel-multitenancy`, adds a `tenants` table and a `tenant_id` column to `users` (and to `roles` and `teams` when you use them), and adds `BelongsToTenant` to `app/Models/User.php`.

Every tenant lives on a subdomain of `tenancy.base_domain`, such as `acme.example.com`, and `tenancy.central_domain` is the platform's own domain. Both start as the host in `APP_URL`; change them in `config/headless.php` when the platform lives elsewhere. Any other host, an IP address included, answers 404, except the paths in `tenancy.any_host_paths` (`up`, for health checks), which run on the central level. Leave `SESSION_DOMAIN` empty, so a session cookie stays on its own subdomain.

- An account belongs to one tenant: the same email in another tenant is a separate account with its own password, sessions, API tokens and reset links. `tenant_id` 0 is the central level, so accounts that existed before become central accounts.
- `tenant_id` never comes from a request. `BelongsToTenant` limits every query to the current tenant and fills new rows from it, and saving a model never moves it to another tenant. A mass `update()` skips model events, so never pass `tenant_id` to one. Use it on your own models with an indexed `unsignedBigInteger('tenant_id')->default(0)` column.
- Kept apart per tenant: queries, sessions, API tokens, password reset links, the default cache store, rate limits, avatars (under `tenants/{id}/`) and queued jobs, which run in the tenant that dispatched them. Use `Ssdev\Headless\Support\Isolation` for your own files (`path()`) and keys (`key()`).
- Run code for one tenant with `$tenant->execute(fn () => SendReport::dispatch())`; jobs dispatched there run in that tenant.
- Sign-up inside a tenant is off; turn it on with `tenancy.registration`.
- A suspended tenant shows a suspension page, its API answers 403 and nobody can sign in.
- User management, roles and teams work inside every tenant and, separately, on the central level: a tenant's admins see and manage only its accounts, roles and teams. Each tenant defines its own roles; the package sets `permission.models.role` to `Ssdev\Headless\Features\Tenancy\TenantRole` and keeps Spatie's permission cache per tenant. With a role model of your own, add `BelongsToTenant` to it. Teams belong to the tenant they were created in.

### A database per tenant

By default all tenants share one database. With `tenancy.separate_databases` set to `true`, every tenant created from then on gets a database of its own on the central connection's server (MySQL, MariaDB, PostgreSQL or SQLite); tenants that exist already stay in the shared one, and both kinds work side by side.

- The database user must be allowed to create and drop databases. Names are `{central database}_tenant_{id}`; `tenancy.database_prefix` replaces everything before the id.
- Inside such a tenant its database is the default connection, so accounts, roles, teams, API tokens, database sessions and your own models live there. Tenants, queued jobs, failed jobs, the database cache and reset links stay in the central database. A model with a fixed `$connection` keeps using that one.
- Tenant databases get the same migrations as the central one, so every table exists in both. To run others, list absolute directories in `tenancy.migration_paths`; they must include the package's migrations.
- **After every `php artisan migrate`, run `php artisan headless:tenants:migrate`.** It migrates each tenant database and adds new permissions. One that fails does not stop the others, and the command then exits with an error. `--tenant=acme` limits it to one tenant.
- Creating a tenant runs all migrations within the request, so it takes seconds longer. If a step fails, the tenant and its database are removed again.
- Deleting a tenant drops its database after `TenantDeleting`. Back up tenant databases as well as the central one.

### Tenants panel

Platform admins manage tenants on the central domain under **Administration → Tenants**. Sign-up on the central domain is closed: central accounts come from `php artisan headless:create-admin`, who gets every permission including `tenants.*`, and from user management invitations. The panel and its API answer 404 on a tenant's host, and `tenants.*` never count inside a tenant, even when given to an account there.

| Permission | Lets you |
|---|---|
| `tenants.view` | see the list and the details of a tenant |
| `tenants.manage` | create, rename, suspend, resume and delete tenants, and send the owner's invitation again |

- **Creating** takes a name, a subdomain and the owner's email. The subdomain is 3 to 63 lowercase letters, digits and hyphens, not starting or ending with a hyphen and not one of `tenancy.reserved_subdomains` (`www`, `admin`, `api`…). It never changes afterwards; only the name does.
- **The owner** is the tenant's first account. It holds every permission of the tenant except `tenants.*`, through the tenant's `Administrator` role when roles are on, so it manages everyone else. It gets an invitation to choose a name and a password on the tenant's subdomain; the link works once, only for that email, and expires after `tenancy.owner_invitation_expire_minutes` (a week). Sending it again replaces the old link, at most `rate_limits.owner_invitations` times a minute; on the panel, creating a tenant counts towards the same limit.
- **Suspending** closes the tenant's site and API until it is resumed.
- **Deleting** is permanent and needs the subdomain typed again. It removes the tenant's accounts with their API tokens, sessions, role assignments and reset links, its roles and teams, and the tenant's directory (`tenants/{id}/`) on the avatars disk, the default disk and the disks listed in `tenancy.disks`. Delete your own rows on `TenantDeleting`, which runs inside the tenant and the deletion's transaction, so a model with `BelongsToTenant` sees only that tenant's rows:

```php
use Illuminate\Support\Facades\Event;
use Ssdev\Headless\Features\Tenancy\Events\TenantDeleting;

Event::listen(TenantDeleting::class, fn () => Project::query()->delete());
```

Over the API on the central domain (`auth:sanctum`, same permissions):

| Method | Path | |
|---|---|---|
| GET | `tenants` | tenants; `search`, `status` (`active`, `suspended`), `sort` (`name`, `subdomain`, `created_at`), `direction`, `per_page` |
| POST | `tenants` | create (`name`, `subdomain`, `owner_email`) |
| GET | `tenants/{tenant}` | one tenant, with its URL and owner |
| PUT | `tenants/{tenant}` | rename (`name`) |
| DELETE | `tenants/{tenant}` | delete, sending `subdomain` to confirm |
| POST, DELETE | `tenants/{tenant}/suspension` | suspend, resume |
| POST | `tenants/{tenant}/owner-invitation` | send the owner's invitation again |

`Ssdev\Headless\Features\Tenancy\Events\TenantCreated`, `TenantSuspended` and `TenantResumed` carry the tenant and the admin who acted; `TenantDeleted` carries the former tenant's id and subdomain and the admin.

## CRM

Pick it on the setup page at `/ssdev-headless` or run `php artisan headless:add crm --migrate`. It adds companies, contacts, deals on a board, and activities: notes, calls, meetings, emails and tasks. It needs no other feature and no extra package.

- **Records belong to the application**, not to a team or to one person: everyone with `crm.view` sees all of them. With multi-tenancy each tenant has its own records and stages, and deleting a tenant deletes them.
- **Customers become contacts** when booking or the shop is on too: whoever books or orders is added, unless a contact with the same email exists. Without an email the phone decides, and an appointment with only a name adds nobody. Existing contacts are never changed. `crm.contacts_from_customers` turns this off.
- **An owner** is the person responsible for a company, contact or deal. Only active accounts with `crm.view` can be chosen, so customers who signed up are never listed. When an account is deleted, its records stay without an owner; block an account and it keeps what it has.
- **Deals** move through stages, by dragging them on the board or from a menu. A stage counts as open, won or lost; moving a deal to a won or lost one records when it closed, and moving it back clears that. The board shows up to 50 deals per stage and adds up all of them; the list has the rest.
- **Stages** start as Lead, Qualified, Proposal, Negotiation, Won and Lost, and are yours to rename, reorder and add to, up to 20. A stage with deals cannot be deleted, and at least one of each kind remains. What a stage counts as cannot be changed later.
- **Tasks** have a due date and an assignee; **Tasks** in the menu shows your own open ones first. Activities cannot be edited. Authors with `crm.edit` can delete their own, and `crm.delete` covers everyone's.
- Deleting a company keeps its contacts and deals, deleting a contact keeps their deals, and a record's activities go with it.

All amounts are in one currency, `crm.currency` in `config/headless.php` (`EUR`). Changing it does not convert amounts.

| Permission | Allows |
| --- | --- |
| `crm.view` | Seeing every company, contact, deal, activity and stage. The others need it too. |
| `crm.edit` | Adding and changing records, moving deals, adding activities and completing tasks |
| `crm.delete` | Deleting records and anyone's activities |
| `crm.settings` | Changing the deal stages |

The API is under `/api/v1/crm`; `PUT` replaces the whole record, so a field you leave out becomes empty:

| Method and path | Permission | |
| --- | --- | --- |
| `GET`, `POST` `companies`, `contacts`, `deals` | `crm.view`, `crm.edit` | Lists take `search`, `owner` (an id or `me`), `sort`, `direction`, `page` and `per_page`; contacts also `company`; deals also `status` (`open`, `won`, `lost`), `stage`, `company` and `contact` |
| `GET`, `PUT`, `DELETE` `companies/{id}`, `contacts/{id}`, `deals/{id}` | `crm.view`, `crm.edit`, `crm.delete` | |
| `PUT` `deals/{id}/stage` | `crm.edit` | Moves the deal; takes `stage_id` |
| `GET`, `POST` `activities` | `crm.view`, `crm.edit` | `subject_type` (`company`, `contact`, `deal`) and `subject_id` name the record |
| `DELETE` `activities/{id}` | `crm.edit` or `crm.delete` | |
| `PUT`, `DELETE` `activities/{id}/completion` | `crm.edit` | Completes or reopens a task |
| `GET` `tasks` | `crm.view` | Takes `assignee` (an id, `me` or `all`; `me` by default) and `status` (`open` or `completed`) |
| `GET` `stages` | `crm.view` | |
| `POST` `stages`, `PUT`, `DELETE` `stages/{id}`, `PUT` `stages/order` | `crm.settings` | The order takes `stages`, a list of ids |

`Ssdev\Headless\Features\Crm\Events\DealStageChanged` carries the deal, the stage it left, the one it entered and the user who moved it, for example to notify someone when a deal is won.

## Booking

Pick it on the setup page at `/ssdev-headless` or run `php artisan headless:add booking --migrate`. Customers book appointments on a public page, and staff run the calendar. It needs no other feature and no extra package.

To open for booking, add a **service** (how long it takes, an optional price and break afterwards), then a **provider**: a person, a room or anything else that can be booked, with the services they offer and their working hours. A provider can be linked to an account with `booking.view`, which then gets an email when a customer books or cancels.

- **Customers** open `/book`, choose a service, a provider or "Anyone", and a free time. They need no account; a private link in the confirmation email shows the appointment and lets them cancel it. With "Anyone", the free provider with the fewest appointments that day gets it.
- **Free times** come from working hours, minus time off and what is booked, and respect the notice and the furthest day set in the config.
- **Staff** see each day per provider in the schedule. They can book at any time, also outside working hours, but never over another appointment of the same provider. The time is checked again under a lock when it is saved, so two people cannot get the same one.
- **An appointment** keeps the length and price it was booked with when the service changes later. It ends up completed, cancelled or as "did not come". Customers with an email hear about a booking, a new time and a cancellation, but not about appointments in the past.
- A service or provider with appointments cannot be deleted, only hidden from customers.

Options in `config/headless.php`, under `booking`:

| Option | Default | |
| --- | --- | --- |
| `timezone` | `null` | Timezone of working hours and of the times people see; `null` uses `app.timezone` |
| `public` | `true` | The public page and API; `false` leaves booking to staff |
| `path` | `book` | Address of the public page |
| `currency` | `EUR` | Currency of the prices |
| `slot_minutes` | `30` | Minutes between two start times customers are offered |
| `min_notice_minutes` | `120` | How long before the start customers may still book |
| `cancel_notice_minutes` | `1440` | How long before the start customers may still cancel |
| `max_days_ahead` | `60` | The furthest day customers may book |

A visitor can make `rate_limits.bookings` bookings a minute (5) per IP address.

| Permission | Allows |
| --- | --- |
| `booking.view` | Seeing the schedule and every appointment. The others need it too. |
| `booking.edit` | Booking, changing and cancelling appointments |
| `booking.delete` | Deleting appointments, with the customer's details |
| `booking.settings` | Services, providers, working hours and time off |

The API is under `/api/v1/booking`; `PUT` replaces the whole record. Times may carry an offset, and without one they are in the booking timezone:

| Method and path | Permission | |
| --- | --- | --- |
| `GET`, `POST` `appointments` | `booking.view`, `booking.edit` | The list takes `search`, `status`, `service`, `provider`, `from`, `to`, `sort`, `direction`, `page` and `per_page` |
| `GET`, `PUT`, `DELETE` `appointments/{id}` | `booking.view`, `booking.edit`, `booking.delete` | |
| `PUT` `appointments/{id}/status` | `booking.edit` | `booked`, `completed`, `no_show` or `cancelled` |
| `GET` `availability` | `booking.view` | Free times by day; takes `service`, `provider`, `from` and `days` (7, at most 31) |
| `GET` `services`, `providers`, `time-off`, `services/{id}`, `providers/{id}` | `booking.view` | |
| `POST` `services`, `providers`, `time-off`; `PUT`, `DELETE` `services/{id}`, `providers/{id}`; `DELETE` `time-off/{id}` | `booking.settings` | |
| `GET` `public/services`, `public/availability` | none | What customers can book |
| `POST` `public/appointments` | none | Takes `service_id`, `provider_id` (optional), `starts_at`, `name`, `email`, `phone` and `note`; answers with a `reference` |
| `GET`, `DELETE` `public/appointments/{reference}` | none | Shows or cancels the appointment |

`AppointmentBooked`, `AppointmentRescheduled` and `AppointmentCancelled` in `Ssdev\Headless\Features\Booking\Events` carry the appointment, for example to send a text message.

## Shop

Pick it on the setup page at `/ssdev-headless` or run `php artisan headless:add shop --migrate`. Customers order on public pages, and staff look after products and orders. It needs no other feature and no extra package.

To open the shop, add a **shipping method** (for pickup in person, one with the price 0) and then **products**. Without a shipping method nobody can order.

- **Customers** open `/shop`, fill a cart and order without an account. A private link in the confirmation email shows the order and its status.
- **Every product has at least one variant**, such as a size, with its own price, code and stock. An empty stock means it is not counted.
- **Stock** goes down when an order is placed, in one step in the database, so two customers cannot buy the last piece. Cancelling an order puts the items back, and is final.
- **Prices always come from the database.** If one changes while a customer fills in the form, the order is refused and the new total is shown.
- **An order** keeps the names and prices it was placed with when products change or are deleted. Orders cannot be deleted.
- **Prices include tax.** Set `tax_rate` to show how much of the total it is.
- Accounts with `shop.orders` get an email about each new order; customers get one when it is placed, shipped or cancelled.

Options in `config/headless.php`, under `shop`:

| Option | Default | |
| --- | --- | --- |
| `public` | `true` | The public pages and API; `false` keeps only the staff pages |
| `path` | `shop` | Address of the public pages |
| `currency` | `EUR` | The one currency of prices and orders; an order keeps the one it was placed in |
| `tax_rate` | `null` | Percent of tax included in prices |
| `payment_methods` | cash on delivery, bank transfer | Classes customers can choose between |
| `bank_details` | `null` | Shown to customers who pay by bank transfer, which is offered once this is filled in |
| `notify_staff` | `true` | Emails about new orders to accounts with `shop.orders` |
| `images` | | Disk, directory, size limits and file types of product images |

A visitor can place `rate_limits.orders` orders a minute (5) per IP address. The options are the same for every tenant.

### Online payments

The package connects to no payment service. Add yours with a class that implements `Ssdev\Headless\Features\Shop\Payments\PaymentMethod`, and list it in `shop.payment_methods`:

```php
final class CardPayment implements PaymentMethod
{
    public function __construct(private PaymentGateway $gateway) {}

    public function key(): string { return 'card'; }

    public function label(): string { return __('Card'); }

    public function isAvailable(): bool { return true; }

    public function instructions(Order $order): ?string { return null; }

    public function isOnline(): bool { return true; }

    // The page of the payment service, for $order->total in $order->currency.
    public function paymentUrl(Order $order): ?string { return $this->gateway->checkoutUrl($order); }
}
```

Customers go there after ordering, and can return to it from their order page until it is paid. When the service confirms the payment to your application, check that the message is genuine and that the amount matches, then call `app(OrderService::class)->markPaid($order)`. Repeated calls change nothing.

### Permissions and API

| Permission | Allows |
| --- | --- |
| `shop.view` | Seeing products and shipping methods. The others need it too. |
| `shop.edit` | Products, their images and categories |
| `shop.orders` | Seeing and handling orders, with the customers' details |
| `shop.settings` | Shipping methods |

The API is under `/api/v1/shop`; `PUT` replaces the whole record. Only a variant's `stock` stays as it is when left out, so saving a product does not undo what was sold in the meantime:

| Method and path | Permission | |
| --- | --- | --- |
| `GET` `products`, `products/{id}`, `categories`, `shipping` | `shop.view` | The product list takes `search`, `category`, `stock=sold_out`, `sort`, `direction`, `page` and `per_page` |
| `POST` `products`; `PUT`, `DELETE` `products/{id}` | `shop.edit` | `variants` is a list; send the `id` of those that already exist, as the others are removed |
| `POST` `products/{id}/images`; `PUT` `products/{id}/images/{image}/first`; `DELETE` `products/{id}/images/{image}` | `shop.edit` | Upload as `image` |
| `POST` `categories`; `PUT`, `DELETE` `categories/{id}` | `shop.edit` | |
| `POST` `shipping`; `PUT`, `DELETE` `shipping/{id}` | `shop.settings` | |
| `GET` `orders`, `orders/{id}` | `shop.orders` | The list takes `search`, `status`, `payment` (`paid`, `unpaid`), `sort`, `direction`, `page` and `per_page` |
| `PUT` `orders/{id}/status` | `shop.orders` | `new`, `processing`, `shipped`, `completed` or `cancelled` |
| `POST`, `DELETE` `orders/{id}/payment` | `shop.orders` | Marks the order as paid or not paid |
| `GET` `public/products`, `public/products/{slug}`, `public/categories`, `public/checkout-options` | none | What customers can buy, and how to ship and pay |
| `POST` `public/cart` | none | Prices `items`, a list of `variant_id` and `quantity` |
| `POST` `public/orders` | none | Takes `items`, `name`, `email`, `phone`, `address`, `postal_code`, `city`, `country`, `note`, `shipping_method_id`, `payment_method` and the `total` the customer saw; answers with a `reference` and a `payment_url` |
| `GET` `public/orders/{reference}`, `POST` `public/orders/{reference}/pay` | none | Shows the order, or answers with the address to pay it at |

`OrderPlaced`, `OrderPaid` and `OrderStatusChanged` in `Ssdev\Headless\Features\Shop\Events` carry the order.

## CMS

Pick it on the setup page at `/ssdev-headless` or run `php artisan headless:add cms --migrate`. Staff write pages and blog posts, and visitors read them without an account. It needs no other feature and no extra package.

- **Pages** (`/pages/about-us`) hold lasting content; those with a menu position are in the menu of the website. **Posts** are listed on `/blog`, newest first.
- **Texts are Markdown.** HTML in a text is shown as text, and unsafe links are dropped.
- **A new entry is a draft.** Publish it at once or at a set time; a scheduled entry appears by itself, without a queue or scheduler. People with `cms.view` can preview it at its public address, where everyone else gets a 404.
- **The last 20 texts that were replaced** are kept, and can be restored.
- **Images** are uploaded once and used in any text as `![](media:12)` or as the main image. An image that a text uses, now or in an earlier version, cannot be deleted.
- Visitors do not see who wrote an entry.

Images are stored on the `public` disk, so run `php artisan storage:link` once. Uploaded images are public, also while the text that uses them is a draft.

Options in `config/headless.php`, under `cms`:

| Option | Default | |
| --- | --- | --- |
| `public` | `true` | The public pages and API; `false` keeps only the staff pages and their API |
| `pages_path` | `pages` | Address of pages |
| `blog_path` | `blog` | Address of the blog |
| `media` | | Disk, directory, size limits and file types of images |

### Permissions and API

| Permission | Allows |
| --- | --- |
| `cms.view` | Seeing entries, drafts included, and images. The others need it too. |
| `cms.edit` | Writing drafts, uploading and describing images |
| `cms.publish` | Publishing and taking back; together with `cms.edit`, changing what is published or scheduled |
| `cms.delete` | Deleting entries and images |

The API is under `/api/v1/cms`; `PUT` replaces the whole entry, except that its `slug` stays when left out. `posts` has the same endpoints as `pages`:

| Method and path | Permission | |
| --- | --- | --- |
| `GET` `pages`, `pages/{id}`, `pages/{id}/revisions` | `cms.view` | The list takes `search`, `status` (`draft`, `scheduled`, `published`), `sort`, `direction`, `page` and `per_page` |
| `POST` `pages`; `PUT` `pages/{id}` | `cms.edit` | `title`, `slug`, `excerpt`, `body`, `cover_id` and `menu_position` |
| `POST` `pages/{id}/revisions/{revision}/restore` | `cms.edit` | |
| `PUT`, `DELETE` `pages/{id}/publication` | `cms.publish` | Publishes now or at `published_at`, or turns the entry back into a draft |
| `DELETE` `pages/{id}` | `cms.delete` | |
| `GET` `media` | `cms.view` | The list takes `search`, `sort`, `direction`, `page` and `per_page` |
| `POST` `media`; `PUT` `media/{id}` | `cms.edit` | Upload as `image`; `alt` describes it |
| `DELETE` `media/{id}` | `cms.delete` | |
| `GET` `public/menu`, `public/pages/{slug}`, `public/posts`, `public/posts/{slug}` | none | Only what is published, with the text as `html` |

## Session map

The security page can show where a user is signed in: a world map with a point for every browser session, a popup to log a device out, and the city next to each session in the list. It stays off until you choose where locations come from, so no IP address leaves your server unless you decide it should.

To use a local MaxMind GeoLite2 City database:

```bash
composer require geoip2/geoip2
```

Create a free MaxMind account, download GeoLite2 City with MaxMind's [`geoipupdate`](https://dev.maxmind.com/geoip/updating-databases/) tool (schedule it to keep the database current) and point the config at the file:

```php
// config/headless.php
'session_locations' => [
    'locator' => \Ssdev\Headless\Account\Location\MaxMindLocator::class,
    'maxmind_database' => storage_path('app/geoip/GeoLite2-City.mmdb'),
    'cache_minutes' => 1440,
],
```

Any class that implements `Ssdev\Headless\Account\Location\IpLocator` works as a locator too, for example one that asks a service you already use. Local and private addresses are never looked up, and every address the locator answers for is looked up once per `cache_minutes`. A locator that fails (for example because the database file is missing) is reported once per page load and shows the sessions as "Unknown location" instead of breaking the page. Locations are as precise as a city; a VPN shows up where its server is.

## Customization

From the lightest touch to the heaviest:

1. **Config** — publish `config/headless.php` and adjust routes, middleware and feature options.
2. **Swap a class** — services, actions and form requests are resolved through the container, so you can bind your own implementation without copying anything.
3. **Publish a file** — copy a single page, component or layout into your project:

   ```bash
   php artisan headless:publish pages/Dashboard.vue
   ```

   The copy lands in `resources/js/vendor/headless/` and replaces the package version everywhere it is used. A published file no longer receives package updates, security fixes included, so after an update check what your copies miss:

   ```bash
   php artisan headless:diff                                # every published file and its status
   php artisan headless:diff pages/Dashboard.vue            # your copy next to the package version
   php artisan headless:diff pages/Dashboard.vue --reviewed # your copy has what it needs
   ```

   Commit `resources/js/vendor/headless/published.json`, which records the package version each copy started from.

Translations and the root Blade view can be published with `vendor:publish --tag=headless-lang` and `--tag=headless-views`. The package ships English only; add your language by translating the published files.

## Updating

```bash
composer update ssdev/laravel-headless
php artisan headless:upgrade
php artisan migrate
npm run build
```

`headless:upgrade` publishes the migrations a new version added and names your published files the package has changed since. Everything you have not published is updated. Changes that need action on your side are listed in `UPGRADE.md` and `CHANGELOG.md`. The package follows semantic versioning: breaking changes to the API, config or swappable classes only happen in major versions.

## Security

See [SECURITY.md](SECURITY.md) for how to report a vulnerability and how the package handles each item of its security checklist.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT. See [LICENSE.md](LICENSE.md).
