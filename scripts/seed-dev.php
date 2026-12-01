<?php

declare(strict_types=1);

/**
 * Local development seed (`make seed`).
 *
 * Creates two fictional timeslot businesses, "Teszt Vállalkozás A" and
 * "Teszt Vállalkozás B". Each gets an owner and a manager login, one bookable
 * staff member, 3 services, 10 customers and 20 bookings spread over the
 * past and the coming two weeks.
 *
 * The seed is repeatable. It deletes and recreates only its own two businesses
 * (matched by slug) and their logins. On a fresh database it also applies the
 * migrations, writes the settings the installer would write, and creates an
 * operator account. Existing settings and other businesses are left alone.
 *
 * Booking times are venue wall-clock times in Europe/Budapest, following the
 * VenueDateTime model (see CLAUDE.md).
 *
 * Refuses to run unless APP_ENV=local. All data is fictional.
 *
 * Usage: php scripts/seed-dev.php
 */

use App\Engine\Database;
use App\Engine\Migrator;
use App\Engine\Ulid;
use App\Engine\Version;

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

const SEED_PASSWORD = 'DipsTeszt2026';
const OPERATOR_EMAIL = 'admin@dipsbooking.test';
const VENUE_TIMEZONE = 'Europe/Budapest';
const CONSENT_TEXT = 'Hozzájárulok, hogy személyes adataimat a foglalás teljesítéséhez kezeljék.';

$migrator = new Migrator($basePath . '/app/Migrations');
$applied = $migrator->migrate();
fwrite(STDOUT, "Migrations: {$applied} applied, schema version {$migrator->getCurrentVersion()}.\n");

$passwordHash = password_hash(SEED_PASSWORD, PASSWORD_BCRYPT);

// ── Installation settings: write only what is missing ─────────────────────
$installSettings = [
    'app_name' => $_ENV['APP_NAME'] ?? 'DipsBooking',
    'operator_email' => OPERATOR_EMAIL,
    'timezone' => VENUE_TIMEZONE,
    'default_timezone' => VENUE_TIMEZONE,
    'default_locale' => 'hu',
    'default_currency' => 'HUF',
    'date_format' => 'Y. m. d.',
    'number_format' => 'space',
    'time_format' => '24h',
    'week_start' => '1',
    'cron_secret' => bin2hex(random_bytes(32)),
    'version' => Version::get(),
    'installed_at' => gmdate('Y-m-d H:i:s'),
];
foreach ($installSettings as $key => $value) {
    $exists = Database::query('SELECT 1 FROM `settings` WHERE `key` = ?', [$key]);
    if ($exists === []) {
        Database::upsertSetting($key, $value);
    }
}
// The development install is Hungarian: force the default locale even when an
// earlier install or seed already wrote another value (APP_ENV=local only).
Database::upsertSetting('default_locale', 'hu');

// ── Operator ──────────────────────────────────────────────────────────────
if (Database::query('SELECT 1 FROM `auth_emails` WHERE `email` = ?', [OPERATOR_EMAIL]) === []) {
    $operatorId = Ulid::generate();
    Database::execute(
        'INSERT INTO `operators` (`id`, `name`, `email`, `password_hash`) VALUES (?, ?, ?, ?)',
        [$operatorId, 'Fejlesztői Operátor', OPERATOR_EMAIL, $passwordHash]
    );
    Database::execute(
        "INSERT INTO `auth_emails` (`email`, `user_type`, `user_id`) VALUES (?, 'operator', ?)",
        [OPERATOR_EMAIL, $operatorId]
    );
}

// ── Businesses ────────────────────────────────────────────────────────────
$businesses = [
    'A' => [
        'slug' => 'teszt-a',
        'name' => 'Teszt Vállalkozás A',
        'brand_color' => '#2563EB',
        'staff' => 'Kiss Anna',
        'services' => [
            ['Hajvágás', 'Mosás, vágás és szárítás.', 45, 8500, '#2563EB'],
            ['Hajfestés', 'Teljes festés, tanácsadással.', 90, 18000, '#7C3AED'],
            ['Konzultáció', 'Rövid egyeztetés az igényekről.', 30, 4000, '#059669'],
        ],
        'customers' => [
            'Nagy Péter', 'Szabó Eszter', 'Tóth Gábor', 'Horváth Réka', 'Varga Dániel',
            'Kovács Júlia', 'Molnár Bence', 'Farkas Zsófia', 'Balogh Máté', 'Papp Lilla',
        ],
    ],
    'B' => [
        'slug' => 'teszt-b',
        'name' => 'Teszt Vállalkozás B',
        'brand_color' => '#047857',
        'staff' => 'Fekete Márton',
        'services' => [
            ['Svédmasszázs', '60 perces teljes test masszázs.', 60, 16000, '#047857'],
            ['Arckezelés', 'Tisztító és hidratáló kezelés.', 75, 14000, '#DB2777'],
            ['Manikűr', 'Klasszikus manikűr lakkozással.', 45, 7500, '#D97706'],
        ],
        'customers' => [
            'Takács Áron', 'Juhász Nóra', 'Lakatos Bálint', 'Mészáros Dóra', 'Oláh Kristóf',
            'Simon Petra', 'Rácz Levente', 'Fehér Vivien', 'Szilágyi Ádám', 'Török Hanna',
        ],
    ],
];

