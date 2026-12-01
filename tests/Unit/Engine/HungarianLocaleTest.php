<?php

declare(strict_types=1);

namespace Tests\Unit\Engine;

use App\Engine\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Hungarian (hu) is the default locale: every English string needs a
 * Hungarian counterpart with the same placeholders and plural segments,
 * and hu formatting follows Hungarian conventions.
 */
final class HungarianLocaleTest extends TestCase
{
    private string $basePath;

    protected function setUp(): void
    {
        $this->basePath = dirname(__DIR__, 3);
        Locale::reset();
        Locale::init($this->basePath);
        Locale::setSystemDefaults([]);
    }

    protected function tearDown(): void
    {
        Locale::reset();
    }

    /** @return array<string, array{string}> */
    public static function englishFiles(): array
    {
        $files = [];
        foreach (glob(dirname(__DIR__, 3) . '/lang/en/*.php') ?: [] as $path) {
            $files[basename($path)] = [basename($path)];
        }
        return $files;
    }

    #[DataProvider('englishFiles')]
    public function testEveryEnglishKeyHasAHungarianTranslation(string $file): void
    {
        $huPath = $this->basePath . '/lang/hu/' . $file;
        $this->assertFileExists($huPath, "lang/hu/{$file} is missing");

        $en = self::flatten(require $this->basePath . '/lang/en/' . $file);
        $hu = self::flatten(require $huPath);

        $this->assertSame([], array_values(array_diff(array_keys($en), array_keys($hu))), "Keys missing from lang/hu/{$file}");
        $this->assertSame([], array_values(array_diff(array_keys($hu), array_keys($en))), "Keys in lang/hu/{$file} that lang/en/{$file} does not have");

        foreach ($en as $key => $english) {
            $hungarian = $hu[$key];
            $this->assertSame(
                self::placeholders($english),
                self::placeholders($hungarian),
                "Placeholders differ for {$file}:{$key}"
            );
            $this->assertSame(
                substr_count($english, '|'),
                substr_count($hungarian, '|'),
                "Plural segments differ for {$file}:{$key}"
            );
            if ($english !== '') {
                $this->assertNotSame('', $hungarian, "Empty translation for {$file}:{$key}");
            }
        }
    }

    public function testNoHungarianFileWithoutEnglishSource(): void
    {
        foreach (glob($this->basePath . '/lang/hu/*.php') ?: [] as $path) {
            $this->assertFileExists($this->basePath . '/lang/en/' . basename($path));
        }
    }

    public function testHungarianIsTheBuiltInDefaultLocale(): void
    {
        $this->assertSame('hu', Locale::DEFAULT_LOCALE);
        $this->assertTrue(Locale::isSupported('hu'));
        $this->assertTrue(Locale::hasTranslations('hu'));
    }

    public function testBaseLocaleFollowsAppFallbackLocaleOnlyWhenRegistered(): void
    {
        $previous = $_ENV['APP_FALLBACK_LOCALE'] ?? null;
        $previousServer = $_SERVER['APP_FALLBACK_LOCALE'] ?? null;
        try {
            unset($_ENV['APP_FALLBACK_LOCALE'], $_SERVER['APP_FALLBACK_LOCALE']);
            Locale::init($this->basePath);
            $this->assertSame('hu', Locale::baseLocale());
            $this->assertSame('hu', Locale::getLocale());
            $this->assertSame('hu', Locale::negotiateFromHeader(null));

            $_ENV['APP_FALLBACK_LOCALE'] = 'xx';
            Locale::init($this->basePath);
            $this->assertSame('hu', Locale::baseLocale());

            $_ENV['APP_FALLBACK_LOCALE'] = 'en';
            Locale::init($this->basePath);
            $this->assertSame('en', Locale::baseLocale());
        } finally {
            if ($previous === null) {
                unset($_ENV['APP_FALLBACK_LOCALE']);
            } else {
                $_ENV['APP_FALLBACK_LOCALE'] = $previous;
            }
            if ($previousServer === null) {
                unset($_SERVER['APP_FALLBACK_LOCALE']);
            } else {
                $_SERVER['APP_FALLBACK_LOCALE'] = $previousServer;
            }
            Locale::init($this->basePath);
        }
    }

