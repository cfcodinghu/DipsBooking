<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Controllers\AgentApi\ResourceController;
use App\Engine\AgentAuth;
use App\Engine\Database;
use App\Engine\Request;
use App\Engine\Response;
use App\Engine\Ulid;
use App\Middleware\AgentAuthMiddleware;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Support\ParityLedger;
use Tests\Support\TenantIsolation;

/**
 * Legacy Agent API v1 (docs/DECISIONS.md, D1):
 * - off unless AGENT_API_V1_ENABLED=true: the router then registers no v1
 *   route, so the default install answers 404;
 * - when on, a key reads only the business it is bound to. A foreign or
 *   missing binding answers 404 and returns no data.
 *
 * The disposable test server runs with v1 switched on (scripts/test-isolated.php).
 */
#[Group('tenant-isolation')]
final class AgentApiV1TenantIsolationTest extends TestCase
{
    private static array $alpha = [];
    private static array $bravo = [];
    private static string $alphaKey = '';
    private static string $unboundKey = '';
    private array $savedServer = [];
    private array $savedGet = [];
    private ?string $savedFlag = null;

    public static function setUpBeforeClass(): void
    {
        TestFixtures::provision();
        self::$alpha = TenantIsolation::createBusiness('Alpha');
        self::$bravo = TenantIsolation::createBusiness('Bravo');
        Database::execute(
            "INSERT INTO `availability` (`id`, `tenant_id`, `staff_id`, `day_of_week`, `start_time`, `end_time`, `is_available`)
             VALUES (?, ?, NULL, 1, '09:00:00', '17:00:00', 1)",
            [Ulid::generate(), self::$bravo['tenant']]
        );
        self::$alphaKey = self::insertKey(self::$alpha['tenant']);
        self::$unboundKey = self::insertKey(null);
    }

    public static function tearDownAfterClass(): void
    {
        Database::execute("DELETE FROM `api_keys` WHERE `name` = 'tenant-isolation-test'");
        foreach ([self::$alpha, self::$bravo] as $business) {
            if ($business !== []) {
                TenantIsolation::deleteBusiness($business);
            }
        }
    }

    protected function setUp(): void
    {
        $this->savedServer = $_SERVER;
        $this->savedGet = $_GET;
        $this->savedFlag = $_ENV['AGENT_API_V1_ENABLED'] ?? null;
        Database::execute('DELETE FROM `rate_limits`');
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->savedServer;
        $_GET = $this->savedGet;
        if ($this->savedFlag === null) {
            unset($_ENV['AGENT_API_V1_ENABLED']);
        } else {
            $_ENV['AGENT_API_V1_ENABLED'] = $this->savedFlag;
        }
    }

    public static function endpoints(): array
    {
        return [
            'bookings' => ['bookings', '/api/agent/v1/bookings'],
            'services' => ['services', '/api/agent/v1/services'],
            'availability' => ['availability', '/api/agent/v1/availability'],
        ];
    }

    // ── Default install: v1 is off ──

    public function testSwitchIsOffUnlessExactlyTrue(): void
    {
        $server = $_SERVER['AGENT_API_V1_ENABLED'] ?? null;
        try {
            unset($_ENV['AGENT_API_V1_ENABLED'], $_SERVER['AGENT_API_V1_ENABLED']);
            self::assertFalse(AgentAuth::v1Enabled(), 'A missing switch must mean off.');
            foreach (['false', '0', '1', 'yes', 'TRUE', ''] as $value) {
                $_ENV['AGENT_API_V1_ENABLED'] = $value;
                self::assertFalse(AgentAuth::v1Enabled(), "'{$value}' must not switch v1 on.");
            }
            $_ENV['AGENT_API_V1_ENABLED'] = 'true';
            self::assertTrue(AgentAuth::v1Enabled());
        } finally {
            if ($server !== null) {
                $_SERVER['AGENT_API_V1_ENABLED'] = $server;
            }
        }
    }

    /** Switched off, the router has no v1 route at all, so every v1 address answers 404. */
    public function testRoutesExistOnlyWhenEnabled(): void
    {
        self::assertSame([], $this->v1Routes('false'));
        self::assertSame(
            ['/api/agent/v1/schema', '/api/agent/v1/tenants', '/api/agent/v1/bookings', '/api/agent/v1/services', '/api/agent/v1/availability'],
            array_column($this->v1Routes('true'), 'path')
        );
    }

    // ── Enabled: a key reads only its own business ──

