<?php

declare(strict_types=1);

/**
 * Demo hairdresser seed: "Szalon Minta" (fictional).
 *
 * Creates one timeslot business for the website template demo
 * (sites/fodrasz-template, docs/WEBSITE-TEMPLATE.md): Hungarian locale,
 * Europe/Budapest, HUF, six services, three staff members with their own
 * working hours, an owner login, a few customers and sample bookings.
 *
 * The services, prices, business hours, team and contact details are read
 * from sites/fodrasz-template/examples/szalon-minta.config.json, so the demo
 * website and the booking page always show the same data. What only the
 * platform needs (who offers which service, staff working hours, customers,
 * bookings) is defined here.
 *
 * Brand color, booking page texts and the allowed embed domain are written
 * through App\Application\Settings\SettingsService as the business owner, the
 * same path the admin settings form uses (validation and audit log included).
 *
 * The seed is repeatable. It deletes and recreates only its own business
 * (matched by slug) and its own login. It never touches the businesses of
 * scripts/seed-dev.php or any other data. It expects an installed platform
 * (run `make seed` once on a fresh database).
 *
 * Refuses to run unless APP_ENV=local. All data is fictional.
 *
 * Usage: php scripts/seed-demo-hairdresser.php [--embed-domain=szalon-minta.localhost]
 */

use App\Agent\PrincipalResolver;
use App\Application\Settings\SettingsService;
use App\Engine\Database;
use App\Engine\Ulid;

$basePath = dirname(__DIR__);
require_once $basePath . '/vendor/autoload.php';

if (!is_file($basePath . '/.env')) {
    fwrite(STDERR, "No .env file. Run `make up` first.\n");
    exit(1);
}
\App\Engine\EnvLoader::load($basePath . '/.env');
if (($_ENV['APP_ENV'] ?? '') !== 'local') {
    fwrite(STDERR, "Refusing to seed: APP_ENV must be 'local' (current: '" . ($_ENV['APP_ENV'] ?? '') . "').\n");
    exit(1);
}
date_default_timezone_set('UTC');
\App\Engine\Logger::init($basePath . '/storage');

const DEMO_SLUG = 'szalon-minta';
const DEMO_PASSWORD = 'DipsTeszt2026';
const DEMO_OWNER_EMAIL = 'tulajdonos@szalon-minta.test';
const DEMO_TIMEZONE = 'Europe/Budapest';
const DEMO_CONSENT_TEXT = 'Hozzájárulok, hogy a Szalon Minta a megadott adataimat a foglalás teljesítéséhez kezelje.';
const DEMO_CONFIG = '/sites/fodrasz-template/examples/szalon-minta.config.json';

$embedDomain = 'szalon-minta.localhost';
foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--embed-domain=')) {
        $embedDomain = substr($argument, strlen('--embed-domain='));
    } else {
        fwrite(STDERR, "Unknown argument: {$argument}\nUsage: php scripts/seed-demo-hairdresser.php [--embed-domain=host]\n");
        exit(1);
    }
}

/** @var array{name: string, colors: array{brand: string}, slogan: string, services: list<array{name: string, description: string, duration_minutes: int, price: int}>, team: list<array{name: string, title: string, bio: string}>, hours: list<array{day: string, open: string, close: string}>, contact: array{phone: string, email: string}, booking_url: string} $config */
$config = json_decode((string) file_get_contents($basePath . DEMO_CONFIG), true, flags: JSON_THROW_ON_ERROR);

if (Database::query("SELECT 1 FROM `settings` WHERE `key` = 'installed_at'") === []) {
    fwrite(STDERR, "The platform is not installed. Run `make seed` first.\n");
    exit(1);
}

// day_of_week: 0 = Monday … 6 = Sunday (migration 008).
const DAY_INDEX = ['monday' => 0, 'tuesday' => 1, 'wednesday' => 2, 'thursday' => 3, 'friday' => 4, 'saturday' => 5, 'sunday' => 6];

