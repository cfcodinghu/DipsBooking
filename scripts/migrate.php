<?php

declare(strict_types=1);

/**
 * Run pending database migrations from the command line (`make migrate`).
 *
 * Uses the same Migrator as the installer and Admin → Updates, against the
 * database configured in .env. Forward-only, like the upstream Migrator.
 *
 * Usage: php scripts/migrate.php
 */

$basePath = dirname(__DIR__);
require_once $basePath . '/vendor/autoload.php';

if (!is_file($basePath . '/.env')) {
    fwrite(STDERR, "No .env file. Copy .env.example to .env first (make up does this).\n");
    exit(1);
}
\App\Engine\EnvLoader::load($basePath . '/.env');
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'UTC');
\App\Engine\Logger::init($basePath . '/storage');

$migrator = new \App\Engine\Migrator($basePath . '/app/Migrations');
$before = $migrator->getCurrentVersion();
$count = $migrator->migrate();

fwrite(STDOUT, sprintf(
    "Applied %d migration(s). Schema version %d -> %d.\n",
    $count,
    $before,
    $migrator->getCurrentVersion()
));
