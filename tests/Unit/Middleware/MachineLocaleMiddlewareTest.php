<?php

declare(strict_types=1);

namespace Tests\Unit\Middleware;

use App\Engine\Locale;
use App\Engine\Request;
use App\Engine\Response;
use App\Middleware\MachineLocaleMiddleware;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * D8: machine-read endpoints answer in English whatever the installation's
 * locale is; pages for people keep their language.
 */
final class MachineLocaleMiddlewareTest extends TestCase
{
    private string $originalRequestUri;

    protected function setUp(): void
    {
        $this->originalRequestUri = $_SERVER['REQUEST_URI'] ?? '/';
        Locale::reset();
        Locale::init(dirname(__DIR__, 3));
        Locale::setSystemDefaults([]);
        Locale::setLocale('hu');
    }

    protected function tearDown(): void
    {
        $_SERVER['REQUEST_URI'] = $this->originalRequestUri;
        Locale::reset();
    }

    /** @return array<string, array{string}> */
    public static function machinePaths(): array
    {
        return [
            'mcp' => ['/mcp'],
            'public mcp' => ['/mcp/public/teszt-a'],
            'unknown mcp' => ['/mcp/unknown'],
            'agent v2 operation' => ['/api/agent/v2/bookings'],
            'agent v2 root' => ['/api/agent/v2'],
            'agent v1' => ['/api/agent/v1/bookings'],
            'oauth token' => ['/oauth/token'],
            'oauth metadata' => ['/.well-known/oauth-authorization-server'],
        ];
    }

    /** @return array<string, array{string}> */
    public static function humanPaths(): array
    {
        return [
            'oauth consent' => ['/oauth/authorize'],
            'agent review' => ['/agent-reviews/01HXYZ1234567890ABCDEFGHJK'],
            'connections' => ['/admin/connections'],
            'booking page' => ['/book/teszt-a'],
            'booking api' => ['/api/teszt-a/services'],
        ];
    }

    #[DataProvider('machinePaths')]
    public function testMachinePathsUseEnglish(string $path): void
    {
        $seen = $this->dispatch($path);

        $this->assertSame('en', $seen['locale']);
        $this->assertSame(
            (require dirname(__DIR__, 3) . '/lang/en/agent.php')['errors']['not_found'],
            $seen['text']
        );
    }

    #[DataProvider('humanPaths')]
    public function testHumanPathsKeepTheirLocale(string $path): void
    {
        $this->assertSame('hu', $this->dispatch($path)['locale']);
    }

    public function testPreservingRestoresLocaleAfterAMailDelivery(): void
    {
        Locale::useMachineLocale();

        $rendered = Locale::preserving(static function (): string {
            Locale::resolveForBooking(['locale' => 'hu', 'locale_override' => 'hu'], null);
            return Locale::translate('email.common.total');
        });

        $this->assertSame('Összesen', $rendered);
        $this->assertSame('en', Locale::getLocale());
    }

    /** @return array{locale: string, text: string} */
    private function dispatch(string $path): array
    {
        $_SERVER['REQUEST_URI'] = $path;
        $seen = [];
        (new MachineLocaleMiddleware())->handle(new Request(), static function () use (&$seen): Response {
            $seen = ['locale' => Locale::getLocale(), 'text' => Locale::translate('agent.errors.not_found')];
            return Response::empty();
        });
        return $seen;
    }
}
