<?php

use Ssdev\Headless\Features\Shop\Payments\BankTransfer;
use Ssdev\Headless\Features\Shop\Payments\CashOnDelivery;

return [

    'features' => [],

    'setup' => [
        // The page at /ssdev-headless where you pick features. It only ever answers this computer, in the local environment.
        'enabled' => true,
    ],

    'routes' => [
        'prefix' => '',
        'middleware' => ['web'],
    ],

    'api' => [
        'enabled' => true,
        'prefix' => 'api/v1',
        // Minutes until a new token expires; null keeps tokens until they are revoked.
        'token_expiration' => null,
    ],

    'two_factor' => [
        // Users who must turn on two-factor authentication before they can use the app: everyone, or anyone with one of these permissions.
        'required' => false,
        'required_for_permissions' => [],
        // Minutes an API sign-in challenge stays valid.
        'challenge_expiration' => 5,
    ],

    'users' => [
        // Minutes an invitation link stays valid.
        'invitation_expire_minutes' => 10080,
    ],

    'teams' => [
        // Give every new account a team of its own when it registers.
        'personal_team' => false,
        // Minutes a team invitation link stays valid.
        'invitation_expire_minutes' => 10080,
    ],

    'tenancy' => [
        // Tenants live on subdomains of this domain, e.g. acme.example.com for example.com. Taken from APP_URL.
        'base_domain' => parse_url((string) env('APP_URL'), PHP_URL_HOST) ?: 'localhost',
        // The platform's own domain, where central accounts sign in; often the base domain itself.
        'central_domain' => parse_url((string) env('APP_URL'), PHP_URL_HOST) ?: 'localhost',
        // Gives every new tenant a database of its own on the central connection's server; existing tenants stay where they are.
        // The database user must be allowed to create databases. Run headless:tenants:migrate after every migrate.
        'separate_databases' => false,
        // Tenant databases are named by this prefix and the tenant's id; null uses the central database's name and "_tenant_".
        'database_prefix' => null,
        // Absolute directories migrated into tenant databases; empty runs the same migrations as the central database.
        'migration_paths' => [],
        // Lets people sign up inside a tenant; otherwise they join through invitations.
        'registration' => false,
        // Directory on every disk under which each tenant's files are kept apart.
        'storage_directory' => 'tenants',
        // Disks whose tenant directory is deleted with the tenant, besides the avatars disk and the default disk.
        'disks' => [],
        // Paths answered on any host, on the central level: health checks often call the server by its IP address.
        'any_host_paths' => ['up'],
        // Minutes an owner's invitation link stays valid.
        'owner_invitation_expire_minutes' => 10080,
        // Subdomains no tenant may take.
        'reserved_subdomains' => ['www', 'admin', 'api', 'app', 'mail', 'ftp', 'smtp', 'imap', 'static', 'assets', 'cdn', 'status', 'help', 'support', 'docs', 'blog'],
    ],

    'crm' => [
        // People who book an appointment or place an order become contacts, unless one with their email or phone exists.
        'contacts_from_customers' => true,
        // ISO 4217 code of every deal's amount. Changing it later does not convert amounts.
        'currency' => 'EUR',
    ],

    'booking' => [
        // Working hours and the times people see are in this timezone; null uses app.timezone.
        'timezone' => null,
        // Pages and API routes where customers book without an account; false leaves booking to staff.
        'public' => true,
        'path' => 'book',
        // ISO 4217 code of the services' prices.
        'currency' => 'EUR',
        // Minutes between two start times a customer is offered.
        'slot_minutes' => 30,
        // How long before the start customers may still book, and still cancel.
        'min_notice_minutes' => 120,
        'cancel_notice_minutes' => 1440,
        'max_days_ahead' => 60,
    ],

    'shop' => [
        // Pages and API routes where customers order without an account; false leaves only the staff pages.
        'public' => true,
        'path' => 'shop',
        // ISO 4217 code; every price and order is in this one currency.
        'currency' => 'EUR',
        // Prices include tax. A rate in percent, such as 17, shows how much of an order's total it is; null shows nothing.
        'tax_rate' => null,
        // Classes implementing Ssdev\Headless\Features\Shop\Payments\PaymentMethod.
        'payment_methods' => [CashOnDelivery::class, BankTransfer::class],
        // Account holder, IBAN and so on; paying by bank transfer is offered once this is filled in.
        'bank_details' => null,
        // Emails every new order to the accounts with shop.orders.
        'notify_staff' => true,
        'images' => [
            'disk' => 'public',
            'directory' => 'shop',
            'max_kilobytes' => 4096,
            'max_dimension' => 6000,
            'mimes' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        ],
    ],

    'cms' => [
        // Pages and API routes for visitors; false leaves only the staff pages and their API.
        'public' => true,
        'pages_path' => 'pages',
        'blog_path' => 'blog',
        'media' => [
            'disk' => 'public',
            'directory' => 'media',
            'max_kilobytes' => 4096,
            'max_dimension' => 6000,
            'mimes' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        ],
    ],

    'registration' => [
        'enabled' => true,
        // Extra sign-up fields saved to the users column of the same name, e.g.
        // 'phone' => ['label' => 'Phone', 'type' => 'tel', 'rules' => ['required', 'string', 'max:30']].
        // A unique rule here would tell visitors which values already have an account.
        'fields' => [],
    ],

    // Rows per page of the users, roles and tenants lists, and the most a request may ask for with per_page.
    'pagination' => [
        'per_page' => 15,
        'max_per_page' => 50,
    ],

    'email_verification' => true,

    'honeypot' => [
        'field' => 'my_name',
    ],

    // Attempts per minute.
    'rate_limits' => [
        'login' => 5,
        'login_per_ip' => 30,
        'registration' => 5,
        'password_reset' => 5,
        'verification' => 6,
        'reauthentication' => 5,
        'email_change' => 6,
        'api' => 60,
        'two_factor' => 5,
        'invitations' => 10,
        'team_invitations' => 10,
        'owner_invitations' => 10,
        // Bookings a visitor without an account may make, per IP address.
        'bookings' => 5,
        // Orders a visitor without an account may place, per IP address.
        'orders' => 5,
    ],

    'session_locations' => [
        // A class implementing Ssdev\Headless\Account\Location\IpLocator, e.g. MaxMindLocator::class; null keeps the session map off.
        'locator' => null,
        'maxmind_database' => storage_path('app/geoip/GeoLite2-City.mmdb'),
        'cache_minutes' => 1440,
    ],

    'avatars' => [
        'disk' => 'public',
        'directory' => 'avatars',
        'max_kilobytes' => 2048,
        'max_dimension' => 4096,
        'mimes' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
    ],

    // Backed enums implementing Ssdev\Headless\Permissions\HeadlessPermission.
    'permissions' => [],

];
