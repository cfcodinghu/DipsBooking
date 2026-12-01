<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Agent\ActorContext;
use App\Agent\OperationException;
use App\Application\Business\BusinessService;
use App\Application\Business\TeamService;
use App\Engine\Database;
use App\Engine\LoginToken;
use App\Engine\Ulid;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Support\AdminSession;
use Tests\Support\TenantIsolation;

/**
 * Onboarding: an operator creates a business and invites its owner; the owner
 * invites managers. Each refusal below has a positive control beside it, so a
 * test cannot pass merely because the happy path is broken too.
 */
#[Group('tenant-isolation')]
final class OnboardingIsolationTest extends TestCase
{
    /** @var list<array<string, string>> */
    private array $businesses = [];
    /** @var list<string> */
    private array $emails = [];
    /** @var list<string> */
    private array $slugs = [];

    protected function setUp(): void
    {
        TestFixtures::provision();
    }

    protected function tearDown(): void
    {
        foreach ($this->emails as $email) {
            Database::execute('DELETE FROM `login_tokens` WHERE `email` = ?', [$email]);
            Database::execute('DELETE FROM `auth_emails` WHERE `email` = ?', [$email]);
            Database::execute('DELETE FROM `business_users` WHERE `email` = ?', [$email]);
        }
        foreach ($this->businesses as $business) {
            Database::execute('DELETE FROM `login_tokens` WHERE `email` = ?', [$business['email']]);
            TenantIsolation::deleteBusiness($business);
        }
        foreach ($this->slugs as $slug) {
            foreach (Database::query('SELECT `id` FROM `tenants` WHERE `slug` = ?', [$slug]) as $tenant) {
                Database::execute("DELETE FROM `auth_emails` WHERE `user_type` = 'business_user' AND `user_id` IN (SELECT `id` FROM `business_users` WHERE `tenant_id` = ?)", [$tenant['id']]);
                Database::execute('DELETE FROM `delivery_outbox` WHERE `tenant_id` = ?', [$tenant['id']]);
                Database::execute('DELETE FROM `tenants` WHERE `id` = ?', [$tenant['id']]);
            }
        }
    }

    public function testOperatorCreatesBusinessAndQueuesOwnerInvitation(): void
    {
        $session = $this->session();
        $session->login(TestFixtures::OPERATOR_EMAIL, TestFixtures::OPERATOR_PASSWORD);
        $csrf = $session->csrfFrom('/admin/tenants/create');
        $slug = $this->slug();
        $owner = $this->email();

        $response = $session->post('/admin/tenants/create', $this->businessForm($csrf, $slug, $owner));

        self::assertSame('/admin/tenants', $response['location']);
        $tenant = Database::query('SELECT * FROM `tenants` WHERE `slug` = ?', [$slug])[0] ?? null;
        self::assertNotNull($tenant, 'The operator creates the business.');
        $users = Database::query('SELECT `role` FROM `business_users` WHERE `tenant_id` = ? AND `email` = ?', [$tenant['id'], $owner]);
        self::assertSame([['role' => 'owner']], $users);
        self::assertCount(1, Database::query("SELECT `id` FROM `delivery_outbox` WHERE `topic` = 'team.invitation' AND `tenant_id` = ?", [$tenant['id']]));
    }

    public function testNonOperatorCannotCreateBusiness(): void
    {
        $member = $this->business('Charlie');
        $session = $this->session();
        $session->login($member['email'], TenantIsolation::PASSWORD);
        $csrf = $session->csrfFrom('/admin/tenants/' . $member['tenant']);
        $slug = $this->slug();

        self::assertNotSame(200, $session->get('/admin/tenants/create')['code'], 'An owner does not get the create form.');
        $session->post('/admin/tenants/create', $this->businessForm($csrf, $slug, $this->email()));
        self::assertSame([], Database::query('SELECT `id` FROM `tenants` WHERE `slug` = ?', [$slug]), 'An owner created a business.');

        try {
            BusinessService::create($this->ownerActor($member), ['name' => 'Owner made', 'slug' => $slug, 'email' => 'owner-made@example.test']);
            self::fail('An owner created a business through the application layer.');
        } catch (OperationException $error) {
            self::assertSame(403, $error->status);
        }
        self::assertSame([], Database::query('SELECT `id` FROM `tenants` WHERE `slug` = ?', [$slug]));
    }