// Platform-only data: who offers what, and when each person works.
// Staff hours always fall inside the business hours of the config.
$staffPlan = [
    'Kovács Réka' => [
        'email' => 'reka@szalon-minta.test',
        'services' => ['Női hajvágás', 'Férfi hajvágás', 'Hajfestés', 'Melír', 'Alkalmi frizura', 'Hajmosás és szárítás'],
        'hours' => [[0, '09:00', '17:00'], [1, '09:00', '17:00'], [2, '09:00', '17:00'], [3, '09:00', '17:00'], [4, '09:00', '17:00'], [5, '08:00', '14:00']],
    ],
    'Szabó Dávid' => [
        'email' => 'david@szalon-minta.test',
        'services' => ['Női hajvágás', 'Férfi hajvágás', 'Hajmosás és szárítás'],
        'hours' => [[0, '11:00', '19:00'], [1, '11:00', '19:00'], [2, '11:00', '19:00'], [3, '11:00', '19:00'], [4, '11:00', '19:00']],
    ],
    'Németh Lili' => [
        'email' => 'lili@szalon-minta.test',
        'services' => ['Női hajvágás', 'Hajfestés', 'Melír', 'Alkalmi frizura', 'Hajmosás és szárítás'],
        'hours' => [[1, '10:00', '19:00'], [2, '10:00', '19:00'], [3, '10:00', '19:00'], [4, '10:00', '19:00'], [5, '08:00', '14:00']],
    ],
];

$serviceColors = ['#8E3B5B', '#2F6F7E', '#B5472E', '#9A6B1F', '#6B4C9A', '#3F7A4A'];

$customerNames = [
    'Tóth Eszter', 'Varga Bence', 'Horváth Zsófia', 'Kiss Márton',
    'Molnár Petra', 'Farkas Ádám', 'Balogh Nóra', 'Papp Kinga',
];

// [day offset from today, start time, staff, service, customer index]. A booking on a
// day the staff member does not work, or on a day already used by them, moves forward.
$bookingPlan = [
    [-6, '11:00', 'Kovács Réka', 'Női hajvágás', 0],
    [-5, '11:30', 'Szabó Dávid', 'Férfi hajvágás', 1],
    [-4, '11:00', 'Németh Lili', 'Melír', 2],
    [-2, '11:00', 'Kovács Réka', 'Hajfestés', 3],
    [1, '11:00', 'Németh Lili', 'Alkalmi frizura', 4],
    [1, '11:30', 'Szabó Dávid', 'Férfi hajvágás', 5],
    [2, '11:00', 'Kovács Réka', 'Női hajvágás', 6],
    [3, '11:00', 'Németh Lili', 'Hajfestés', 7],
    [5, '12:00', 'Szabó Dávid', 'Hajmosás és szárítás', 0],
    [8, '11:00', 'Kovács Réka', 'Melír', 2],
];

$configStaff = array_column($config['team'], null, 'name');
$configServices = array_column($config['services'], null, 'name');
if (array_diff(array_keys($staffPlan), array_keys($configStaff)) !== [] || count($staffPlan) !== count($configStaff)) {
    fwrite(STDERR, 'The team in ' . DEMO_CONFIG . " does not match the staff plan of this seed.\n");
    exit(1);
}
foreach ($staffPlan as $name => $plan) {
    if (array_diff($plan['services'], array_keys($configServices)) !== []) {
        fwrite(STDERR, "Unknown service in the plan of {$name}.\n");
        exit(1);
    }
}

$timezone = new DateTimeZone(DEMO_TIMEZONE);
$today = new DateTimeImmutable('today', $timezone);
$passwordHash = password_hash(DEMO_PASSWORD, PASSWORD_BCRYPT);
$bookingCount = 0;

