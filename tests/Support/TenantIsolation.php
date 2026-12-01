<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Database;
use App\Engine\Ulid;
use App\Middleware\AuthMiddleware;

/**
 * Shared harness for the tenant-isolation suite.
 *
 * Builds a complete business (one record of every tenant-owned kind, each
 * carrying a unique marker), enumerates the admin routes from app/routes.php
 * so a new route cannot be left out, and fingerprints a business's rows so a
 * test can prove a refused write changed nothing.
 */
final class TenantIsolation
{
    public const PASSWORD = 'IsolationPass2026!';

    /**
     * Route segment before `{id}` → fixture record key. A new `{id}` route under
     * an unknown segment fails the suite until it is mapped here.
     */
    public const RECORD_SEGMENTS = [
        'tenants' => 'tenant',
        'bookings' => 'booking',
        'users' => 'user',
        'services' => 'service',
        'staff' => 'staff',
        'resources' => 'resource',
        'events' => 'event',
        'capacity-slots' => 'capacity_slot',
        'blocked-dates' => 'blocked_date',
        'webhooks' => 'webhook',
        'webhook-deliveries' => 'webhook_delivery',
        'customers' => 'customer',
        'applications' => 'application',
    ];

    /**
     * Admin routes that act only on the signed-in person (their own landing
     * page, account or agent connections) and carry no business identifier.
     * They are not another business's surface, so the cross-tenant matrix
     * does not call them. Every other admin route must refuse a foreign member.
     */
    public const SELF_ROUTES = [
        'GET /admin' => 'redirects to the member\'s own business',
        'GET /admin/account' => 'own profile',
        'POST /admin/account' => 'own profile',
        'GET /admin/connections' => 'own agent connections',
        'POST /admin/connections' => 'own agent connections',
        'GET /admin/connections/{id}/activity' => 'principal-owned connection, resolved by ConnectionsController',
        'POST /admin/connections/{id}/revoke' => 'principal-owned connection, resolved by ConnectionsController',
        'POST /admin/connections/{id}/rotate' => 'principal-owned connection, resolved by ConnectionsController',
        'GET /admin/agent-reviews/{id}' => 'preview bound to its reviewer (PreviewStore::forReviewer)',
        'POST /admin/agent-reviews/{id}' => 'preview bound to its reviewer (PreviewStore::forReviewer)',
        'POST /admin/impersonate/exit' => 'ends the caller\'s own impersonation',
    ];

    /** Tables whose rows belong to one business, fingerprinted before and after writes. */
    private const OWNED_TABLES = [
        'services', 'staff', 'availability', 'resources', 'business_users', 'customers', 'bookings',
        'tenant_email_templates', 'blocked_dates', 'seasonal_pricing', 'capacity_slots', 'events',
        'webhook_subscriptions', 'webhook_deliveries',
    ];

    /** @return list<array{method: string, path: string}> every admin route behind AuthMiddleware */
    public static function adminRoutes(): array
    {
        $routes = [];
        foreach (ParityLedger::routes() as $route) {
            if ($route['method'] !== 'OPTIONS' && in_array(AuthMiddleware::class, $route['middleware'], true)) {
                $routes[] = ['method' => $route['method'], 'path' => $route['path']];
            }
        }
        return $routes;
    }

    public static function key(array $route): string
    {
        return $route['method'] . ' ' . $route['path'];
    }

    /**
     * Fill a route pattern from a business fixture.
     *
     * @param array<string, string> $routeBusiness record ids for `{tenant_id}`
     * @param array<string, string> $recordBusiness record ids for `{id}`
     */
    public static function fill(string $pattern, array $routeBusiness, array $recordBusiness): string
    {
        $path = str_replace('{tenant_id}', $routeBusiness['tenant'], $pattern);
        if (str_contains($path, '{id}')) {
            $segments = explode('/', $pattern);
            $index = array_search('{id}', $segments, true);
            $segment = $segments[$index - 1] ?? '';
            if (!isset(self::RECORD_SEGMENTS[$segment])) {
                throw new \LogicException("Route {$pattern}: map the '{$segment}' segment in TenantIsolation::RECORD_SEGMENTS.");
            }
            $path = str_replace('{id}', $recordBusiness[self::RECORD_SEGMENTS[$segment]], $path);
        }
        if (str_contains($path, '{')) {
            throw new \LogicException("Route {$pattern}: unmapped route parameter.");
        }
        return $path;
    }