    /** End to end through the test server, which runs with v1 switched on. */
    #[DataProvider('endpoints')]
    public function testEnabledServerRefusesAnotherBusinessOverHttp(string $action, string $path): void
    {
        $response = $this->http($path . '?tenant_id=' . self::$bravo['tenant'], self::$alphaKey);
        self::assertSame(404, $response['code']);
        self::assertStringNotContainsString(self::$bravo['marker'], $response['body']);
        self::assertStringNotContainsString(self::$bravo['service'], $response['body']);
        self::assertStringNotContainsString(self::$bravo['booking'], $response['body']);
    }

    #[DataProvider('endpoints')]
    public function testEnabledKeyIsRefusedForAnotherBusiness(string $action, string $path): void
    {
        $response = $this->invoke($action, $path, self::$alphaKey, self::$bravo['tenant']);
        self::assertContains($response->getStatusCode(), [403, 404]);
        self::assertStringNotContainsString(self::$bravo['marker'], $response->getBody());
        self::assertStringNotContainsString(self::$bravo['service'], $response->getBody());
        self::assertStringNotContainsString(self::$bravo['booking'], $response->getBody());
    }

    #[DataProvider('endpoints')]
    public function testEnabledKeyWithoutBindingReadsNothing(string $action, string $path): void
    {
        $response = $this->invoke($action, $path, self::$unboundKey, self::$bravo['tenant']);
        self::assertContains($response->getStatusCode(), [403, 404]);
        self::assertStringNotContainsString(self::$bravo['marker'], $response->getBody());
    }

    public function testEnabledKeyReadsItsOwnBusiness(): void
    {
        $response = $this->invoke('services', '/api/agent/v1/services', self::$alphaKey, self::$alpha['tenant']);
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString(self::$alpha['marker'], $response->getBody());
    }

    public function testEnabledTenantListShowsOnlyTheBoundBusiness(): void
    {
        $response = $this->invoke('tenants', '/api/agent/v1/tenants', self::$alphaKey, null);
        self::assertSame(200, $response->getStatusCode());
        $ids = array_column(json_decode($response->getBody(), true)['data'], 'id');
        self::assertSame([self::$alpha['tenant']], $ids);

        $unbound = $this->invoke('tenants', '/api/agent/v1/tenants', self::$unboundKey, null);
        self::assertSame([], json_decode($unbound->getBody(), true)['data'] ?? null);
    }

    // ── Helpers ──

    /** Through AgentAuthMiddleware into the controller, as the router would call them. */
    private function invoke(string $action, string $path, string $key, ?string $tenantId): Response
    {
        $_ENV['AGENT_API_V1_ENABLED'] = 'true';
        $_GET = $tenantId === null ? [] : ['tenant_id' => $tenantId];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = $path;
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $key;
        return (new AgentAuthMiddleware())->handle(
            new Request(),
            static fn (Request $request): Response => (new ResourceController())->$action($request)
        );
    }

    /** @return array{code: int, body: string} */
    private function http(string $path, ?string $key): array
    {
        $curl = curl_init(rtrim((string) $_ENV['APP_TEST_URL'], '/') . $path);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => $key === null ? ['Accept: application/json'] : ['Accept: application/json', 'Authorization: Bearer ' . $key],
        ]);
        $body = (string) curl_exec($curl);
        return ['code' => (int) curl_getinfo($curl, CURLINFO_HTTP_CODE), 'body' => $body];
    }

    private function v1Routes(string $switch): array
    {
        return array_values(array_filter(
            ParityLedger::registeredRoutes(['AGENT_API_V1_ENABLED' => $switch]),
            static fn (array $route): bool => str_starts_with($route['path'], '/api/agent/v1/')
        ));
    }

    /** A read-only v1 key, bound to a business when the schema supports the binding. */
    private static function insertKey(?string $tenantId): string
    {
        $raw = 'vb_' . bin2hex(random_bytes(32));
        $columns = array_column(Database::query('SHOW COLUMNS FROM `api_keys`'), 'Field');
        $bound = in_array('tenant_id', $columns, true);
        Database::execute(
            'INSERT INTO `api_keys` (`id`, `name`, `key_hash`, `key_prefix`, `scopes`, `role`, `is_active`'
                . ($bound ? ', `tenant_id`' : '') . ') VALUES (?, ?, ?, ?, ?, ?, 1' . ($bound ? ', ?' : '') . ')',
            array_merge(
                [Ulid::generate(), 'tenant-isolation-test', hash('sha256', $raw), substr($raw, 0, 8),
                    json_encode(['tenants:read', 'bookings:read', 'services:read', 'availability:read']), 'viewer'],
                $bound ? [$tenantId] : []
            )
        );
        return $raw;
    }
}