$timezone = new DateTimeZone(VENUE_TIMEZONE);
$today = new DateTimeImmutable('today', $timezone);
$accounts = [];

foreach ($businesses as $letter => $business) {
    $slug = $business['slug'];
    $lower = strtolower($letter);
    $ownerEmail = "tulajdonos@teszt-{$lower}.test";
    $managerEmail = "menedzser@teszt-{$lower}.test";

    Database::transaction(static function () use ($business, $slug, $ownerEmail, $managerEmail, $passwordHash, $today, $lower): void {
        // Remove this business's previous seed. Bookings go first: they
        // reference customers, services and staff of the same tenant.
        $previous = Database::query('SELECT `id` FROM `tenants` WHERE `slug` = ?', [$slug]);
        foreach ($previous as $row) {
            Database::execute('DELETE FROM `bookings` WHERE `tenant_id` = ?', [$row['id']]);
            Database::execute('DELETE FROM `tenants` WHERE `id` = ?', [$row['id']]);
        }
        Database::execute(
            "DELETE FROM `auth_emails` WHERE `user_type` = 'business_user' AND `email` IN (?, ?)",
            [$ownerEmail, $managerEmail]
        );
        Database::execute('DELETE FROM `business_users` WHERE `email` IN (?, ?)', [$ownerEmail, $managerEmail]);

        $tenantId = Ulid::generate();
        Database::execute(
            "INSERT INTO `tenants` (`id`, `name`, `slug`, `email`, `status`, `timezone`, `locale`, `currency`,
                                    `date_format`, `number_format`, `time_format`, `week_start`,
                                    `brand_color`, `booking_pattern`,
                                    `require_phone`, `requires_consent`, `consent_text`,
                                    `slot_duration_minutes`, `buffer_minutes`, `min_advance_hours`, `max_advance_days`)
             VALUES (?, ?, ?, ?, 'active', ?, 'hu', 'HUF',
                     'Y. m. d.', 'space', '24h', 1,
                     ?, 'timeslot',
                     0, 1, ?,
                     30, 0, 1, 90)",
            [$tenantId, $business['name'], $slug, "info@teszt-{$lower}.test", VENUE_TIMEZONE, $business['brand_color'], CONSENT_TEXT]
        );

        // Logins: owner and manager (business_users roles: owner, manager).
        foreach ([[$ownerEmail, 'owner', 'Tulajdonos ' . strtoupper($lower)], [$managerEmail, 'manager', 'Menedzser ' . strtoupper($lower)]] as [$email, $role, $name]) {
            $userId = Ulid::generate();
            Database::execute(
                'INSERT INTO `business_users` (`id`, `tenant_id`, `name`, `email`, `password_hash`, `role`) VALUES (?, ?, ?, ?, ?, ?)',
                [$userId, $tenantId, $name, $email, $passwordHash, $role]
            );
            Database::execute(
                "INSERT INTO `auth_emails` (`email`, `user_type`, `user_id`) VALUES (?, 'business_user', ?)",
                [$email, $userId]
            );
        }

        // Bookable staff member (staff records have no login in VoxelBooking).
        $staffId = Ulid::generate();
        Database::execute(
            'INSERT INTO `staff` (`id`, `tenant_id`, `name`, `email`, `title`, `sort_order`, `is_active`) VALUES (?, ?, ?, ?, ?, 0, 1)',
            [$staffId, $tenantId, $business['staff'], "munkatars@teszt-{$lower}.test", 'Munkatárs']
        );

        // Working hours Mon–Fri 09:00–17:00 (day_of_week 0 = Monday), business and staff level.
        foreach ([null, $staffId] as $availabilityStaff) {
            for ($day = 0; $day <= 4; $day++) {
                Database::execute(
                    'INSERT INTO `availability` (`id`, `tenant_id`, `staff_id`, `day_of_week`, `start_time`, `end_time`, `is_available`) VALUES (?, ?, ?, ?, ?, ?, 1)',
                    [Ulid::generate(), $tenantId, $availabilityStaff, $day, '09:00', '17:00']
                );
            }
        }

        $services = [];
        foreach ($business['services'] as $sort => [$name, $description, $duration, $price, $color]) {
            $serviceId = Ulid::generate();
            Database::execute(
                'INSERT INTO `services` (`id`, `tenant_id`, `name`, `description`, `duration_minutes`, `price`, `color`, `sort_order`, `is_active`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)',
                [$serviceId, $tenantId, $name, $description, $duration, $price, $color, $sort]
            );
            Database::execute('INSERT INTO `service_staff` (`service_id`, `staff_id`) VALUES (?, ?)', [$serviceId, $staffId]);
            $services[] = ['id' => $serviceId, 'duration' => $duration, 'price' => $price];
        }

        $customers = [];
        foreach ($business['customers'] as $index => $name) {
            $customers[] = [
                'id' => Ulid::generate(),
                'name' => $name,
                'email' => sprintf('ugyfel%02d@teszt-%s.example', $index + 1, $lower),
                'phone' => sprintf('+36 30 000 %04d', $index + 1),
            ];
        }
        foreach ($customers as $customer) {
            Database::execute(
                'INSERT INTO `customers` (`id`, `tenant_id`, `name`, `email`, `phone`, `booking_count`) VALUES (?, ?, ?, ?, ?, 2)',
                [$customer['id'], $tenantId, $customer['name'], $customer['email'], $customer['phone']]
            );
        }

        // 20 bookings on 20 consecutive weekdays from two weeks ago: one per day
        // with the single staff member, so none overlap. Each customer gets two.
        $day = $today->modify('-14 days');
        for ($i = 0; $i < 20; $i++) {
            while ((int) $day->format('N') >= 6) {
                $day = $day->modify('+1 day');
            }
            $service = $services[$i % 3];
            $customer = $customers[$i % 10];
            $start = $day->setTime(9 + ($i % 4) * 2, 0);
            $end = $start->modify('+' . $service['duration'] . ' minutes');
            $isPast = $start < new DateTimeImmutable('now', $start->getTimezone());
            $status = match (true) {
                $i === 3 => 'cancelled',
                $i === 6 => 'no_show',
                $isPast => 'completed',
                $i === 18 => 'pending',
                default => 'confirmed',
            };
            Database::execute(
                "INSERT INTO `bookings` (`id`, `tenant_id`, `service_id`, `staff_id`, `customer_id`,
                                         `start_datetime`, `end_datetime`, `status`, `booking_pattern`, `source`, `customer_timezone`,
                                         `consent_given_at`, `consent_text_shown`,
                                         `customer_name_snapshot`, `customer_email_snapshot`, `customer_phone_snapshot`,
                                         `price_total`, `price_currency`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'timeslot', 'web', ?, ?, ?, ?, ?, ?, ?, 'HUF')",
                [
                    Ulid::generate(), $tenantId, $service['id'], $staffId, $customer['id'],
                    $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'), $status, VENUE_TIMEZONE,
                    gmdate('Y-m-d H:i:s'), CONSENT_TEXT,
                    $customer['name'], $customer['email'], $customer['phone'],
                    $service['price'],
                ]
            );
            $day = $day->modify('+1 day');
        }

        $uploadDirectory = dirname(__DIR__) . '/public/uploads/' . $slug;
        if (!is_dir($uploadDirectory)) {
            mkdir($uploadDirectory, 0755, true);
        }
    });

    $accounts[] = [$business['name'], 'tulajdonos (owner)', $ownerEmail];
    $accounts[] = [$business['name'], 'menedzser (manager)', $managerEmail];
}

$baseUrl = 'http://localhost:' . ($_ENV['APP_PORT'] ?? '8080');
fwrite(STDOUT, "\nSeeded 2 businesses (3 services, 1 staff member, 10 customers, 20 bookings each).\n");
fwrite(STDOUT, "Login: {$baseUrl}/admin/login   Password for every account: " . SEED_PASSWORD . "\n\n");
array_unshift($accounts, ['Operátor', 'operator', OPERATOR_EMAIL]);
foreach ($accounts as [$business, $role, $email]) {
    fwrite(STDOUT, '  ' . mb_str_pad($business, 22) . ' ' . mb_str_pad($role, 22) . ' ' . $email . "\n");
}
fwrite(STDOUT, "\nBooking pages: {$baseUrl}/book/teszt-a  {$baseUrl}/book/teszt-b\nMailpit: http://localhost:" . ($_ENV['MAILPIT_UI_PORT'] ?? '8025') . "\n");