Database::transaction(static function () use (
    $config, $configServices, $staffPlan, $serviceColors, $customerNames, $bookingPlan,
    $today, $passwordHash, $embedDomain, &$bookingCount
): void {
    // Remove this business's previous seed. Bookings first: they reference
    // customers, services and staff of the same tenant.
    foreach (Database::query('SELECT `id` FROM `tenants` WHERE `slug` = ?', [DEMO_SLUG]) as $row) {
        Database::execute('DELETE FROM `bookings` WHERE `tenant_id` = ?', [$row['id']]);
        Database::execute('DELETE FROM `tenants` WHERE `id` = ?', [$row['id']]);
    }
    Database::execute(
        "DELETE FROM `auth_emails` WHERE `user_type` = 'business_user' AND `email` = ?",
        [DEMO_OWNER_EMAIL]
    );
    Database::execute('DELETE FROM `business_users` WHERE `email` = ?', [DEMO_OWNER_EMAIL]);

    $tenantId = Ulid::generate();
    Database::execute(
        "INSERT INTO `tenants` (`id`, `name`, `slug`, `email`, `phone`, `status`, `timezone`, `locale`, `currency`,
                                `date_format`, `number_format`, `time_format`, `week_start`, `booking_pattern`,
                                `require_phone`, `requires_consent`, `consent_text`,
                                `slot_duration_minutes`, `buffer_minutes`, `min_advance_hours`, `max_advance_days`,
                                `cancellation_hours_before`, `rescheduling_hours_before`)
         VALUES (?, ?, ?, ?, ?, 'active', ?, 'hu', 'HUF',
                 'Y. m. d.', 'space', '24h', 1, 'timeslot',
                 1, 1, ?,
                 30, 0, 2, 60,
                 24, 24)",
        [$tenantId, $config['name'], DEMO_SLUG, $config['contact']['email'], $config['contact']['phone'], DEMO_TIMEZONE, DEMO_CONSENT_TEXT]
    );

    $ownerId = Ulid::generate();
    Database::execute(
        "INSERT INTO `business_users` (`id`, `tenant_id`, `name`, `email`, `password_hash`, `role`) VALUES (?, ?, ?, ?, ?, 'owner')",
        [$ownerId, $tenantId, 'Kovács Réka', DEMO_OWNER_EMAIL, $passwordHash]
    );
    Database::execute(
        "INSERT INTO `auth_emails` (`email`, `user_type`, `user_id`) VALUES (?, 'business_user', ?)",
        [DEMO_OWNER_EMAIL, $ownerId]
    );

    // Business hours from the website config (tenant level, staff_id NULL).
    foreach ($config['hours'] as $hours) {
        Database::execute(
            'INSERT INTO `availability` (`id`, `tenant_id`, `staff_id`, `day_of_week`, `start_time`, `end_time`, `is_available`) VALUES (?, ?, NULL, ?, ?, ?, 1)',
            [Ulid::generate(), $tenantId, DAY_INDEX[$hours['day']], $hours['open'], $hours['close']]
        );
    }

    $serviceIds = [];
    foreach ($config['services'] as $sort => $service) {
        $serviceIds[$service['name']] = Ulid::generate();
        Database::execute(
            'INSERT INTO `services` (`id`, `tenant_id`, `name`, `description`, `duration_minutes`, `price`, `color`, `sort_order`, `is_active`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)',
            [$serviceIds[$service['name']], $tenantId, $service['name'], $service['description'], $service['duration_minutes'], $service['price'], $serviceColors[$sort % count($serviceColors)], $sort]
        );
    }

    $staffIds = [];
    $sort = 0;
    foreach ($config['team'] as $member) {
        $plan = $staffPlan[$member['name']];
        $staffId = Ulid::generate();
        $staffIds[$member['name']] = $staffId;
        Database::execute(
            'INSERT INTO `staff` (`id`, `tenant_id`, `name`, `email`, `title`, `bio`, `sort_order`, `is_active`) VALUES (?, ?, ?, ?, ?, ?, ?, 1)',
            [$staffId, $tenantId, $member['name'], $plan['email'], $member['title'], $member['bio'], $sort++]
        );
        foreach ($plan['hours'] as [$day, $start, $end]) {
            Database::execute(
                'INSERT INTO `availability` (`id`, `tenant_id`, `staff_id`, `day_of_week`, `start_time`, `end_time`, `is_available`) VALUES (?, ?, ?, ?, ?, ?, 1)',
                [Ulid::generate(), $tenantId, $staffId, $day, $start, $end]
            );
        }
        foreach ($plan['services'] as $serviceName) {
            Database::execute('INSERT INTO `service_staff` (`service_id`, `staff_id`) VALUES (?, ?)', [$serviceIds[$serviceName], $staffId]);
        }
    }

    $customers = [];
    foreach ($customerNames as $index => $name) {
        $customers[] = [
            'id' => Ulid::generate(),
            'name' => $name,
            'email' => sprintf('vendeg%02d@szalon-minta.example', $index + 1),
            'phone' => sprintf('+36 30 000 %04d', 101 + $index),
        ];
    }
    foreach ($customers as $customer) {
        Database::execute(
            'INSERT INTO `customers` (`id`, `tenant_id`, `name`, `email`, `phone`, `booking_count`) VALUES (?, ?, ?, ?, ?, 0)',
            [$customer['id'], $tenantId, $customer['name'], $customer['email'], $customer['phone']]
        );
    }

    $used = [];
    $now = new DateTimeImmutable('now', $today->getTimezone());
    foreach ($bookingPlan as $i => [$offset, $time, $staffName, $serviceName, $customerIndex]) {
        $workDays = array_column($staffPlan[$staffName]['hours'], 0);
        $day = $today->modify(sprintf('%+d days', $offset));
        while (!in_array((int) $day->format('N') - 1, $workDays, true) || isset($used[$staffName][$day->format('Y-m-d')])) {
            $day = $day->modify('+1 day');
        }
        $used[$staffName][$day->format('Y-m-d')] = true;

        [$hour, $minute] = array_map('intval', explode(':', $time));
        $start = $day->setTime($hour, $minute);
        $end = $start->modify('+' . $configServices[$serviceName]['duration_minutes'] . ' minutes');
        $status = match (true) {
            $start < $now => $i === 1 ? 'no_show' : 'completed',
            $i === 5 => 'pending',
            $i === 8 => 'cancelled',
            default => 'confirmed',
        };
        $customer = $customers[$customerIndex];
        Database::execute(
            "INSERT INTO `bookings` (`id`, `tenant_id`, `service_id`, `staff_id`, `customer_id`,
                                     `start_datetime`, `end_datetime`, `status`, `booking_pattern`, `source`, `customer_timezone`,
                                     `consent_given_at`, `consent_text_shown`,
                                     `customer_name_snapshot`, `customer_email_snapshot`, `customer_phone_snapshot`,
                                     `price_total`, `price_currency`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'timeslot', 'web', ?, ?, ?, ?, ?, ?, ?, 'HUF')",
            [
                Ulid::generate(), $tenantId, $serviceIds[$serviceName], $staffIds[$staffName], $customer['id'],
                $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'), $status, DEMO_TIMEZONE,
                gmdate('Y-m-d H:i:s'), DEMO_CONSENT_TEXT,
                $customer['name'], $customer['email'], $customer['phone'],
                $configServices[$serviceName]['price'],
            ]
        );
        Database::execute(
            'UPDATE `customers` SET `booking_count` = `booking_count` + 1 WHERE `id` = ? AND `tenant_id` = ?',
            [$customer['id'], $tenantId]
        );
        $bookingCount++;
    }

    // Settings through the application layer, as the owner would save them.
    $owner = (new PrincipalResolver())->resolve(
        'business_user',
        $ownerId,
        [$tenantId],
        ['business-settings:read', 'business-settings:manage'],
        authMode: 'session'
    );
    $settings = [
        'branding' => [
            'brand_color' => $config['colors']['brand'],
            'booking_page_heading' => 'Időpontfoglalás – ' . $config['name'],
            'booking_page_description' => $config['slogan'] . ' Válassza ki a szolgáltatást és a munkatársat, a rendszer csak a valóban szabad időpontokat mutatja.',
        ],
        'embed' => [
            'embed_button_label' => 'Időpontfoglalás',
            'allowed_embed_domains' => $embedDomain,
        ],
    ];
    foreach ($settings as $section => $changes) {
        $current = SettingsService::read($owner, $tenantId, $section);
        SettingsService::update(
            $owner,
            ['business_id' => $tenantId, 'expected_version' => $current['version'], 'changes' => $changes],
            $section
        );
    }

    $uploadDirectory = dirname(__DIR__) . '/public/uploads/' . DEMO_SLUG;
    if (!is_dir($uploadDirectory)) {
        mkdir($uploadDirectory, 0755, true);
    }
});

