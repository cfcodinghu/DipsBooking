<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Engine\Database;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Support\AdminSession;
use Tests\Support\TenantIsolation;

/**
 * Logo upload and brand colour save on the branding settings tab.
 *
 * The owner of business A must not change business B's branding, not even by
 * uploading a file: no row, grant or file may appear for B. The own-business
 * controls prove the same request really writes, so the refusal is the
 * authorization decision and not a broken upload. Invalid colours and SVG
 * logos are never stored.
 */
#[Group('tenant-isolation')]
final class BrandingTenantIsolationTest extends TestCase
{
    /** 1×1 transparent PNG. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private static array $alpha = [];
    private static array $bravo = [];
    private static ?AdminSession $session = null;
    /** @var list<string> */
    private static array $tempFiles = [];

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
        foreach (self::$tempFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        foreach ([self::$alpha, self::$bravo] as $business) {
            if ($business === []) {
                continue;
            }
            foreach (glob(self::uploadDir($business) . '/*') ?: [] as $file) {
                unlink($file);
            }
            try {
                Database::execute('DELETE FROM `agent_media_grants` WHERE `tenant_id` = ?', [$business['tenant']]);
            } catch (\Throwable) {
            }
            TenantIsolation::deleteBusiness($business);
        }
    }

    public function testOwnerCannotUploadLogoOrSaveColourForAnotherBusiness(): void
    {
        $csrf = self::$session->csrfFrom('/admin/tenants/' . self::$alpha['tenant'] . '/settings/branding');
        $before = TenantIsolation::fingerprint(self::$bravo['tenant']);

        $response = self::$session->postMultipart(
            '/admin/tenants/' . self::$bravo['tenant'] . '/settings/branding',
            ['_csrf_token' => $csrf, 'brand_color' => '#10B981'],
            ['logo' => self::file(base64_decode(self::PNG), 'png', 'image/png')]
        );

        self::assertStringNotContainsString('Invalid security token.', $response['body'], 'CSRF refusal: authorization was not reached.');
        self::assertContains($response['code'], [403, 404], "Foreign branding save answered HTTP {$response['code']}.");
        self::assertSame($before, TenantIsolation::fingerprint(self::$bravo['tenant']), 'Business B changed.');
        $grants = Database::query('SELECT COUNT(*) AS c FROM `agent_media_grants` WHERE `tenant_id` = ?', [self::$bravo['tenant']]);
        self::assertSame(0, (int) $grants[0]['c'], 'An upload grant was created for business B.');
        self::assertSame([], glob(self::uploadDir(self::$bravo) . '/*') ?: [], 'A logo file was stored for business B.');
    }

    public function testOwnerUploadsLogoAndSavesColourForOwnBusiness(): void
    {
        $response = self::saveOwn(['brand_color' => '#10B981'], self::file(base64_decode(self::PNG), 'png', 'image/png'));

        self::assertSame(302, $response['code'], 'Positive control: own branding save must succeed.');
        $row = self::alphaRow();
        self::assertSame('#10B981', $row['brand_color']);
        self::assertMatchesRegularExpression('#\Auploads/[a-z0-9-]+/logo/[A-Za-z0-9]+\.png\z#', (string) $row['logo_path']);

        $dashboard = self::$session->get('/admin/tenants/' . self::$alpha['tenant']);
        self::assertStringContainsString('--tenant-brand: #10B981;', $dashboard['body'], 'Admin header uses the brand colour.');
        self::assertStringContainsString('src="/' . $row['logo_path'] . '"', $dashboard['body'], 'Admin header shows the logo.');
    }

    public function testInvalidBrandColourIsNotSaved(): void
    {
        $before = self::alphaRow()['brand_color'];
        foreach (['red', '#12345', '#GGGGGG', '#1234567', 'javascript:alert(1)'] as $value) {
            self::saveOwn(['brand_color' => $value]);
            self::assertSame($before, self::alphaRow()['brand_color'], "Invalid colour {$value} was stored.");
        }
    }

    public function testSvgLogoIsRejected(): void
    {
        $before = self::alphaRow()['logo_path'];
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(1)</script></svg>';
        foreach (['image/svg+xml', 'image/png'] as $mime) {
            self::saveOwn(['brand_color' => '#10B981'], self::file($svg, $mime === 'image/png' ? 'png' : 'svg', $mime));
            self::assertSame($before, self::alphaRow()['logo_path'], "SVG logo sent as {$mime} was stored.");
        }
        foreach (glob(self::uploadDir(self::$alpha) . '/*') ?: [] as $file) {
            self::assertStringNotContainsString('<svg', (string) file_get_contents($file));
        }
    }

    /** @return array{code: int, body: string, location: string} */
    private static function saveOwn(array $fields, ?array $logo = null): array
    {
        $path = '/admin/tenants/' . self::$alpha['tenant'] . '/settings/branding';
        $page = self::$session->get($path);
        preg_match('/name="_csrf_token" value="([^"]+)"/', $page['body'], $csrf);
        preg_match('/name="expected_version" value="([^"]*)"/', $page['body'], $version);
        $fields += ['_csrf_token' => $csrf[1] ?? '', 'expected_version' => $version[1] ?? ''];
        return self::$session->postMultipart($path, $fields, $logo === null ? [] : ['logo' => $logo]);
    }

    /** @return array{path: string, mime: string, name: string} */
    private static function file(string $bytes, string $extension, string $mime): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'vb_logo_');
        file_put_contents($path, $bytes);
        self::$tempFiles[] = $path;
        return ['path' => $path, 'mime' => $mime, 'name' => 'logo.' . $extension];
    }

    private static function alphaRow(): array
    {
        return Database::query('SELECT `brand_color`, `logo_path` FROM `tenants` WHERE `id` = ?', [self::$alpha['tenant']])[0];
    }

    private static function uploadDir(array $business): string
    {
        return dirname(__DIR__, 2) . '/public/uploads/' . $business['slug'] . '/logo';
    }
}
