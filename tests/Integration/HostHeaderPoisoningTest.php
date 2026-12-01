<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Engine\Database;
use App\Engine\Mailer;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestEnvironment;

/**
 * Host-header poisoning: a login request sent with a forged Host header must
 * still receive a login link on the configured APP_URL, never on the forged
 * host. A request with the correct Host is the positive control.
 *
 * Grouped with tenant isolation so the required CI job runs it.
 */
#[Group('tenant-isolation')]
final class HostHeaderPoisoningTest extends TestCase
{
    private const FORGED_HOST = 'attacker-booking.example:8443';

    private string $baseUrl = '';
    private string $cookieJar = '';

    /** @var array{had: bool, value: ?string} */
    private array $priorTransport = ['had' => false, 'value' => null];

    protected function setUp(): void
    {
        TestEnvironment::boot();
        TestFixtures::provision();
        Database::execute('DELETE FROM `rate_limits`');
        $this->baseUrl = rtrim((string) ($_ENV['APP_TEST_URL'] ?? ''), '/');
        self::assertNotSame('', $this->baseUrl, 'APP_TEST_URL must be configured');
        self::assertSame($this->baseUrl, rtrim((string) ($_ENV['APP_URL'] ?? ''), '/'), 'The server builds links from APP_URL');
        $this->cookieJar = (string) tempnam(sys_get_temp_dir(), 'vb_host_');

        $prior = Database::query("SELECT `value` FROM `settings` WHERE `key` = 'mail_transport' LIMIT 1");
        $this->priorTransport = ['had' => $prior !== [], 'value' => $prior[0]['value'] ?? null];
        Database::execute(
            "INSERT INTO `settings` (`key`, `value`) VALUES ('mail_transport', 'log')
             ON DUPLICATE KEY UPDATE `value` = 'log'"
        );
        Mailer::clearConfigCache();
    }

    protected function tearDown(): void
    {
        if ($this->priorTransport['had']) {
            Database::execute("UPDATE `settings` SET `value` = ? WHERE `key` = 'mail_transport'", [$this->priorTransport['value']]);
        } else {
            Database::execute("DELETE FROM `settings` WHERE `key` = 'mail_transport'");
        }
        Mailer::clearConfigCache();
        Database::execute('DELETE FROM `login_tokens` WHERE `email` = ?', [TestFixtures::OPERATOR_EMAIL]);
        if ($this->cookieJar !== '') {
            @unlink($this->cookieJar);
        }
    }

    public function testLoginLinkUsesConfiguredBaseUrlNotForgedHost(): void
    {
        $configured = parse_url($this->baseUrl);
        $realHost = $configured['host'] . (isset($configured['port']) ? ':' . $configured['port'] : '');
        self::assertNotSame(strtolower($realHost), strtolower(self::FORGED_HOST), 'The forgery must name a different host');

        $forgedLink = $this->requestMagicLink(self::FORGED_HOST);
        self::assertStringStartsWith($this->baseUrl . '/admin/login/verify?token=', $forgedLink);
        self::assertStringNotContainsString('attacker-booking.example', $forgedLink);

        // Positive control: the correct Host yields the same link (apart from the one-time token).
        $controlLink = $this->requestMagicLink($realHost);
        self::assertStringStartsWith($this->baseUrl . '/admin/login/verify?token=', $controlLink);
        self::assertSame(self::withoutToken($controlLink), self::withoutToken($forgedLink));
    }

    /** Request a magic login link with the given Host header and return the link from the captured email. */
    private function requestMagicLink(string $host): string
    {
        $mailPath = TestEnvironment::manifest()['run_root'] . '/mail.jsonl';
        $before = is_file($mailPath) ? count(file($mailPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)) : 0;

        $page = $this->http('GET', '/admin/login', $host);
        self::assertSame(200, $page['code'], 'The login page answers a request with this Host');
        self::assertSame(1, preg_match('/name="_csrf_token" value="([^"]+)"/', $page['body'], $csrf));

        $this->http('POST', '/admin/login/request-code', $host, [
            '_csrf_token' => $csrf[1],
            'email' => TestFixtures::OPERATOR_EMAIL,
            'method' => 'magic_link',
        ]);

        $lines = is_file($mailPath) ? file($mailPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
        $links = [];
        foreach (array_slice($lines, $before) as $line) {
            $message = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            if (($message['type'] ?? '') === 'magic_link' && ($message['to'] ?? '') === TestFixtures::OPERATOR_EMAIL) {
                self::assertSame(1, preg_match('/href="([^"]*\/admin\/login\/verify\?token=[^"]*)"/', (string) $message['html'], $href));
                $links[] = html_entity_decode($href[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }
        self::assertCount(1, $links, 'Exactly one login email was sent for Host ' . $host);

        return $links[0];
    }

    private static function withoutToken(string $link): string
    {
        return (string) preg_replace('/token=[^&#]*/', 'token=', $link);
    }

    /**
     * @param array<string, string> $data
     * @return array{code: int, body: string}
     */
    private function http(string $method, string $path, string $host, array $data = []): array
    {
        $ch = curl_init($this->baseUrl . $path);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->cookieJar,
            CURLOPT_COOKIEFILE => $this->cookieJar,
            CURLOPT_HTTPHEADER => ['Host: ' . $host],
            CURLOPT_TIMEOUT => 10,
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = http_build_query($data);
        }
        curl_setopt_array($ch, $options);
        $body = (string) curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);

        return ['code' => $code, 'body' => $body];
    }
}
