<?php

declare(strict_types=1);

/**
 * Magyar fordítás: e-mailek tárgya és tartalma.
 */
return [
    'booking_confirmation' => [
        'subject'  => 'Foglalás visszaigazolva – :service, :date',
        'heading'  => 'Foglalás visszaigazolva',
        'greeting' => 'Kedves :name!',
        'body'     => 'Foglalását visszaigazoltuk.',
        'details'  => 'A foglalás részletei',
        'footer'   => 'Ha módosítani szeretne, kérjük, vegye fel velünk a kapcsolatot.',
    ],

    'booking_reminder' => [
        'subject'  => 'Emlékeztető: :service holnap :time órakor',
        'heading'  => 'Időpont-emlékeztető',
        'greeting' => 'Kedves :name!',
        'body'     => 'Emlékeztetjük közelgő időpontjára.',
        'footer'   => 'Ha módosítani szeretne, kérjük, vegye fel velünk a kapcsolatot.',
    ],

    'operator_notification' => [
        'subject' => 'Új foglalás: :service – :customer',
        'body'    => 'Új foglalás érkezett.',
    ],

    'operator_cancellation' => [
        'subject' => 'Foglalás lemondva: :service – :customer',
        'body'    => 'Egy foglalást lemondtak.',
    ],

    'privacy_acknowledgment' => [
        'subject'  => 'Adatkezelési kérelmét megkaptuk',
        'greeting' => 'Kedves :name!',
        'body'     => 'Adatkezelési kérelmét megkaptuk, és 30 napon belül teljesítjük.',
    ],

    'deletion_completed' => [
        'subject' => 'Adatait töröltük',
        'body'    => 'Személyes adatait eltávolítottuk rendszereinkből.',
    ],

    'export_acknowledgment' => [
        'subject' => 'Adatexport – :tenant',
        'title'   => 'Az adatexport elkészült',
        'body'    => 'Személyes adatait exportáltuk a(z) :tenant rendszeréből. Az exportfájlt a munkamenet során letöltötte az eszközére.',
        'footer'  => 'Ha nem Ön kérte ezt az exportot, kérjük, forduljon közvetlenül a vállalkozáshoz.',
    ],

    'deletion_acknowledgment' => [
        'subject' => 'Törlési kérelem beérkezett · :tenant',
        'title'   => 'Törlési kérelem beérkezett',
        'body'    => 'Adattörlési kérelmét továbbítottuk a(z) :tenant részére. A vállalkozás az adatvédelmi előírásoknak megfelelően megvizsgálja és teljesíti a kérelmet.',
        'footer'  => 'A GDPR alapján a vállalkozásnak 30 napon belül válaszolnia kell. A kérelem megerősítése után személyes adatait anonimizáljuk.',
    ],

    'operator_deletion' => [
        'subject'          => 'Új törlési kérelem · :customer',
        'title'            => 'Új törlési kérelem',
        'body'             => 'Egy ügyfél adatainak törlését kérte.',
        'detail_customer'  => 'Ügyfél:',
        'detail_email'     => 'E-mail:',
        'detail_hashed'    => '(hash-elve)',
        'detail_tenant'    => 'Vállalkozás:',
        'footer'           => 'A kérelem feldolgozásához jelentkezzen be a(z) :app_name felületére, és nyissa meg a Törlési sort.',
    ],

    'business_user_welcome' => [
        'subject'           => 'Meghívást kapott a(z) :tenant kezelésére',
        'title'             => 'Meghívást kapott',
        'greeting'          => 'Kedves :name!',
        'body'              => 'Fiókot hoztunk létre Önnek a(z) :tenant foglalásainak kezeléséhez.',
        'detail_email'      => 'E-mail',
        'detail_password'   => 'Ideiglenes jelszó',
        'detail_login_url'  => 'Belépési cím',
        'cta_label'         => 'Belépés: :tenant',
        'change_password'   => 'Első belépés után változtassa meg a jelszavát.',
        'booking_page_hint' => 'Foglalási oldala itt érhető el:',
        'footer'            => 'Küldte: :app_name, a(z) :tenant nevében.',
    ],

    'waitlist_confirmation' => [
        'subject'  => 'Várólistán · :event',
        'heading'  => 'Felkerült a várólistára',
        'greeting' => 'Kedves :name!',
        'body'     => 'Az esemény jelenleg megtelt, de felvettük a várólistára. Értesítjük, ha felszabadul egy hely.',
        'footer'   => 'Ha kérdése van, kérjük, vegye fel velünk a kapcsolatot.',
    ],

    'cancellation' => [
        'subject'    => 'Foglalás lemondva · :business',
        'heading'    => 'Foglalás lemondva',
        'greeting'   => 'Kedves :name!',
        'body'       => 'Foglalását kérésének megfelelően lemondtuk.',
        'footer'     => 'Ha tévedésből történt, bármikor foglalhat újra.',
        'book_again' => 'Új foglalás',
    ],

    'approval_request' => [
        'subject'  => 'Foglalási kérelmét megkaptuk · :business',
        'heading'  => 'Kérelem beérkezett',
        'greeting' => 'Kedves :name!',
        'body'     => 'Foglalása jóváhagyásra vár. Értesítjük, amint visszaigazoltuk.',
        'footer'   => 'Ha kérdése van, kérjük, vegye fel velünk a kapcsolatot.',
    ],

    'approval_confirmed' => [
        'subject'  => 'Foglalását jóváhagytuk · :business',
        'heading'  => 'Foglalás jóváhagyva',
        'greeting' => 'Kedves :name!',
        'body'     => 'Foglalását jóváhagytuk, így az most már visszaigazolt.',
        'footer'   => 'Ha módosítani szeretne, kérjük, vegye fel velünk a kapcsolatot.',
    ],

    'reschedule_confirmation' => [
        'subject'  => 'Foglalás áthelyezve · :business',
        'heading'  => 'Foglalás áthelyezve',
        'greeting' => 'Kedves :name!',
        'body'     => 'Foglalását új időpontra helyeztük át.',
        'footer'   => 'Ha további módosításra van szüksége, kérjük, vegye fel velünk a kapcsolatot.',
    ],

    'test' => [
        'subject' => ':app_name · SMTP-teszt',
        'title'   => 'Az SMTP-beállítás működik',
        'body'    => 'Ez a teszt e-mail igazolja, hogy az SMTP-beállítások megfelelően működnek.',
    ],

    'common' => [
        'date'       => 'Dátum',
        'time'       => 'Időpont',
        'service'    => 'Szolgáltatás',
        'staff'      => 'Munkatárs',
        'room'       => 'Szoba',
        'check_in'   => 'Érkezés',
        'check_out'  => 'Távozás',
        'guests'     => 'Vendégek',
        'total'      => 'Összesen',
        'regards'        => 'Üdvözlettel:',
        'customer'       => 'Ügyfél',
        'manage_booking' => 'Foglalás megtekintése vagy módosítása',
        'powered_by'     => 'Működteti: :app_name',
    ],
];