    public function testOwnerCannotInviteIntoAnotherBusiness(): void
    {
        $alpha = $this->business('Alpha');
        $bravo = $this->business('Bravo');
        $session = $this->session();
        $session->login($alpha['email'], TenantIsolation::PASSWORD);
        $csrf = $session->csrfFrom('/admin/tenants/' . $alpha['tenant'] . '/users/invite');

        // Positive control: the owner invites into their own business.
        $own = $this->email();
        $session->post('/admin/tenants/' . $alpha['tenant'] . '/users/invite', $this->inviteForm($csrf, $own, 'manager'));
        self::assertCount(1, Database::query('SELECT `id` FROM `business_users` WHERE `email` = ? AND `tenant_id` = ?', [$own, $alpha['tenant']]));

        $before = TenantIsolation::fingerprint($bravo['tenant']);
        $foreign = $this->email();
        $response = $session->post('/admin/tenants/' . $bravo['tenant'] . '/users/invite', $this->inviteForm($csrf, $foreign, 'manager'));
        self::assertNotSame(200, $response['code']);
        self::assertSame([], Database::query('SELECT `id` FROM `business_users` WHERE `email` = ?', [$foreign]), 'The owner invited someone into another business.');
        self::assertSame($before, TenantIsolation::fingerprint($bravo['tenant']));

        $applied = $this->email();
        try {
            TeamService::invite($this->ownerActor($alpha), ['business_id' => $bravo['tenant'], 'name' => 'Cross', 'email' => $applied, 'role' => 'manager'], null, false);
            self::fail('The application layer accepted an invitation into another business.');
        } catch (OperationException $error) {
            self::assertSame(404, $error->status);
        }
        self::assertSame([], Database::query('SELECT `id` FROM `business_users` WHERE `email` = ?', [$applied]));
    }

    public function testOwnerInvitesOnlyManagersWhateverTheFormPosts(): void
    {
        $alpha = $this->business('Delta');
        $session = $this->session();
        $session->login($alpha['email'], TenantIsolation::PASSWORD);
        $csrf = $session->csrfFrom('/admin/tenants/' . $alpha['tenant'] . '/users/invite');

        $email = $this->email();
        $session->post('/admin/tenants/' . $alpha['tenant'] . '/users/invite', $this->inviteForm($csrf, $email, 'owner'));
        self::assertSame(
            [['role' => 'manager']],
            Database::query('SELECT `role` FROM `business_users` WHERE `email` = ? AND `tenant_id` = ?', [$email, $alpha['tenant']]),
            'The server, not the browser, decides the invited role.'
        );

        $applied = $this->email();
        try {
            TeamService::invite($this->ownerActor($alpha), ['business_id' => $alpha['tenant'], 'name' => 'Co-owner', 'email' => $applied, 'role' => 'owner'], null, false);
            self::fail('An owner granted the owner role.');
        } catch (OperationException $error) {
            self::assertSame(403, $error->status);
        }
        self::assertSame([], Database::query('SELECT `id` FROM `business_users` WHERE `email` = ?', [$applied]));
    }

    public function testInvitationIsSingleUseAndOnlyRequestsASignInCode(): void
    {
        $member = $this->business('Echo');
        $token = LoginToken::createInvitation($member['email']);
        $session = $this->session();

        $page = $session->get('/admin/invitation?token=' . $token);
        self::assertSame(200, $page['code'], 'Positive control: a fresh invitation opens.');
        self::assertStringContainsString('data-invitation-state="pending"', $page['body']);
        self::assertStringContainsString($member['marker'], $page['body'], 'The page names the inviting business.');
        self::assertSame([], $this->otps($member['email']), 'Opening the link must not spend it or send a code.');

        $csrf = $session->csrfFrom('/admin/invitation?token=' . $token);
        $accepted = $session->post('/admin/invitation', ['_csrf_token' => $csrf, 'token' => $token]);
        self::assertStringStartsWith('/admin/login/verify-code?email=', $accepted['location']);
        self::assertCount(1, $this->otps($member['email']), 'Accepting sends one sign-in code.');
        self::assertNotSame(200, $session->get('/admin/tenants/' . $member['tenant'])['code'], 'The invitation itself signs no one in.');

        $again = $session->post('/admin/invitation', ['_csrf_token' => $csrf, 'token' => $token]);
        self::assertSame(410, $again['code'], 'A used invitation works only once.');
        self::assertSame(410, $session->get('/admin/invitation?token=' . $token)['code']);
        self::assertCount(1, $this->otps($member['email']), 'A used invitation sends no further code.');
    }

    public function testExpiredInvitationIsRejected(): void
    {
        $member = $this->business('Foxtrot');
        $token = LoginToken::createInvitation($member['email']);
        self::assertSame(200, $this->session()->get('/admin/invitation?token=' . $token)['code'], 'Positive control.');
        Database::execute(
            "UPDATE `login_tokens` SET `expires_at` = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE `email` = ? AND `type` = 'invitation'",
            [$member['email']]
        );

        $session = $this->session();
        self::assertSame(410, $session->get('/admin/invitation?token=' . $token)['code']);
        $csrf = $session->csrfFrom('/admin/login');
        self::assertSame(410, $session->post('/admin/invitation', ['_csrf_token' => $csrf, 'token' => $token])['code']);
        self::assertSame([], $this->otps($member['email']));
    }

