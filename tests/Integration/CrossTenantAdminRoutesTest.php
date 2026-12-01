<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Support\AdminSession;
use Tests\Support\TenantIsolation;

/**
 * A member of business A must be refused on every read and write admin route
 * of business B.
 *
 * The route list comes from app/routes.php, so a new admin route is either
 * exercised here automatically or fails testEveryAdminRouteIsClassified until
 * it is mapped. Writes send a valid CSRF token, so a 403 is the authorization
 * decision and not a token refusal.
 */
#[Group('tenant-isolation')]
final class CrossTenantAdminRoutesTest extends TestCase
{
    private static array $alpha = [];
    private static array $bravo = [];
    private static ?AdminSession $session = null;

    public static function setUpBeforeClass(): void
    {
        TestFixtures::provision();
        self::$alpha = TenantIsolation::createBusiness('Alpha');
        self::$bravo = TenantIsolation::createBusiness('Bravo');
        self::$session = new AdminSession(rtrim((string) $_ENV['APP_TEST_URL'], '/'));
        self::$session->login(self::$alpha['email'], TenantIsolation::PASSWORD);
    }

    public static function tearDownAfterClass(): void
    {
        self::$session = null;
        foreach ([self::$alpha, self::$bravo] as $business) {
            if ($business !== []) {
                TenantIsolation::deleteBusiness($business);
            }
        }
    }

    public function testEveryAdminRouteIsClassified(): void
    {
        $routes = TenantIsolation::adminRoutes();
        self::assertGreaterThan(80, count($routes), 'The admin route list looks truncated.');
        $keys = array_map(TenantIsolation::key(...), $routes);
        foreach (array_keys(TenantIsolation::SELF_ROUTES) as $self) {
            self::assertContains($self, $keys, "Stale SELF_ROUTES entry: {$self}");
        }
        foreach ($routes as $route) {
            if (!isset(TenantIsolation::SELF_ROUTES[TenantIsolation::key($route)])) {
                // Throws for a parameter the harness cannot fill from business B.
                TenantIsolation::fill($route['path'], self::$bravo, self::$bravo);
            }
        }
    }

    public function testMemberReachesOwnBusiness(): void
    {
        $dashboard = self::$session->get('/admin/tenants/' . self::$alpha['tenant']);
        self::assertSame(200, $dashboard['code'], 'Positive control: A member must open its own dashboard.');
        $services = self::$session->get('/admin/tenants/' . self::$alpha['tenant'] . '/services');
        self::assertSame(200, $services['code']);
        self::assertStringContainsString(self::$alpha['marker'], $services['body'], 'Positive control: own service is listed.');
    }

    public function testForeignMemberIsRefusedOnEveryRouteOfAnotherBusiness(): void
    {
        $csrf = self::$session->csrfFrom('/admin/tenants/' . self::$alpha['tenant']);
        $before = TenantIsolation::fingerprint(self::$bravo['tenant']);
        $failures = [];
        $checked = 0;

        foreach (TenantIsolation::adminRoutes() as $route) {
            $key = TenantIsolation::key($route);
            if (isset(TenantIsolation::SELF_ROUTES[$key])) {
                continue;
            }
            $path = TenantIsolation::fill($route['path'], self::$bravo, self::$bravo);
            $response = $route['method'] === 'GET'
                ? self::$session->get($path)
                : self::$session->post($path, TenantIsolation::writePayload($csrf));
            $checked++;
            if (str_contains($response['body'], 'Invalid security token.')) {
                $failures[] = "{$key}: CSRF refusal, the authorization decision was not reached";
            } elseif (!in_array($response['code'], [403, 404], true)) {
                $failures[] = "{$key}: HTTP {$response['code']}" . ($response['location'] !== '' ? " → {$response['location']}" : '');
            }
            if (str_contains($response['body'], self::$bravo['marker'])) {
                $failures[] = "{$key}: response contains business B data";
            }
        }

        self::assertGreaterThan(80, $checked);
        self::assertSame($before, TenantIsolation::fingerprint(self::$bravo['tenant']), 'A refused route changed business B data.');
        self::assertSame([], $failures, "Routes that did not refuse a member of another business:\n" . implode("\n", $failures));
    }

    /**
     * The own-business URL with a record id of another business (IDOR shape).
     * The route belongs to the caller, so the contract here is "no foreign data
     * read or written", not a particular status code.
     */
    public function testOwnBusinessRouteDoesNotServeAnotherBusinessRecord(): void
    {
        $csrf = self::$session->csrfFrom('/admin/tenants/' . self::$alpha['tenant']);
        $before = TenantIsolation::fingerprint(self::$bravo['tenant']);
        $failures = [];

        foreach (TenantIsolation::adminRoutes() as $route) {
            if (!str_contains($route['path'], '{tenant_id}') || !str_contains($route['path'], '{id}')) {
                continue;
            }
            $path = TenantIsolation::fill($route['path'], self::$alpha, self::$bravo);
            $response = $route['method'] === 'GET'
                ? self::$session->get($path)
                : self::$session->post($path, TenantIsolation::writePayload($csrf));
            if (str_contains($response['body'], self::$bravo['marker'])) {
                $failures[] = TenantIsolation::key($route) . ": HTTP {$response['code']} contains business B data";
            }
        }

        self::assertSame($before, TenantIsolation::fingerprint(self::$bravo['tenant']), 'An own-business route changed business B data.');
        self::assertSame([], $failures, implode("\n", $failures));
    }
}