// Absolute links come only from APP_URL (docs/DEPLOY-NOTES.md). The development
// fallback matches scripts/seed-dev.php when APP_URL is missing from .env.
$baseUrl = rtrim($_ENV['APP_URL'] ?? '', '/');
if ($baseUrl === '') {
    $baseUrl = 'http://localhost:' . ($_ENV['APP_PORT'] ?? '8080');
    fwrite(STDOUT, "Note: APP_URL is not set in .env; using {$baseUrl}.\n");
}
$bookingUrl = $baseUrl . '/book/' . DEMO_SLUG;

fwrite(STDOUT, sprintf(
    "Seeded %s: %d services, %d staff members, %d customers, %d bookings.\n",
    $config['name'],
    count($config['services']),
    count($config['team']),
    count($customerNames),
    $bookingCount
));
fwrite(STDOUT, 'Slug:          ' . DEMO_SLUG . "\n");
fwrite(STDOUT, "Booking page:  {$bookingUrl}\n");
fwrite(STDOUT, "Admin login:   {$baseUrl}/admin/login  " . DEMO_OWNER_EMAIL . ' / ' . DEMO_PASSWORD . "\n");
fwrite(STDOUT, "Embed domain:  {$embedDomain}\n");
if ($config['booking_url'] !== $bookingUrl) {
    fwrite(STDOUT, "Warning: booking_url in " . DEMO_CONFIG . " is {$config['booking_url']}, expected {$bookingUrl}.\n");
}
