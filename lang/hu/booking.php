<?php

declare(strict_types=1);

/**
 * Magyar fordítás: nyilvános foglalási folyamat.
 *
 * Kulcsok: section.element
 * Helyettesítők: :name (futásidőben cserélődik)
 * Többes szám: {0} Nincs|{1} Egy|[2,*] :count elem — a magyar számnév után
 * a főnév egyes számban áll, ezért a legtöbb szöveg egyetlen alakkal is helyes.
 */
return [
    'access' => [
        'manage_description' => 'Adja meg a foglaláshoz használt e-mail-címet. E-mailben új linket küldünk a foglalás kezeléséhez.',
        'privacy_description' => 'Adja meg e-mail-címét. Biztonságos linket küldünk, amellyel áttekintheti személyes adatait és adatvédelmi beállításait.',
        'title' => 'Biztonságos link megnyitása',
        'secure_access' => 'Ügyfél-hozzáférés',
        'description' => 'Adja meg a foglaláskor használt e-mail-címet. Új linket küldünk, amellyel kezelheti a foglalást, vagy áttekintheti személyes adatait.',
        'send' => 'Biztonságos link küldése e-mailben',
        'sent_title' => 'Nézze meg e-mailjeit',
        'sent' => 'Ha az adatok egyeznek egy ügyfélrekorddal, néhány percen belül megérkezik a biztonságos link. A levélszemét mappát is ellenőrizze.',
        'verifying' => 'A biztonságos link megnyitása…',
        'expired' => 'Ez a link lejárt, vagy már nem érhető el. Új link kéréséhez adja meg a foglaláshoz használt e-mail-címet.',
        'unavailable' => 'Most nem tudunk biztonságos linket küldeni. Kérjük, próbálja újra egy perc múlva.',
        'back' => 'Vissza a foglaláshoz',
        'email_subject' => 'Biztonságos link – :business',
        'email_body' => 'A folytatáshoz használja ezt a személyes linket. Csak olyannal ossza meg, akire rábízná, hogy az Ön nevében járjon el.',
        'email_manage' => 'Foglalás kezelése',
        'email_privacy' => 'Személyes adataim áttekintése',
        'email_footer' => 'Ha nem Ön kérte ezt a linket, hagyja figyelmen kívül ezt az e-mailt. Az adatkezelési linkek egy óra, a foglalási linkek 90 nap után lejárnak.',
    ],
    // ── Step Titles ──
    'steps' => [
        'service_title'    => 'Válasszon szolgáltatást',
        'staff_title'      => 'Kihez szeretne foglalni?',
        'staff_subtitle'   => 'Válasszon munkatársat, vagy bízza ránk, és az elsőként szabad munkatársat jelöljük ki.',
        'date_title'       => 'Válasszon dátumot és időpontot',
        'time_title'       => 'Válasszon időpontot',
        'details_title'    => 'Az Ön adatai',
        'details_subtitle' => 'Néhány adat, hogy a vállalkozás gondoskodhasson a foglalásáról.',
        'confirm_title'    => 'Foglalás áttekintése',
        'confirm_subtitle' => 'Ellenőrizze a foglalást és elérhetőségeit.',
        // Resource-pattern
        'resource_title'    => 'Válasszon szobát',
        'dates_title'       => 'Válasszon dátumokat',
        'dates_subtitle'    => 'Adja meg az érkezés és a távozás napját.',
        'guests_title'      => 'Vendégek száma',
    ],

    // ── Staff ──
    'staff' => [
        'any_available' => 'Bármelyik szabad munkatárs',
    ],

    // ── Back Navigation ──
    'back' => [
        'change_service'     => '← Szolgáltatás módosítása',
        'change_staff'       => '← Munkatárs módosítása',
        'change_date'        => '← Dátum vagy időpont módosítása',
        'generic'            => '← Vissza',
        'change_guests'      => '← Vendégszám módosítása',
        'change_spots'       => '← Helyek számának módosítása',
        'edit_details'       => '← Adatok szerkesztése',
        'change_party_size'  => '← Létszám módosítása',
        'change_date_cap'    => '← Dátum módosítása',
        'change_event'       => '← Esemény módosítása',
    ],

    // ── Form Labels ──
    'form' => [
        'name_label'        => 'Név',
        'name_placeholder'  => 'Az Ön neve',
        'email_label'       => 'E-mail',
        'email_placeholder' => 'pelda@example.com',
        'phone_label'       => 'Telefon',
        'phone_placeholder' => 'Az Ön telefonszáma',
        'notes_label'       => 'Megjegyzés',
        'notes_placeholder' => 'Van különleges kérése?',
        'consent_default'   => 'Hozzájárulok személyes adataim kezeléséhez e foglalás céljából.',
        'privacy_link'      => 'Adatkezelési tájékoztató',
        'select_option'     => 'Válasszon egy lehetőséget',
        'checked_value'     => 'Igen',
    ],

    // ── Buttons ──
    'buttons' => [
        'review'           => 'Foglalás áttekintése',
        'confirm'          => 'Foglalás megerősítése',
        'book_another'     => 'Újabb foglalás',
        'add_to_calendar'  => 'Hozzáadás a Google Naptárhoz',
        'download_ics'     => 'Letöltés naptárba',
        'reschedule'       => 'Áthelyezés',
        'cancel_booking'   => 'Foglalás lemondása',
        'pick_another_time'=> 'Másik időpont választása',
        'continue'         => 'Tovább',
        'selected_time'    => 'Kiválasztva',
        'retry'            => 'Újrapróbálás',
        'view_booking'     => 'Foglalás megtekintése',
        'request'          => 'Foglalás kérése',
    ],

    // ── Confirmation ──
    'confirmed' => [
        'heading'           => 'Foglalás visszaigazolva',
        'message'           => 'A visszaigazolást elküldtük ide: :email.',
        'email_sent'        => 'A visszaigazolást elküldtük ide: :email.',
        'email_queued'      => 'A visszaigazolást ide küldjük: :email.',
        'reference_label'   => 'Azonosító',
    ],

    // ── Pending Approval ──
    'pending' => [
        'heading'           => 'Foglalás beérkezett',
        'message'           => 'A foglalást a vállalkozásnak jóvá kell hagynia. Állapotát a foglalási linken követheti.',
        'reference_label'   => 'Azonosító',
    ],

    // ── Review ──
    'review' => [
        'cancellation_policy_label' => 'Lemondási szabályok',
        'approval_hint' => 'A foglalás visszaigazolása előtt a vállalkozásnak jóvá kell hagynia a kérést.',
    ],

    // ── Summary ──
    'summary' => [
        'service_label'    => 'Szolgáltatás',
        'with_label'       => 'Munkatárs',
        'date_label'       => 'Dátum',
        'time_label'       => 'Időpont',
        'duration_label'   => 'Időtartam',
        'price_label'      => 'Ár',
        // Resource-pattern
        'resource_label'   => 'Szoba',
        'check_in_label'   => 'Érkezés',
        'check_out_label'  => 'Távozás',
        'nights_label'     => 'Éjszakák',
        'guests_label'     => 'Vendégek',
        'total_label'      => 'Összesen',
        'per_night'        => '/éj',
        // Contact details (review step)
        'contact_name'     => 'Név',
        'contact_email'    => 'E-mail',
        'contact_phone'    => 'Telefon',
    ],

    // ── Resource Pattern ──
    'resource' => [
        'summary_resource'  => 'Szoba',
        'check_in_label'    => 'Érkezés',
        'check_out_label'   => 'Távozás',
        'nights_label'      => 'Éjszakák',
        'guests_label'      => 'Vendégek',
        'total_label'       => 'Összesen',
        'per_night'         => '/éj',
        'select_check_in'   => 'Válassza ki az érkezés napját',
        'select_check_out'  => 'Most válassza ki a távozás napját',
        'amenities_label'   => 'Felszereltség',
        'capacity_label'    => 'Legfeljebb :count vendég',
        'stay_range'        => ':min–:max éjszaka',
        'max_guests_reached'         => 'Ebben a szobában legfeljebb :count vendég szállhat meg',
        'error_resource_not_found'    => 'A szoba nem található.',
        'error_invalid_date_range'    => 'A távozás napja legyen későbbi az érkezésénél.',
        'error_min_stay_violation'    => 'A tartózkodás rövidebb a minimálisnál.',
        'error_max_stay_violation'    => 'A tartózkodás hosszabb a maximálisnál.',
        'error_capacity_exceeded'     => 'Túl sok vendég ehhez a szobához.',
        'error_too_soon'              => 'Az érkezés napja túl közel van.',
        'error_too_far'               => 'Az érkezés napja túl messze van.',
        'error_date_blocked'          => 'Egy vagy több nap nem foglalható.',
        'error_already_booked'        => 'Ez a szoba ezekre a napokra már foglalt.',
        'error_invalid_check_in_day'  => 'A hét ezen napján nem lehet érkezni.',
        'error_invalid_check_out_day' => 'A hét ezen napján nem lehet távozni.',
        'select_dates'                => 'Válassza ki az új érkezési és távozási napot.',
        'stay_hint_range'             => 'Tartózkodás: :min–:max éjszaka. Először az érkezés, majd a távozás napját válassza ki.',
        'stay_hint_min'               => 'Legalább :min éjszaka. Először az érkezés, majd a távozás napját válassza ki.',
        'stay_total'                  => ':nights éjszaka · :total',
        'stay_nights'                 => ':nights éjszaka',
    ],

    // ── Empty States ──
    'empty' => [
        'no_services'       => 'Nincs elérhető szolgáltatás',
        'no_services_desc'  => 'Ez a vállalkozás még nem állított be szolgáltatást.',
        'no_availability'   => 'Ebben a hónapban nincs szabad időpont.',
        'no_times'          => 'Ezen a napon nincs szabad időpont.',
        'coming_soon'       => 'Hamarosan',
        'coming_soon_desc'  => 'Ez a foglalási minta még nem érhető el.',
        '404_title'         => 'Az oldal nem található',
        '404_desc'          => 'Ez a foglalási oldal nem létezik, vagy már nem aktív.',
        '404_help'          => 'Ha egy linken keresztül érkezett, kérjük, forduljon közvetlenül a vállalkozáshoz.',
        // Resource-pattern
        'no_resources'      => 'Nincs elérhető szoba',
        'no_resources_desc' => 'Ez a vállalkozás még nem állított be szobát.',
        'no_dates'          => 'Ebben a hónapban nincs szabad nap.',
        // Capacity-pattern
        'no_slots'          => 'Nincs elérhető idősáv',
        'no_slots_desc'     => 'Ez a vállalkozás még nem állított be idősávot.',
        'no_slots_date'     => 'Ezen a napon nincs szabad idősáv.',
        // Event-pattern
        'no_events'         => 'Nincs közelgő esemény',
        'no_events_desc'    => 'Ennek a vállalkozásnak nincs ütemezett közelgő eseménye.',
    ],

    // ── Capacity-Pattern Booking Page ──
    'capacity' => [
        'party_size_title'    => 'Létszám',
        'party_size_label'    => 'Hány fő lesz?',
        'party_size_hint'     => 'Adja meg, hányan érkeznek.',
        'guest'               => 'fő',
        'guests'              => 'fő',
        'date_title'          => 'Válasszon dátumot',
        'time_title'          => 'Válasszon időpontot',
        'spots_remaining'     => 'Még :count szabad hely',
        'slot_full'           => 'Betelt',
        'min_guests_hint'     => 'Legalább :count fő',
        'max_party_size_reached' => 'Foglalásonként legfeljebb :count fő',
    ],

    // ── Event-Pattern Booking Page ──
    'event' => [
        'events_title'        => 'Közelgő események',
        'event_detail_title'  => 'Az esemény részletei',
        'spots_title'         => 'Helyek száma',
        'spot'                => 'hely',
        'spots'               => 'hely',
        'spots_remaining'     => 'Még :count szabad hely',
        'event_full'          => 'Ez az esemény megtelt.',
        'max_spots_reached'   => 'Foglalásonként legfeljebb :count hely',
        'max_reached'         => 'Elérte a helyek maximális számát',
        'join_waitlist'       => 'Feliratkozás a várólistára',
        'loading'             => 'Események betöltése…',
        'waitlist_notice'     => 'Felvesszük a várólistára.',
        'waitlisted_title'    => 'Felkerült a várólistára',
        'waitlisted_message'  => 'Helye van a várólistán. A változásokat a foglalási linken követheti.',
        'location_label'      => 'Helyszín',
        'price_label'         => 'Ár',
        'date_label'          => 'Dátum',
        'time_label'          => 'Időpont',
        'per_person'          => '/fő',
        'minimum_spots'       => 'Foglalásonként legalább :count hely szükséges',
        'waitlist_full'       => 'Az esemény és a várólista is megtelt',
        'free'                => 'Ingyenes',
        'select_event'        => 'Válasszon eseményt…',
        'full_badge'          => 'Betelt',
        'waitlist_badge'      => 'Várólista',
        'no_upcoming'         => 'Nincs közelgő esemény, amelyre áthelyezhetné.',
        'spots_left'          => 'szabad hely',
    ],

    // ── Errors & Toasts ──
    'errors' => [
        'load_title'        => 'Próbáljuk meg újra.',
        'rate_limited'      => 'Túl sok kérés. Várjon egy kicsit, majd próbálja újra.',
        'required_phone'    => 'Kérjük, adja meg telefonszámát.',
        'invalid_email'     => 'Kérjük, érvényes e-mail-címet adjon meg.',
        'required_field'    => 'Kérjük, töltse ki ezt a mezőt.',
        'invalid_field'     => 'Kérjük, érvényes értéket adjon meg.',
        'correct_fields'    => 'A folytatás előtt ellenőrizze a kiemelt mezőket.',
        'slot_taken'        => 'Ezt az időpontot az imént lefoglalták. Kérjük, válasszon másikat.',
        'generic'           => 'Hiba történt. Kérjük, próbálja újra.',
        'connection'        => 'Kapcsolódási hiba történt. Kérjük, próbálja újra.',
        'spam_detected'     => 'Kérését nem sikerült feldolgozni. Kérjük, próbálja újra.',
        'required_name'     => 'Kérjük, adja meg nevét.',
        'required_email'    => 'Kérjük, érvényes e-mail-címet adjon meg.',
        'required_consent'  => 'A folytatáshoz el kell fogadnia a hozzájárulási nyilatkozatot.',
    ],

    // ── Common / UI ──
    'common' => [
        'dismiss' => 'Bezárás',
        'dismiss_demo' => 'Bemutató értesítés bezárása',
    ],

    // ── Timezone ──
    'timezone' => [
        'label'            => 'Időzóna',
        'same_as_business' => 'megegyezik a vállalkozáséval',
        'notice'           => 'Az időpontok az Ön időzónájában láthatók (:tz)',
        'search'           => 'Időzóna keresése…',
        'venue_time'       => 'A vállalkozás ideje · :timezone',
        'business_date'    => ':date a vállalkozás ideje szerint',
        'calendar_dates'   => 'A naptár dátumai a(z) :timezone időzónát követik.',
        'group_americas'   => 'Amerika',
        'group_europe'     => 'Európa',
        'group_asia'       => 'Ázsia és a csendes-óceáni térség',
        'group_africa'     => 'Afrika',
        'group_other'      => 'Egyéb',
    ],

    'progress' => [
        'label' => 'A foglalás állapota',
        'choose' => 'Választás',
        'event' => 'Esemény',
        'when' => 'Időpont',
        'details' => 'Adatok',
        'review' => 'Áttekintés',
    ],
    'counter' => [
        'fewer_guests' => 'Kevesebb vendég',
        'more_guests' => 'Több vendég',
        'fewer_spots' => 'Kevesebb hely',
        'more_spots' => 'Több hely',
    ],
    'object' => [
        'label' => 'Az Ön foglalása',
        'saved' => 'A foglalás részletei',
        'reservation' => 'Az Ön asztalfoglalása',
        'table_for' => 'Asztal :count főre',
        'spot_count' => ':count hely',
        'edit_choice' => 'Választás módosítása',
        'edit_when' => 'Dátum / időpont módosítása',
        'edit_details' => 'Adatok szerkesztése',
    ],
    'availability' => [
        'choose_date' => 'Szabad időpontok',
        'choose_date_hint' => 'Válasszon egy szabad napot az időpontok megtekintéséhez.',
        'loading_times' => 'Szabad időpontok ellenőrzése…',
        'times_available' => ':count szabad időpont.',
    ],
    'finder' => [
        'open' => 'Időpont keresése helyettem',
        'title' => 'Időpont keresése a következő 7 napban',
        'description' => 'Legfeljebb 3 időpontot mutatunk, naponta egyet, a következő 7 napból. A dátumok a vállalkozás időzónáját követik.',
        'time_label' => 'Kívánt kezdési idő',
        'any_time' => 'Bármikor',
        'after_time' => ':time órakor vagy később',
        'search' => 'Lehetőségek keresése',
        'searching' => 'Időpontok keresése…',
        'no_results' => 'A következő 7 napban nincs találat. Próbáljon másik kezdési időt, vagy böngésszen a későbbi dátumok között lent.',
        'results_ready' => 'A lehetséges időpontok elkészültek.',
        'choose' => 'Ezt az időpontot választom',
    ],

    // ── Duration Formatting ──
    'duration' => [
        'hours'        => 'ó',
        'minutes'      => 'perc',
        'hours_long'   => ':h ó :m perc',
        'minutes_only' => ':m perc',
    ],

    // ── Time Period Labels (slot grouping) ──
    'time_periods' => [
        'morning'   => 'Délelőtt',
        'afternoon' => 'Délután',
        'evening'   => 'Este',
    ],

    // ── API Error Messages (server-side, returned as JSON) ──
    'api' => [
        'invalid_date'        => 'A dátum paraméter kötelező (ÉÉÉÉ-HH-NN)',
        'name_email_required' => 'A név és az e-mail-cím megadása kötelező.',
        'invalid_email'       => 'Érvénytelen e-mail-cím.',
        'phone_required'      => 'A telefonszám megadása kötelező.',
        'start_time_required' => 'A kezdési idő megadása kötelező.',
        'slot_unavailable'    => 'Ezt az időpontot az imént lefoglalták.',
        'booking_failed'      => 'Hiba történt a foglalás létrehozásakor. Kérjük, próbálja újra.',
        'invalid_json'        => 'Érvénytelen kéréstörzs.',
        'spam_detected'       => 'Érvénytelen kérés.',
        'spam_retry'          => 'Kérjük, próbálja újra.',
        'max_bookings_exceeded' => 'Erre a napra elérte a foglalások maximális számát.',
        'csrf_mismatch'       => 'Érvénytelen biztonsági token. Kérjük, frissítse az oldalt, és próbálja újra.',
        // Resource-pattern
        'resource_required'     => 'Kérjük, válasszon erőforrást.',
        'check_in_required'     => 'Az érkezés napjának megadása kötelező.',
        'check_out_required'    => 'A távozás napjának megadása kötelező.',
        'guest_count_invalid'   => 'A vendégek száma legalább 1 legyen.',
        'resource_unavailable'  => 'Ez az erőforrás a kiválasztott napokon nem érhető el.',
        // Capacity-pattern
        'slot_required'         => 'Kérjük, válasszon idősávot.',
        'date_required'         => 'Kérjük, válasszon dátumot.',
        'party_size_invalid'    => 'A létszám legalább 1 legyen.',
        'party_too_small'       => 'A létszám kisebb az idősáv minimumánál.',
        'capacity_exceeded'     => 'Ehhez a létszámhoz nincs elég szabad hely.',
        // Event-pattern
        'event_required'        => 'Kérjük, válasszon eseményt.',
        'spot_count_invalid'    => 'A helyek száma legalább 1 legyen.',
        'spot_count_too_few'    => 'Foglalásonként legalább :min hely szükséges.',
        'spot_count_too_many'   => 'Foglalásonként legfeljebb :max hely foglalható.',
        'event_full'            => 'Ez az esemény megtelt.',
        'event_cancelled'       => 'Ezt az eseményt törölték.',
        'waitlist_full'         => 'Az esemény várólistája megtelt.',
        'too_soon'              => 'Ez az időpont túl közel van az online foglaláshoz. Válasszon későbbi időpontot.',
        'too_far'               => 'Ez a dátum túl messze van a foglaláshoz. Válasszon korábbi dátumot.',
        'date_unavailable'      => 'Ez a dátum nem érhető el. Válasszon másik dátumot.',
        'selection_unavailable' => 'Ez a lehetőség már nem érhető el. Válasszon másikat.',
    ],

    // ── Recovery ──
    'recovery' => [
        'slot_taken' => 'Ezt az időpontot az imént lefoglalták. Próbálja inkább ezek egyikét:',
    ],

    // ── Calendar ──
    'calendar' => [
        'unavailable' => 'nem elérhető',
        'loading' => 'Szabad napok ellenőrzése…',
        'no_dates' => 'Ebben a hónapban nincs szabad nap. Próbáljon másik hónapot.',
        'today'      => 'Ma',
        'label'      => 'Naptár',
        'prev_month' => 'Előző hónap',
        'next_month' => 'Következő hónap',
    ],

    // ── Day Names (0=Sunday) ──
    'days' => [
        0 => 'Vasárnap',
        1 => 'Hétfő',
        2 => 'Kedd',
        3 => 'Szerda',
        4 => 'Csütörtök',
        5 => 'Péntek',
        6 => 'Szombat',
    ],

    // ── Short Day Names ──
    'days_short' => [
        0 => 'V',
        1 => 'H',
        2 => 'K',
        3 => 'SZE',
        4 => 'CS',
        5 => 'P',
        6 => 'SZO',
    ],

    // ── Month Names (1-12) ──
    'months' => [
        1  => 'Január',
        2  => 'Február',
        3  => 'Március',
        4  => 'Április',
        5  => 'Május',
        6  => 'Június',
        7  => 'Július',
        8  => 'Augusztus',
        9  => 'Szeptember',
        10 => 'Október',
        11 => 'November',
        12 => 'December',
    ],

    // ── Month Names inside a date (1-12) ──
    // Locale::dateLong() alakja, pl. „2026. március 27.” — a magyar a dátumon
    // belül kisbetűvel írja a hónapnevet.
    'months_date' => [
        1  => 'január',
        2  => 'február',
        3  => 'március',
        4  => 'április',
        5  => 'május',
        6  => 'június',
        7  => 'július',
        8  => 'augusztus',
        9  => 'szeptember',
        10 => 'október',
        11 => 'november',
        12 => 'december',
    ],

    // ── Page Meta ──
    'meta' => [
        'title'       => 'Foglalás – :name',
        'description' => 'Időpontfoglalás: :name',
    ],

    // ── Embed Widget (floating button + overlay on third-party sites) ──
    'embed' => [
        'button_label' => 'Foglalás',
        'close'        => 'Foglalás bezárása',
        'frame_title'  => 'Foglalás: :name',
        'demo_badge'   => 'Bemutató',
    ],

    // ── Footer ──
    'footer' => [
        'powered_by'  => 'Működteti:',
        'source_code' => 'Forráskód',
    ],

    // ── Theme Toggle ──
    'theme' => [
        'switch_to_light' => 'Váltás világos módra',
        'switch_to_dark'  => 'Váltás sötét módra',
        'toggle'          => 'Téma váltása',
    ],

    // ── Privacy Pages ──
    'privacy' => [
        'page_title'              => 'Az Ön adatai',
        'meta_description'        => 'A(z) :business által kezelt adatainak áttekintése',
        'not_found'               => 'Az oldal nem található',
        'export_failed'           => 'Az exportálás sikertelen. Kérjük, próbálja újra később.',
        'subtitle'                => 'A vállalkozás által kezelt adatai',
        'personal_info'           => 'Személyes adatok',
        'name_label'              => 'Név',
        'email_label'             => 'E-mail',
        'phone_label'             => 'Telefon',
        'customer_since'          => 'Ügyfél ekkortól',
        'booking_history'         => 'Korábbi foglalások',
        'no_bookings'             => 'Nincs foglalás.',
        'party_size'              => 'Létszám',
        'source'                  => 'Forrás',
        'sources'                 => [
            'web'   => 'Foglalási oldal',
            'admin' => 'A vállalkozás rögzítette',
            'api'   => 'AI-kliens vagy integráció',
            'embed' => 'Foglalás gomb egy weboldalon',
        ],
        'patterns'                => [
            'timeslot' => 'Időpont',
            'resource' => 'Szállás',
            'capacity' => 'Asztalfoglalás',
            'event'    => 'Esemény',
        ],
        'not_recorded'            => 'Nincs rögzítve',
        'consent_records'         => 'Hozzájárulások',
        'consented'               => 'Hozzájárult',
        'actions_title'           => 'Műveletek',
        'gdpr_rights'             => 'A GDPR alapján joga van adatai exportálásához vagy törlésük kéréséhez.',
        'export_data'             => 'Adatok exportálása (JSON)',
        'request_deletion'        => 'Törlés kérése',
        'confirm_warning_title'   => 'Biztos benne?',
        'confirm_warning_body'    => 'Ezzel személyes adatai végleges eltávolítását kéri. Miután a vállalkozás feldolgozta, a művelet nem vonható vissza.',
        'cancel'                  => 'Mégse',
        'confirm_deletion'        => 'Törlés megerősítése',
        'footer_server'           => 'Adatait a(z) :business szerverén tároljuk',
        'anonymized_page_title'   => 'Adatok eltávolítva',
        'anonymized_title'        => 'Adatait eltávolítottuk',
        'anonymized_message'      => 'Kérésének megfelelően személyes adatait anonimizáltuk. A foglalási rekordokat üzemeltetési célból megőrizzük, de nevét, e-mail-címét, telefonszámát és személyes megjegyzéseit véglegesen eltávolítottuk.',
        'deletion_req_page_title' => 'Törlés kérelmezve',
        'deletion_req_title'      => 'Törlés kérelmezve',
        'deletion_req_message'    => 'Adattörlési kérelmét rögzítettük. A szolgáltatást üzemeltető vállalkozást értesítettük, és feldolgozza a kérelmét.',
        'deletion_req_next_title' => 'A következő lépések:',
        'deletion_req_next_body'  => 'A vállalkozás megvizsgálja kérelmét, és eltávolítja személyes adatait. A GDPR alapján 30 napon belül válaszolnia kell. A foglalási rekordok anonimizált formában megmaradhatnak az üzemeltetési előzmények részeként, de minden személyazonosító adatot eltávolítunk.',
    ],

    // ── Self-Service Manage Page ──
    'manage' => [
        'view_current_booking' => 'Jelenlegi foglalás megtekintése',
        'page_title'             => 'Foglalás kezelése',
        'heading'                => 'Az Ön foglalása',
        'cancel_heading'         => 'Foglalás lemondása',
        'cancel_confirm'         => 'Biztosan lemondja ezt a foglalást?',
        'cancel_reason_label'    => 'Indoklás (nem kötelező)',
        'cancel_reason_placeholder' => 'Ossza meg velünk, miért mondja le…',
        'cancel_button'          => 'Igen, lemondom',
        'cancel_nevermind'       => 'Megtartom a foglalást',
        'cancelled_heading'      => 'Foglalás lemondva',
        'cancelled_message'      => 'Foglalását lemondtuk.',
        'book_again'             => 'Új foglalás',
        'time_gate_cancel'       => 'Ez a foglalás már nem mondható le.',
        'time_gate_reschedule'   => 'Ez a foglalás már nem helyezhető át.',
        'not_found'              => 'A foglalás nem található.',
        'already_cancelled'      => 'Ezt a foglalást már lemondták.',
        'cancellation_disabled'  => 'Ennél a foglalásnál a lemondás nem engedélyezett.',
        'rescheduling_disabled'  => 'Ennél a foglalásnál az áthelyezés nem érhető el.',
        'same_slot'              => 'Ugyanazt az időpontot választotta, mint a jelenlegi foglalásé.',
        'status_confirmed'       => 'Visszaigazolva',
        'status_pending'         => 'Jóváhagyásra vár',
        'status_waitlisted'      => 'Várólistán',
        'status_cancelled'       => 'Lemondva',
        'status_rescheduled'     => 'Áthelyezve',
        'status_completed'       => 'Teljesítve',
        'loading'                => 'A foglalás részleteinek betöltése…',
        // Reschedule flow
        'reschedule_heading'         => 'Foglalás áthelyezése',
        'reschedule_pick_date'       => 'Válasszon új dátumot és időpontot',
        'reschedule_review_heading'  => 'Áthelyezés megerősítése',
        'reschedule_review_subtitle' => 'Foglalását az új időpontra helyezzük át.',
        'reschedule_original_label'  => 'Jelenlegi',
        'reschedule_new_label'       => 'Új időpont',
        'reschedule_confirm_button'  => 'Áthelyezés megerősítése',
        'reschedule_cancel'          => '← Vissza a foglaláshoz',
        'reschedule_success_heading' => 'Foglalás áthelyezve',
        'reschedule_success_message' => 'Foglalását áthelyeztük az új időpontra.',
        'reschedule_back_to_date'    => '← Dátum vagy időpont módosítása',
        'reschedule_reason_disabled' => 'Ennél a foglalásnál az áthelyezés nem érhető el.',
        'reschedule_reason_too_late' => 'A foglalás áthelyezésére nyitva álló idő lejárt.',
        'reschedule_reason_not_confirmed' => 'Csak visszaigazolt foglalás helyezhető át.',
        'privacy_link'                    => 'Adatai és adatvédelem',
    ],

    // ── Demo Mode ──
    'demo_notice' => 'Bemutató mód. A változások naponta visszaállnak.',
];
