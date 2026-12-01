<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Engine\Database;
use App\Engine\Migrator;
use App\Engine\Ulid;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Upgrade rehearsal for migration 043 (docs/DECISIONS.md, D1).
 *
 * Returns the disposable schema to the 042 state with the down SQL documented
 * in the migration, stores a key that has no business binding, then upgrades:
 * the migration applies, the old key reads nothing (404), and a second run of
 * 043 is harmless.
 */
#[Group('tenant-isolation')]
final class ApiKeyTenantMigrationTest extends TestCase
{
    private const DOWN = [
        'ALTER TABLE `api_keys` DROP FOREIGN KEY `api_keys_tenant_fk`',
        'ALTER TABLE `api_keys` DROP KEY `api_keys_tenant_idx`',
        'ALTER TABLE `api_keys` DROP COLUMN `tenant_id`',
    ];

    private string $keyId = '';

    protected function setUp(): void
    {
        TestFixtures::provision();
    }

    protected function tearDown(): void
    {
        // Leave the shared schema at the current version whatever happened.
        (new Migrator(dirname(__DIR__, 2) . '/app/Migrations'))->migrate();
        if ($this->keyId !== '') {
            Database::execute('DELETE FROM `api_keys` WHERE `id` = ?', [$this->keyId]);
        }
    }

    public function testUpgradeFrom042LeavesAnUnboundKeyWithoutAccessAndReplaysSafely(): void
    {
        $migrator = new Migrator(dirname(__DIR__, 2) . '/app/Migrations');
        self::assertSame(43, $migrator->getCurrentVersion());

        foreach (self::DOWN as $statement) {
            Database::execute($statement);
        }
        Database::upsertSetting('db_version', '42');
        self::assertNotContains('tenant_id', $this->columns(), 'The down SQL restores the 042 schema.');

        // A key as an installation at 042 holds it: no business binding exists yet.
        $raw = 'vb_' . bin2hex(random_bytes(32));
        $this->keyId = Ulid::generate();
        Database::execute(
            "INSERT INTO `api_keys` (`id`, `name`, `key_hash`, `key_prefix`, `scopes`, `role`, `is_active`)
             VALUES (?, 'pre-043 key', ?, ?, ?, 'viewer', 1)",
            [$this->keyId, hash('sha256', $raw), substr($raw, 0, 8), json_encode(['tenants:read', 'bookings:read', 'services:read', 'availability:read'])]
        );

        self::assertSame(1, $migrator->migrate(), 'Exactly migration 043 runs.');
        self::assertSame(43, $migrator->getCurrentVersion());
        self::assertContains('tenant_id', $this->columns());
        self::assertNull(Database::query('SELECT `tenant_id` FROM `api_keys` WHERE `id` = ?', [$this->keyId])[0]['tenant_id']);

        foreach (['bookings', 'services', 'availability'] as $endpoint) {
            $response = $this->v1("/api/agent/v1/{$endpoint}?tenant_id=" . TestFixtures::BUSINESS_TENANT_ID, $raw);
            self::assertSame(404, $response['code'], "The unbound pre-043 key must not read {$endpoint}.");
        }
        $tenants = $this->v1('/api/agent/v1/tenants', $raw);
        self::assertSame(200, $tenants['code']);
        self::assertSame([], json_decode($tenants['body'], true)['data']);

        // MySQL commits DDL before the checkpoint: a replay of 043 must not fail.
        Database::upsertSetting('db_version', '42');
        self::assertSame(1, $migrator->migrate());
        self::assertSame(43, $migrator->getCurrentVersion());
        self::assertSame(1, count(array_keys($this->columns(), 'tenant_id', true)));
        $constraints = Database::query(
            "SELECT COUNT(*) AS c FROM information_schema.table_constraints
             WHERE table_schema = DATABASE() AND table_name = 'api_keys' AND constraint_name = 'api_keys_tenant_fk'"
        );
        self::assertSame(1, (int) $constraints[0]['c']);
    }

    /** @return list<string> */
    private function columns(): array
    {
        return array_column(Database::query('SHOW COLUMNS FROM `api_keys`'), 'Field');
    }

    /** @return array{code: int, body: string} */
    private function v1(string $path, string $key): array
    {
        Database::execute('DELETE FROM `rate_limits`');
        $curl = curl_init(rtrim((string) $_ENV['APP_TEST_URL'], '/') . $path);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer ' . $key],
        ]);
        $body = (string) curl_exec($curl);
        return ['code' => (int) curl_getinfo($curl, CURLINFO_HTTP_CODE), 'body' => $body];
    }
}