    /**
     * Create a business with one record of every tenant-owned kind.
     *
     * @return array<string, string> record ids, plus `marker`, `email` and `slug`
     */
    public static function createBusiness(string $label, string $role = 'owner'): array
    {
        $marker = 'XT' . strtoupper(bin2hex(random_bytes(5)));
        $ids = ['marker' => $marker, 'slug' => 'iso-' . strtolower($marker), 'email' => strtolower($marker) . '@isolation.test'];
        foreach (['tenant', 'user', 'service', 'staff', 'resource', 'event', 'capacity_slot', 'blocked_date',
                     'webhook', 'webhook_delivery', 'customer', 'booking', 'application'] as $kind) {
            $ids[$kind] = Ulid::generate();
        }
        $day = (new \DateTimeImmutable('+10 days'))->format('Y-m-d');

        Database::execute(
            "INSERT INTO `tenants` (`id`, `name`, `slug`, `email`, `booking_pattern`, `timezone`, `currency`, `brand_color`, `status`)
             VALUES (?, ?, ?, ?, 'timeslot', 'UTC', 'EUR', '#2563EB', 'active')",
            [$ids['tenant'], "{$label} {$marker}", $ids['slug'], $ids['email']]
        );
        Database::execute(
            "INSERT INTO `business_users` (`id`, `tenant_id`, `name`, `email`, `password_hash`, `role`, `is_active`, `force_password_change`)
             VALUES (?, ?, ?, ?, ?, ?, 1, 0)",
            [$ids['user'], $ids['tenant'], "{$marker} Member", $ids['email'], self::hash(), $role]
        );
        Database::execute(
            "INSERT INTO `auth_emails` (`email`, `user_type`, `user_id`) VALUES (?, 'business_user', ?)",
            [$ids['email'], $ids['user']]
        );
        Database::execute(
            "INSERT INTO `services` (`id`, `tenant_id`, `name`, `duration_minutes`, `is_active`, `sort_order`) VALUES (?, ?, ?, 30, 1, 1)",
            [$ids['service'], $ids['tenant'], "{$marker} Service"]
        );
        Database::execute(
            "INSERT INTO `staff` (`id`, `tenant_id`, `name`, `email`) VALUES (?, ?, ?, ?)",
            [$ids['staff'], $ids['tenant'], "{$marker} Staff", 'staff-' . $ids['email']]
        );
        Database::execute(
            "INSERT INTO `resources` (`id`, `tenant_id`, `name`) VALUES (?, ?, ?)",
            [$ids['resource'], $ids['tenant'], "{$marker} Resource"]
        );
        Database::execute(
            "INSERT INTO `events` (`id`, `tenant_id`, `name`, `start_datetime`, `end_datetime`) VALUES (?, ?, ?, ?, ?)",
            [$ids['event'], $ids['tenant'], "{$marker} Event", "{$day} 10:00:00", "{$day} 12:00:00"]
        );
        Database::execute(
            "INSERT INTO `capacity_slots` (`id`, `tenant_id`, `day_of_week`, `start_time`, `end_time`) VALUES (?, ?, 1, '09:00:00', '10:00:00')",
            [$ids['capacity_slot'], $ids['tenant']]
        );
        Database::execute(
            "INSERT INTO `blocked_dates` (`id`, `tenant_id`, `start_date`, `end_date`) VALUES (?, ?, ?, ?)",
            [$ids['blocked_date'], $ids['tenant'], $day, $day]
        );
        Database::execute(
            "INSERT INTO `webhook_subscriptions` (`id`, `tenant_id`, `name`, `endpoint`, `event_types`, `secret_cipher`, `created_at`, `updated_at`)
             VALUES (?, ?, ?, 'https://hooks.isolation.test/in', '[\"booking.created\"]', 'not-a-real-cipher', NOW(), NOW())",
            [$ids['webhook'], $ids['tenant'], "{$marker} Hook"]
        );
        Database::execute(
            "INSERT INTO `webhook_deliveries` (`id`, `tenant_id`, `subscription_id`, `event_id`, `event_type`, `created_at`)
             VALUES (?, ?, ?, ?, 'booking.created', NOW())",
            [$ids['webhook_delivery'], $ids['tenant'], $ids['webhook'], Ulid::generate()]
        );
        Database::execute(
            "INSERT INTO `customers` (`id`, `tenant_id`, `name`, `email`) VALUES (?, ?, ?, ?)",
            [$ids['customer'], $ids['tenant'], "{$marker} Customer", 'customer-' . $ids['email']]
        );
        Database::execute(
            "INSERT INTO `bookings` (`id`, `tenant_id`, `booking_pattern`, `customer_id`, `service_id`, `start_datetime`, `end_datetime`, `status`, `source`, `internal_notes`)
             VALUES (?, ?, 'timeslot', ?, ?, ?, ?, 'confirmed', 'web', ?)",
            [$ids['booking'], $ids['tenant'], $ids['customer'], $ids['service'], "{$day} 14:00:00", "{$day} 14:30:00", "{$marker} Note"]
        );

        return $ids;
    }

