<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Engine\Database;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Support\AdminSession;
use Tests\Support\TenantIsolation;

/**
 * A business member whose access is withdrawn keeps a valid session cookie.
 * That session must stop reading the business on the very next request:
 * services, staff and every other page under /admin/tenants/{tenant_id}.
 */
#[Group('tenant-isolation')]
final class RevokedMemberSessionTest extends TestCase
{
    /** @var list<array<string, string>> */
    private array $businesses = [];

    protected function setUp(): void
    {
        TestFixtures::provision();
    }

    protected function tearDown(): void
    {
        foreach ($this->businesses as $business) {
            TenantIsolation::deleteBusiness($business);
        }
    }

    public function testDeactivatedMemberCannotReadWithExistingSession(): void
    {
        [$business, $session] = $this->signedInMember();
        Database::execute('UPDATE `business_users` SET `is_active` = 0 WHERE `id` = ?', [$business['user']]);

        $this->assertNothingReadable($business, $session);
    }

    public function testRemovedMemberCannotReadWithExistingSession(): void
    {
        [$business, $session] = $this->signedInMember();
        Database::execute('DELETE FROM `auth_emails` WHERE `user_id` = ?', [$business['user']]);
        Database::execute('DELETE FROM `business_users` WHERE `id` = ?', [$business['user']]);

        $this->assertNothingReadable($business, $session);
    }

    public function testMemberMovedToAnotherBusinessCannotReadTheFormerOne(): void
    {
        [$business, $session] = $this->signedInMember();
        $other = TenantIsolation::createBusiness('Echo');
        $this->businesses[] = $other;
        Database::execute('UPDATE `business_users` SET `tenant_id` = ? WHERE `id` = ?', [$other['tenant'], $business['user']]);

        $this->assertNothingReadable($business, $session);
    }

    /**
     * Owner-only pages that decide on the session's role (Auth::canManageTenant)
     * must follow a demotion on the next request, like the team page already does.
     */
    public function testDemotedOwnerLosesOwnerOnlyPages(): void
    {
        [$business, $session] = $this->signedInMember();
        $pages = ['/users', '/settings', '/services', '/staff'];
        foreach ($pages as $page) {
            self::assertSame(200, $session->get('/admin/tenants/' . $business['tenant'] . $page)['code'], "Positive control: an owner opens {$page}.");
        }
        Database::execute("UPDATE `business_users` SET `role` = 'manager' WHERE `id` = ?", [$business['user']]);

        $failures = [];
        foreach ($pages as $page) {
            $response = $session->get('/admin/tenants/' . $business['tenant'] . $page);
            if ($response['code'] === 200) {
                $failures[] = "{$page}: HTTP 200";
            }
        }
        self::assertSame([], $failures, "Owner-only pages a demoted owner still opened:\n" . implode("\n", $failures));
        self::assertSame(200, $session->get('/admin/tenants/' . $business['tenant'] . '/bookings')['code'], 'The demoted owner is still a manager.');
    }

    /** @return array{0: array<string, string>, 1: AdminSession} */
    private function signedInMember(): array
    {
        $business = TenantIsolation::createBusiness('Delta');
        $this->businesses[] = $business;
        $session = new AdminSession(rtrim((string) $_ENV['APP_TEST_URL'], '/'));
        $session->login($business['email'], TenantIsolation::PASSWORD);
        $services = $session->get('/admin/tenants/' . $business['tenant'] . '/services');
        self::assertSame(200, $services['code'], 'Positive control: the active member reads services.');
        self::assertStringContainsString($business['marker'] . ' Service', $services['body']);
        $staff = $session->get('/admin/tenants/' . $business['tenant'] . '/staff');
        self::assertStringContainsString($business['marker'] . ' Staff', $staff['body'], 'Positive control: the active member reads staff.');
        return [$business, $session];
    }

    private function assertNothingReadable(array $business, AdminSession $session): void
    {
        $failures = [];
        $checked = 0;
        foreach (TenantIsolation::adminRoutes() as $route) {
            if ($route['method'] !== 'GET' || !str_contains($route['path'], '{tenant_id}')) {
                continue;
            }
            $key = TenantIsolation::key($route);
            $response = $session->get(TenantIsolation::fill($route['path'], $business, $business));
            $checked++;
            if ($response['code'] === 200) {
                $failures[] = "{$key}: HTTP 200";
            }
            if (str_contains($response['body'], $business['marker'])) {
                $failures[] = "{$key}: response contains business data";
            }
        }
        self::assertGreaterThan(30, $checked);
        self::assertSame([], $failures, "Pages still readable after access was withdrawn:\n" . implode("\n", $failures));
    }
}
