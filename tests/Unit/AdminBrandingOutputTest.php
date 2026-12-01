<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Engine\Database;
use App\Engine\Locale;
use PHPUnit\Framework\TestCase;

/**
 * The admin header shows the business logo and brand colour only from the
 * tenant data the controller passed in. The tenants table here has no brand
 * columns, so any branding query of the layout's own would fail the render.
 * Missing, partial, default or invalid data keeps the stock look.
 */
final class AdminBrandingOutputTest extends TestCase
{
    private const LOGO = 'uploads/our-salon/logo/01JABCDEFGHJKMNPQRSTVWXYZ0.png';

    private \ReflectionProperty $connection;
    private mixed $originalConnection;
    private array $originalSession;
    private array $localeState = [];

    protected function setUp(): void
    {
        foreach ((new \ReflectionClass(Locale::class))->getProperties(\ReflectionProperty::IS_STATIC) as $property) {
            $this->localeState[$property->getName()] = $property->getValue();
        }
        Locale::reset();
        Locale::init(dirname(__DIR__, 2));
        $this->originalSession = $_SESSION ?? [];
        $_SESSION = ['auth_type' => 'operator', 'auth_id' => 'operator'];
        $this->connection = new \ReflectionProperty(Database::class, 'pdo');
        $this->originalConnection = $this->connection->getValue();
        $pdo = new \PDO('sqlite::memory:');
        $pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
        $pdo->exec('CREATE TABLE tenants (id TEXT, name TEXT, slug TEXT, booking_pattern TEXT)');
        $pdo->exec("INSERT INTO tenants VALUES ('ours', 'Our Salon', 'our-salon', 'timeslot')");
        $pdo->exec('CREATE TABLE settings (`key` TEXT, value TEXT)');
        $this->connection->setValue(null, $pdo);
    }

    protected function tearDown(): void
    {
        foreach ($this->localeState as $name => $value) {
            (new \ReflectionProperty(Locale::class, $name))->setValue(null, $value);
        }
        $this->connection->setValue(null, $this->originalConnection);
        $_SESSION = $this->originalSession;
    }

    public function test_passed_brand_data_is_rendered_in_the_header(): void
    {
        $html = $this->render(['brand_color' => '#10B981', 'logo_path' => self::LOGO]);

        $this->assertStringContainsString('vb-sidebar-context-branded', $html);
        $this->assertStringContainsString('style="--tenant-brand: #10B981;"', $html);
        $this->assertStringContainsString('<img src="/' . self::LOGO . '" alt="" class="vb-sidebar-context-logo">', $html);
    }

    public function test_tenant_without_brand_fields_renders_the_stock_header(): void
    {
        $this->assertStockHeader($this->render([]));
    }

    public function test_empty_tenant_data_renders_the_stock_header(): void
    {
        $html = $this->render(null, ['tenantId' => 'ours', 'tenant' => []]);

        $this->assertStringContainsString('href="/admin/tenants/ours/bookings"', $html);
        $this->assertStockHeader($html);
    }

    public function test_default_colour_and_null_logo_render_the_stock_header(): void
    {
        $this->assertStockHeader($this->render(['brand_color' => '#2563eb', 'logo_path' => null]));
    }

    public function test_invalid_brand_values_are_not_rendered(): void
    {
        $html = $this->render([
            'brand_color' => 'red;background:url(x)',
            'logo_path' => '../../config/app.php',
        ]);

        $this->assertStockHeader($html);
        $this->assertStringNotContainsString('url(x)', $html);
        $this->assertStringNotContainsString('config/app.php', $html);
    }

    private function assertStockHeader(string $html): void
    {
        $this->assertStringContainsString('vb-sidebar-context', $html);
        $this->assertStringNotContainsString('--tenant-brand', $html);
        $this->assertStringNotContainsString('vb-sidebar-context-branded', $html);
        $this->assertStringNotContainsString('vb-sidebar-context-logo', $html);
        $this->assertStringNotContainsString('vb-topbar-context-logo', $html);
    }

    /** @param array<string, mixed>|null $brand null leaves the tenant data to $data */
    private function render(?array $brand, array $data = []): string
    {
        if ($brand !== null) {
            $data['tenant'] = ['id' => 'ours', 'name' => 'Our Salon', 'slug' => 'our-salon', 'booking_pattern' => 'timeslot'] + $brand;
        }
        extract(array_merge(['user' => ['name' => 'Operator', 'type' => 'operator'], 'version' => 'test', 'csrfToken' => 'test-csrf', 'pageTitle' => 'Bookings'], $data));
        ob_start();
        include dirname(__DIR__, 2) . '/templates/admin/layout.php';
        return (string) ob_get_clean();
    }
}
