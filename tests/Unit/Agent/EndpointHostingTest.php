<?php
declare(strict_types=1);
namespace Tests\Unit\Agent;
use PHPUnit\Framework\TestCase;
final class EndpointHostingTest extends TestCase
{
    public function testServerConfiguredNonstandardPortIsPreserved(): void
    {
        $before=$_SERVER;$env=$_ENV;
        try {
            $_SERVER=['SERVER_NAME'=>'127.0.0.1','SERVER_PORT'=>'61234'];$_ENV=['APP_ENV'=>'local'];
            self::assertSame('http://127.0.0.1:61234/cron/run',app_url('/cron/run'));
            $_SERVER['HTTP_HOST']='attacker.example:4444';
            self::assertSame('http://127.0.0.1:61234',app_url());
        }finally { $_SERVER=$before;$_ENV=$env; }
    }
    public function testConfiguredPublicOriginWinsForProxyAndCli(): void
    {
        $before=$_SERVER;$env=$_ENV;
        try {
            $_SERVER=['SERVER_NAME'=>'internal','SERVER_PORT'=>'8080'];$_ENV=['APP_URL'=>'https://booking.example'];
            self::assertSame('https://booking.example/cron/run',app_url('/cron/run'));
            $_SERVER['HTTP_HOST']='attacker.example';
            self::assertSame('https://booking.example/cron/run',app_url('/cron/run'));
        }finally { $_SERVER=$before;$_ENV=$env; }
    }
    public function testHostHeaderIsNeverUsedEvenWithoutServerName(): void
    {
        $before=$_SERVER;$env=$_ENV;
        try {
            $_SERVER=['HTTP_HOST'=>'attacker.example'];$_ENV=['APP_ENV'=>'local'];
            self::assertSame('http://localhost/admin/login',app_url('/admin/login'));
        }finally { $_SERVER=$before;$_ENV=$env; }
    }
    /** @return list<array{0: array<string, string>}> */
    public static function productionEnvironments(): array
    {
        return [[['APP_ENV'=>'production']],[[]],[['APP_ENV'=>'']]];
    }
    /** @param array<string, string> $environment */
    #[\PHPUnit\Framework\Attributes\DataProvider('productionEnvironments')]
    public function testProductionWithoutAppUrlFailsClosed(array $environment): void
    {
        $before=$_SERVER;$env=$_ENV;
        try {
            $_SERVER=['SERVER_NAME'=>'booking.example','HTTP_HOST'=>'attacker.example'];$_ENV=$environment;
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('APP_URL must be set in production');
            app_url('/admin/login');
        }finally { $_SERVER=$before;$_ENV=$env; }
    }
}
