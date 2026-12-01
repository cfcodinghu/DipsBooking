<?php

declare(strict_types=1);

/**
 * Magyar fordítás: telepítő varázsló.
 */
return [
    // ── Flash Messages ──
    'flash' => [
        'db_connected'        => 'Az adatbázis csatlakoztatva. MySQL :version. Létrehozott táblák: :count.',
        'db_connected_existing' => 'Az adatbázis csatlakoztatva. MySQL :version. Minden tábla létezik már.',
        'email_skipped'       => 'Az e-mail-beállítást kihagyta. Később a Beállítások között megadhatja.',
        'email_saved'         => 'Az e-mail-beállítást mentettük.',
        'operator_created'    => 'Az üzemeltetői fiók létrejött.',
        'install_complete'    => 'A telepítés befejeződött.',
        'migration_failed'    => 'A migráció sikertelen: :error',
        'reconnected_keep'    => 'Újracsatlakoztunk a meglévő adatbázishoz. Az adatai sértetlenek.',
        'db_refreshed'        => 'Az adatbázist újra létrehoztuk. MySQL :version. Létrehozott táblák: :count.',
        'passwords_mismatch'  => 'A jelszavak nem egyeznek.',
        'refresh_confirm_required' => 'Kérjük, erősítse meg, hogy tudomásul veszi: ez minden meglévő adatot töröl.',
    ],

    // ── Database Errors ──
    'db_errors' => [
        'access_denied'       => 'Hozzáférés megtagadva. Ellenőrizze a felhasználónevet és a jelszót.',
        'unknown_database'    => 'Az adatbázis nem található. Először hozza létre, majd próbálja újra.',
        'connection_refused'  => 'A kapcsolat elutasítva. Fut a MySQL a megadott kiszolgálón és porton?',
        'socket_not_found'    => 'A MySQL socket nem található. Kiszolgálóként a localhost helyett próbálja a 127.0.0.1 címet.',
        'timed_out'           => 'A kapcsolat időtúllépés miatt megszakadt. Ellenőrizze a kiszolgáló címét és a portot.',
        'generic'             => 'Adatbázishiba: :message',
    ],

    // ── System Checks ──
    'checks' => [
        'php_version'         => 'PHP-verzió',
        'php_ok'              => 'PHP :version',
        'php_fail'            => 'PHP 8.3+ szükséges. Jelenlegi: :version',
        'pdo_mysql'           => 'PDO MySQL bővítmény',
        'curl'                => 'cURL bővítmény',
        'mbstring'            => 'mbstring bővítmény',
        'json'                => 'JSON bővítmény',
        'fileinfo'            => 'Fileinfo bővítmény',
        'openssl'             => 'OpenSSL bővítmény',
        'gd'                  => 'GD bővítmény',
        'sodium'              => 'Sodium bővítmény',
        'zip'                 => 'Zip bővítmény',
        'loaded'              => 'Betöltve',
        'enable_ext'          => 'Engedélyezze a(z) :ext bővítményt a php.ini fájlban',
        'storage_logs'        => 'storage/logs írható',
        'public_uploads'      => 'public/uploads írható',
        'writable'            => 'Írható',
        'chmod'               => 'chmod 755 :path',
    ],

    // ── Wizard Template ──
    'wizard' => [
        'page_title'             => 'Telepítés · :app_name',
        'meta_description'       => ':app_name telepítő varázsló',
        'complete_page_title'    => 'A telepítés befejeződött',

        // Step-bar short names (progress bar)
        'step_bar_1'             => 'Rendszer',
        'step_bar_2'             => 'Adatbázis',
        'step_bar_3'             => 'E-mail',
        'step_bar_4'             => 'Fiók',
        'step_bar_5'             => 'Első vállalkozás',
        'step_of'                => ':step. lépés / :total',
        'step_current'           => 'aktuális',
        'step_done'              => 'kész',
        'continue'               => 'Tovább',
        'back'                   => 'Vissza',

        // Step 1: System Requirements
        'step1_title'            => 'Rendszerkövetelmények',
        'step1_desc'             => 'A PHP-verzió, a bővítmények és a könyvtárjogosultságok ellenőrzése.',

        // Step 2: Database
        'step2_title'            => 'Adatbázis beállítása',
        'step2_desc'             => 'Adja meg MySQL-hozzáférési adatait. A varázsló ellenőrzi a kapcsolatot, és létrehozza a szükséges táblákat. Ha az adatbázis már tartalmaz VoxelBooking-telepítést, automatikusan újracsatlakozik.',
        'db_host'                => 'MySQL-kiszolgáló',
        'db_port'                => 'Port',
        'db_name'                => 'Adatbázis neve',
        'db_username'            => 'Felhasználónév',
        'db_password'            => 'Jelszó',
        'db_password_hint'       => 'Hagyja üresen, ha nincs jelszó.',
        'db_submit'              => 'Kapcsolat ellenőrzése és tovább',

        // Step 3: Email
        'step3_title'              => 'E-mail beállítása',
        'step3_desc'               => 'Válassza ki, hogyan küldjön e-mailt a VoxelBooking. Később a Beállítások között módosíthatja.',
        'mail_transport'           => 'Küldés módja',
        'mail_transport_smtp'      => 'SMTP (éles használat)',
        'mail_transport_resend'    => 'Resend (HTTPS API, SMTP-port nélkül)',
        'mail_transport_mailpit'   => 'Mailpit (helyi tesztelés)',
        'mail_transport_log'       => 'Naplózás fájlba (nincs küldés)',
        'mail_host'                => 'SMTP-kiszolgáló',
        'mail_port'                => 'Port',
        'mail_username'            => 'Felhasználónév',
        'mail_password'            => 'Jelszó',
        'mail_encryption'          => 'Titkosítás',
        'mail_encryption_none'     => 'Nincs',
        'resend_api_key'           => 'API-kulcs',
        'resend_api_key_hint'      => 'Resend API-kulcsa (re_ előtaggal kezdődik).',
        'mail_from_address'        => 'Feladó címe',
        'mail_from_name'           => 'Feladó neve',
        'mail_from_name_default'   => 'Foglalási rendszer',
        'mail_submit'              => 'Mentés és tovább',
        'mail_skip'                => 'Most kihagyom',

        // Step 2b: Reconnect Decision
        'reconnect_title'                  => 'Meglévő telepítést találtunk',
        'reconnect_desc'                   => 'Ez az adatbázis (MySQL :version) már tartalmaz VoxelBooking-telepítést. Hogyan szeretné folytatni?',
        'reconnect_keep_title'             => 'Meglévő adatok használata',
        'reconnect_keep_desc'              => 'Minden meglévő üzemeltető, vállalkozás, foglalás és beállítás megmarad. Új .env fájl jön létre, majd a belépési oldalra irányítjuk.',
        'reconnect_keep_btn'               => 'Meglévő adatok használata',
        'reconnect_refresh_title'          => 'Új telepítés',
        'reconnect_refresh_desc'           => 'Minden tábla törlése és újrakezdés. Minden meglévő adat (üzemeltetők, vállalkozások, foglalások, beállítások) véglegesen megsemmisül.',
        'reconnect_refresh_confirm_label'  => 'Tudomásul veszem, hogy ez minden meglévő adatot véglegesen töröl',
        'reconnect_refresh_btn'            => 'Minden adat törlése és újratelepítés',

        // Step 4: Operator
        'step4_title'            => 'Alkalmazás és adminisztrátori fiók',
        'step4_desc'             => 'Nevezze el az alkalmazást, és hozza létre a fő adminisztrátori fiókot.',
        'app_name'               => 'Alkalmazás neve',
        'app_name_hint'          => 'Megjelenik a fejlécben, az e-mailekben és a böngészőfülön. Később a Beállítások között módosíthatja.',
        'login_section_title'    => 'Adminisztrátori belépési adatok',
        'login_section_desc'     => 'Ezekkel az adatokkal léphet be az adminisztrációs felületre. Tárolja őket biztonságosan.',
        'op_name'                => 'Teljes név',
        'op_name_placeholder'    => 'pl. Admin',
        'op_email'               => 'Belépési e-mail-cím',
        'op_email_hint'          => 'Ezzel az e-mail-címmel fog belépni.',
        'op_password'            => 'Jelszó',
        'op_password_hint'       => 'Legalább 8 karakter.',
        'op_password_confirm'    => 'Jelszó megerősítése',
        'op_password_show'       => 'Jelszó megjelenítése',
        'op_password_generate'   => 'Jelszó generálása',
        'op_submit'              => 'Fiók létrehozása és tovább',

        // Step 4: Regional Defaults
        'regional_section_title' => 'Területi alapbeállítások',
        'regional_section_desc'  => 'Ezek a beállítások az egész rendszerre érvényesek, és az új vállalkozások öröklik őket.',
        'timezone'               => 'Időzóna',
        'timezone_hint'          => 'Az új vállalkozások alapértelmezett időzónája. A böngészőből automatikusan felismerjük.',
        'locale'                 => 'Alapértelmezett nyelv',
        'locale_hint'            => 'A rendszer nyelve. Az új vállalkozások ezt öröklik.',
        'currency'               => 'Alapértelmezett pénznem',
        'currency_hint'          => 'Az új vállalkozások alapértelmezett pénzneme.',
        'date_format'            => 'Dátum írásmódja',
        'number_format'          => 'Számok írásmódja',
        'time_format'            => 'Időformátum',
        'time_format_12h'        => '12 órás (2:30 PM)',
        'time_format_24h'        => '24 órás (14:30)',
        'week_start'             => 'A hét első napja',

        // Step 5: First Business
        'step5_title'            => 'Az első vállalkozás létrehozása',
        'step5_desc'             => 'Állítsa be az első foglalási oldalt. Később további vállalkozásokat is létrehozhat.',
        'tenant_name'            => 'Vállalkozás neve',
        'tenant_name_placeholder' => 'pl. Bella Szalon',
        'tenant_pattern'         => 'Foglalási minta',
        'pattern_timeslot'       => 'Időpontok',
        'pattern_timeslot_desc'  => 'Szalon, terapeuta, magántanár',
        'pattern_resource'       => 'Erőforrások',
        'pattern_resource_desc'  => 'Panzió, szálloda, tárgyaló',
        'pattern_capacity'       => 'Létszám',
        'pattern_capacity_desc'  => 'Étterem, szabadulószoba',
        'pattern_event'          => 'Események',
        'pattern_event_desc'     => 'Jóga, főzőtanfolyam',
        'tenant_email'           => 'Vállalkozás e-mail-címe',
        'tenant_brand_color'     => 'Arculati szín',
        'tenant_submit'          => 'Vállalkozás létrehozása és befejezés',
        'tenant_skip'            => 'Ezt az irányítópulton végzem el',

        // UI controls
        'toggle_theme'           => 'Sötét mód váltása',
        'copy_url'               => 'URL másolása',

        // Complete step
        'complete_title'         => 'A telepítés befejeződött',
        'ready_message'          => 'A(z) :app_name készen áll a foglalások fogadására.',
        'go_to_dashboard'        => 'Tovább az irányítópultra',
        'version_label'          => 'v:version',
    ],
];
