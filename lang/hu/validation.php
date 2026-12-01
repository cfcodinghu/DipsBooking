<?php

declare(strict_types=1);

/**
 * Magyar fordítás: validációs üzenetek.
 *
 * Helyettesítések: :field → mező neve, :param → a szabály paramétere.
 */
return [
    'required'   => 'A(z) :field megadása kötelező.',
    'string'     => 'A(z) :field mezőnek szövegnek kell lennie.',
    'email'      => 'A(z) :field mezőben érvényes e-mail-címet adjon meg.',
    'integer'    => 'A(z) :field mezőnek egész számnak kell lennie.',
    'min'        => 'A(z) :field legalább :param karakter legyen.',
    'max'        => 'A(z) :field legfeljebb :param lehet.',
    'max_length' => 'A(z) :field legfeljebb :param karakter lehet.',
    'in'         => 'A(z) :field értéke a következők egyike lehet: :param.',
    'date'       => 'A(z) :field mezőben érvényes dátumot adjon meg.',
    'url'        => 'A(z) :field mezőben érvényes URL-t adjon meg.',
    'numeric'    => 'A(z) :field mezőnek számnak kell lennie.',
    'unique'     => 'A(z) :field már foglalt.',
    'confirmed'  => 'A(z) :field megerősítése nem egyezik.',
    'phone'      => 'A(z) :field mezőben érvényes telefonszámot adjon meg.',
    'slug'       => 'A(z) :field csak kisbetűket, számokat és kötőjelet tartalmazhat.',
    'hex_color'  => 'A(z) :field mezőben érvényes hexadecimális színkódot adjon meg.',
    'timezone'   => 'A(z) :field mezőben érvényes időzónát adjon meg.',
    'file'       => 'A(z) :field mezőbe fájlt kell feltölteni.',
    'image'      => 'A(z) :field mezőbe képet kell feltölteni.',
    'max_size'   => 'A(z) :field legfeljebb :param KB méretű lehet.',

    // ── Translated Attribute Labels ──
    // Used by Validator to produce human-readable field names.
    'attributes' => [
        'name'                 => 'Név',
        'email'                => 'E-mail-cím',
        'password'             => 'Jelszó',
        'password_confirmation' => 'Jelszó megerősítése',
        'current_password'     => 'Jelenlegi jelszó',
        'new_password'         => 'Új jelszó',
        'confirm_password'     => 'Jelszó megerősítése',
        'phone'                => 'Telefonszám',
        'notes'                => 'Megjegyzés',
        'date'                 => 'Dátum',
        'time'                 => 'Időpont',
        'timezone'             => 'Időzóna',
        'app_name'             => 'Alkalmazás neve',
        'app_url'              => 'Alkalmazás URL-je',
        'slug'                 => 'Rövid azonosító (slug)',
        'brand_color'          => 'Arculati szín',
        'booking_pattern'      => 'Foglalási minta',
        'db_host'              => 'Adatbázis-kiszolgáló',
        'db_port'              => 'Adatbázis-port',
        'db_database'          => 'Adatbázis neve',
        'db_username'          => 'Adatbázis-felhasználónév',
        'db_password'          => 'Adatbázis-jelszó',
        'mail_host'            => 'Levelezőkiszolgáló',
        'mail_port'            => 'Levelezőport',
        'mail_password'        => 'Levelezési jelszó',
        'resend_api_key'       => 'Resend API-kulcs',
        'mail_from_address'    => 'Feladó címe',
        'mail_from_name'       => 'Feladó neve',
        'smtp_host'            => 'SMTP-kiszolgáló',
        'smtp_port'            => 'SMTP-port',
        'smtp_username'        => 'SMTP-felhasználónév',
        'smtp_password'        => 'SMTP-jelszó',
        'smtp_encryption'      => 'SMTP-titkosítás',
        'mail_transport'       => 'Levélküldés módja',
        'date_format'          => 'Dátumformátum',
    ],
];