    public static function deleteBusiness(array $ids): void
    {
        foreach (['webhook_deliveries', 'webhook_subscriptions'] as $table) {
            Database::execute("DELETE FROM `{$table}` WHERE `tenant_id` = ?", [$ids['tenant']]);
        }
        Database::execute("DELETE FROM `auth_emails` WHERE `user_id` = ? OR `email` = ?", [$ids['user'], $ids['email']]);
        Database::execute("DELETE FROM `bookings` WHERE `tenant_id` = ?", [$ids['tenant']]);
        Database::execute("DELETE FROM `customers` WHERE `tenant_id` = ?", [$ids['tenant']]);
        Database::execute("DELETE FROM `business_users` WHERE `id` = ? OR `tenant_id` = ?", [$ids['user'], $ids['tenant']]);
        Database::execute("DELETE FROM `tenants` WHERE `id` = ?", [$ids['tenant']]);
    }

    /** Order-independent fingerprint of the business row and every row it owns. */
    public static function fingerprint(string $tenantId): string
    {
        $state = ['tenants' => Database::query('SELECT * FROM `tenants` WHERE `id` = ?', [$tenantId])];
        foreach (self::OWNED_TABLES as $table) {
            $rows = Database::query("SELECT * FROM `{$table}` WHERE `tenant_id` = ?", [$tenantId]);
            usort($rows, static fn (array $a, array $b): int => strcmp(json_encode($a), json_encode($b)));
            $state[$table] = $rows;
        }
        return hash('sha256', json_encode($state, JSON_THROW_ON_ERROR));
    }

    /** Field values a write form might accept, so an unguarded handler would really act. */
    public static function writePayload(string $csrf): array
    {
        return [
            '_csrf_token' => $csrf,
            'name' => 'Cross tenant write',
            'email' => 'cross-tenant@isolation.test',
            'role' => 'owner',
            'status' => 'cancelled',
            'duration_minutes' => '45',
            'start_date' => (new \DateTimeImmutable('+20 days'))->format('Y-m-d'),
            'end_date' => (new \DateTimeImmutable('+20 days'))->format('Y-m-d'),
            'date' => (new \DateTimeImmutable('+20 days'))->format('Y-m-d'),
            'time' => '10:00',
            'direction' => 'up',
        ];
    }

    private static function hash(): string
    {
        static $hash = null;
        return $hash ??= password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 10]);
    }
}