    public function testLanguagePickerOffersOnlyTranslatedLocales(): void
    {
        $options = Locale::localeOptions();
        $codes = array_keys($options);
        sort($codes);

        $this->assertSame(['en', 'hu'], $codes);
        $this->assertSame(Locale::baseLocale(), array_key_first($options));
        // Hidden, not removed: untranslated locales stay registered.
        $this->assertTrue(Locale::isSupported('de'));
    }

    public function testLanguagePickerKeepsAHiddenLocaleThatIsAlreadyInUse(): void
    {
        $options = Locale::localeOptions('de');
        $this->assertArrayHasKey('de', $options);
        $this->assertArrayHasKey('hu', $options);
        $this->assertArrayNotHasKey('nl', $options);
    }

    public function testHungarianDateAndTimeFormatting(): void
    {
        Locale::setLocale('hu');
        $dt = new \DateTimeImmutable('2026-03-07 14:05:09');

        $this->assertSame('2026. 03. 07.', Locale::date($dt));
        $this->assertSame('2026. március 7.', Locale::dateLong($dt));
        $this->assertSame('14:05', Locale::time($dt));
        $this->assertSame('2026. 03. 07. 14:05', Locale::datetime($dt));
        $this->assertSame('2026. 03. 07. 14:05:09', Locale::datetimeFull($dt));
        $this->assertSame(1, Locale::weekStart());
    }

    public function testForintHasNoDecimals(): void
    {
        Locale::setLocale('hu');

        $this->assertSame(0, Locale::currencyDecimals('HUF'));
        $this->assertSame(0, Locale::currencyDecimals('huf'));
        $this->assertSame(2, Locale::currencyDecimals('EUR'));
        $this->assertSame('12 500 Ft', Locale::currency(12500.0, 'HUF'));
        $this->assertSame('12 500,50 €', Locale::currency(12500.5, 'EUR'));
        $this->assertSame(0, Locale::getFormattingConfig('HUF')['currency_decimals']);
    }

    public function testNewBusinessesDefaultToForintAndBudapest(): void
    {
        $defaults = \App\Controllers\Install\WizardController::regionalDefaults();

        $this->assertSame('HUF', \App\Application\Business\BusinessService::DEFAULT_CURRENCY);
        $this->assertSame('Europe/Budapest', \App\Application\Business\BusinessService::DEFAULT_TIMEZONE);
        $this->assertSame('HUF', $defaults['currency']);
        $this->assertSame('Europe/Budapest', $defaults['timezone']);
        $this->assertArrayHasKey('HUF', require $this->basePath . '/config/currencies.php');
    }

    public function testHungarianStringsResolve(): void
    {
        Locale::setLocale('hu');

        $this->assertSame('Foglalások', Locale::translate('admin.nav.bookings'));
        $this->assertSame('3 foglalás', Locale::plural('admin.bookings.showing_count', 3));
        $this->assertSame('Nincs foglalás', Locale::plural('admin.bookings.showing_count', 0));
        $this->assertSame('Hétfő', Locale::dayName(1));
    }

    /** @return array<string, string> */
    private static function flatten(array $array, string $prefix = ''): array
    {
        $result = [];
        foreach ($array as $key => $value) {
            $full = $prefix === '' ? (string) $key : $prefix . '.' . $key;
            if (is_array($value)) {
                $result += self::flatten($value, $full);
            } else {
                $result[$full] = (string) $value;
            }
        }
        return $result;
    }

    /** @return list<string> */
    private static function placeholders(string $value): array
    {
        preg_match_all('/:([a-z][a-z_]*)/', $value, $matches);
        $names = array_values(array_unique($matches[1]));
        sort($names);
        return $names;
    }
}