    public function testTamperedInvitationIsRejected(): void
    {
        $member = $this->business('Golf');
        $token = LoginToken::createInvitation($member['email']);
        // Change one hex digit to a different one, so the tampered token can never equal the original (KI-2).
        $tampered = ($token[0] === '0' ? '1' : '0') . substr($token, 1);
        self::assertNotSame($token, $tampered);

        $session = $this->session();
        self::assertSame(410, $session->get('/admin/invitation?token=' . $tampered)['code']);
        $csrf = $session->csrfFrom('/admin/login');
        self::assertSame(410, $session->post('/admin/invitation', ['_csrf_token' => $csrf, 'token' => $tampered])['code']);
        self::assertSame([], $this->otps($member['email']));
        self::assertSame(200, $session->get('/admin/invitation?token=' . $token)['code'], 'The genuine token is still valid.');
    }

    public function testSuspendedBusinessMembersCannotSignInAndItsBookingPageIsGone(): void
    {
        $member = $this->business('Hotel');
        $probe = $this->session();
        self::assertSame('/admin/tenants/' . $member['tenant'], $probe->login($member['email'], TenantIsolation::PASSWORD), 'Positive control: the member signs in.');
        self::assertSame(200, $probe->get('/book/' . $member['slug'])['code'], 'Positive control: the booking page is public.');
        $token = LoginToken::createInvitation($member['email']);

        $operator = new ActorContext('operator', TestFixtures::OPERATOR_ID, 'operator', [$member['tenant']], ['businesses:read', 'businesses:manage'], authMode: 'session');
        $current = BusinessService::get($operator, ['business_id' => $member['tenant']]);
        BusinessService::setStatus($operator, ['business_id' => $member['tenant'], 'expected_version' => $current['version'], 'status' => 'archived']);

        self::assertNotSame(200, $probe->get('/admin/tenants/' . $member['tenant'])['code'], 'An existing session ends (D2).');
        $session = $this->session();
        self::assertSame('/admin/login', $session->login($member['email'], TenantIsolation::PASSWORD), 'A suspended business member signed in with a password.');
        self::assertNotSame(200, $session->get('/admin/tenants/' . $member['tenant'])['code']);
        self::assertSame(410, $session->get('/admin/invitation?token=' . $token)['code'], 'An invitation to a suspended business is unusable.');
        self::assertSame(404, $session->get('/book/' . $member['slug'])['code'], 'The public booking page of a suspended business is unavailable.');

        $current = BusinessService::get($operator, ['business_id' => $member['tenant']]);
        BusinessService::setStatus($operator, ['business_id' => $member['tenant'], 'expected_version' => $current['version'], 'status' => 'active']);
        self::assertSame('/admin/tenants/' . $member['tenant'], $this->session()->login($member['email'], TenantIsolation::PASSWORD), 'Activation restores access.');
    }

    private function session(): AdminSession
    {
        return new AdminSession(rtrim((string) $_ENV['APP_TEST_URL'], '/'));
    }

    /** @return array<string, string> */
    private function business(string $label): array
    {
        $business = TenantIsolation::createBusiness($label);
        $this->businesses[] = $business;
        return $business;
    }

    private function ownerActor(array $business): ActorContext
    {
        return new ActorContext('business_user', $business['user'], 'business_owner', [$business['tenant']], ['businesses:manage', 'team:read', 'team:manage'], authMode: 'session');
    }

    private function email(): string
    {
        return $this->emails[] = 'onboard-' . strtolower(Ulid::generate()) . '@isolation.test';
    }

    private function slug(): string
    {
        return $this->slugs[] = 'onboard-' . strtolower(Ulid::generate());
    }

    /** @return list<array<string, mixed>> */
    private function otps(string $email): array
    {
        return Database::query("SELECT `id` FROM `login_tokens` WHERE `email` = ? AND `type` = 'otp'", [$email]);
    }

    /** @return array<string, string> */
    private function businessForm(string $csrf, string $slug, string $ownerEmail): array
    {
        return [
            '_csrf_token' => $csrf,
            'name' => 'Onboarding ' . $slug,
            'slug' => $slug,
            'email' => 'contact-' . $slug . '@isolation.test',
            'booking_pattern' => 'timeslot',
            'create_owner' => '1',
            'owner_name' => 'New Owner',
            'owner_email' => $ownerEmail,
            'send_owner_email' => '1',
        ];
    }

    /** @return array<string, string> */
    private function inviteForm(string $csrf, string $email, string $role): array
    {
        return ['_csrf_token' => $csrf, 'name' => 'Invited', 'email' => $email, 'role' => $role, 'send_email' => '0'];
    }
}
