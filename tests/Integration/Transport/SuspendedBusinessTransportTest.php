<?php

declare(strict_types=1);

namespace Tests\Integration\Transport;

use App\Agent\ActorContext;
use App\Agent\PrincipalResolver;
use App\Engine\Database;
use App\Engine\Ulid;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\TenantIsolation;
use Tests\Support\Transport\TransportTestCase;

/**
 * A member's Agent API v2 and MCP tokens stop reaching their business while the
 * operator has it suspended (archived), and work again once it is reactivated.
 * The token itself is never revoked; the business drops out of the member's
 * reach on every request (PrincipalResolver, D2).
 */
#[Group('tenant-isolation')]
final class SuspendedBusinessTransportTest extends TransportTestCase
{
    private const READ = 'business_get';
    private const WRITE = 'team_invite';

    /** @var array<string, string> */
    private array $business;
    private ActorContext $member;
    private ActorContext $operator;
    /** @var list<string> */
    private array $emails = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->business = TenantIsolation::createBusiness('Suspend');
        $this->member = (new PrincipalResolver())->resolve('business_user', $this->business['user'], [$this->business['tenant']], $this->allScopes(), authMode: 'session');
        $this->operator = $this->operatorSession([$this->business['tenant']]);
    }

    protected function tearDown(): void
    {
        foreach ($this->emails as $email) {
            Database::execute('DELETE FROM auth_emails WHERE email = ?', [$email]);
        }
        TenantIsolation::deleteBusiness($this->business);
        parent::tearDown();
    }

    public function testMemberTokensLoseTheSuspendedBusinessAndRegainItOnActivation(): void
    {
        $client = $this->connect($this->member, [self::READ, self::WRITE]);
        $id = $this->business['tenant'];

        // Positive control: the active business answers the member's read and write over both transports.
        $approved = [];
        foreach (self::TRANSPORTS as $transport) {
            self::assertSame($id, $this->call($transport, $client, self::READ, ['business_id' => $id])['data']['id']);
            self::assertSame('manager', $this->call($transport, $client, self::WRITE, $this->invite())['data']['role']);
            // A write already reviewed and approved while the business was active, committed only after suspension.
            $preview = $transport === 'http'
                ? $this->http($client, $this->registry->get(self::WRITE), $this->invite(), true)
                : $this->mcp($client, self::WRITE . '_preview', $this->invite());
            $this->approve($client, $preview);
            $approved[$transport] = $preview['preview_handle'];
        }

        $this->setStatus('archived');

        foreach (self::TRANSPORTS as $transport) {
            $this->assertNotFound($transport, $this->attempt($transport, $client, self::READ, ['business_id' => $id]), 'read');
            $this->assertNotFound($transport, $this->attempt($transport, $client, self::WRITE, $this->invite(), preview: true), 'write preview');
            $this->assertNotFound($transport, $this->attempt($transport, $client, self::WRITE, ['business_id' => $id], handle: $approved[$transport]), 'approved write');
        }
        self::assertSame(count(self::TRANSPORTS), $this->invitedCount(), 'Only the positive-control invitations exist; nothing was written while suspended.');

        $this->setStatus('active');

        foreach (self::TRANSPORTS as $transport) {
            self::assertSame($id, $this->call($transport, $client, self::READ, ['business_id' => $id])['data']['id'], "read after activation over {$transport}");
            self::assertSame('manager', $this->call($transport, $client, self::WRITE, $this->invite())['data']['role'], "write after activation over {$transport}");
        }
        self::assertSame(2 * count(self::TRANSPORTS), $this->invitedCount());
    }

    private function invitedCount(): int
    {
        return (int) Database::query(
            "SELECT COUNT(*) AS n FROM business_users WHERE tenant_id = ? AND email LIKE 'suspend-%'",
            [$this->business['tenant']]
        )[0]['n'];
    }

    /** The operator's own operation, reviewed and approved like any operator command. */
    private function setStatus(string $status): void
    {
        $current = $this->read($this->operator, self::READ, ['business_id' => $this->business['tenant']]);
        $result = $this->seedCommand($this->operator, 'business_set_status', [
            'business_id' => $this->business['tenant'],
            'expected_version' => $current['version'],
            'status' => $status,
        ]);
        self::assertSame($status, $result['data']['status']);
        self::assertSame($status, Database::query('SELECT status FROM tenants WHERE id = ?', [$this->business['tenant']])[0]['status']);
    }

    /** @return array<string, string> */
    private function invite(): array
    {
        $email = $this->emails[] = 'suspend-' . strtolower(Ulid::generate()) . '@isolation.test';
        return ['business_id' => $this->business['tenant'], 'name' => 'Invited manager', 'email' => $email, 'role' => 'manager'];
    }

    /**
     * One raw call that is expected to fail.
     *
     * @return array{status: int, code: ?string}
     */
    private function attempt(string $transport, array $client, string $operation, array $input, bool $preview = false, ?string $handle = null): array
    {
        $definition = $this->registry->get($operation);
        self::assertNotNull($definition, $operation);
        $key = $definition->readOnly ? null : 'transport-' . Ulid::generate();
        if ($transport === 'http') {
            $response = $preview
                ? $this->httpRaw($client, $definition, $input, true)
                : $this->httpRaw($client, $definition, $input, false, $handle === null ? null : ['preview_handle' => $handle], $key);
            return ['status' => $response['status'], 'code' => $response['json']['code'] ?? null];
        }
        $arguments = $handle === null ? $input : ['preview_handle' => $handle];
        if (!$preview && $key !== null) {
            $arguments['idempotency_key'] = $key;
        }
        $response = $this->mcpRaw($client, $preview ? $operation . '_preview' : $operation, $arguments);
        self::assertTrue($response['json']['result']['isError'] ?? false, $operation . ' over MCP: ' . $response['body']);
        $problem = $response['json']['result']['_meta']['com.voxelbooking/problem'] ?? [];
        return ['status' => (int) ($problem['status'] ?? 0), 'code' => $problem['code'] ?? null];
    }

    /** @param array{status: int, code: ?string} $result */
    private function assertNotFound(string $transport, array $result, string $what): void
    {
        self::assertSame(['status' => 404, 'code' => 'not_found'], $result, "{$what} over {$transport} while the business is suspended");
    }
}
