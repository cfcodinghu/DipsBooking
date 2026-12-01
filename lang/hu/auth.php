<?php

declare(strict_types=1);

/**
 * Magyar fordítás: hitelesítés.
 */
return [
    'page_title'          => 'Belépés · :app_name',
    'meta_description'    => ':app_name adminisztrációs belépés',
    'hero_name'           => 'VoxelBooking',
    'hero_sub'            => 'Időpont-kezelési infrastruktúra',
    'login_heading'       => 'Jelentkezzen be fiókjába',
    'email_label'         => 'E-mail-cím',
    'email_placeholder'   => 'operator@example.com',
    'password_label'      => 'Jelszó',
    'password_placeholder' => '••••••••',
    'login_button'        => 'Belépés',
    'logging_in'          => 'Belépés…',
    'logout_button'       => 'Kilépés',
    'invalid_credentials' => 'Hibás e-mail-cím vagy jelszó.',
    'credentials_required' => 'Az e-mail-cím és a jelszó megadása kötelező.',
    'account_not_found_for_email' => 'Ehhez az e-mail-címhez nem tartozik fiók.',
    'account_not_found'   => 'A fiók nem található.',
    'account_not_found_or_inactive' => 'A fiók nem található, vagy inaktiválták.',
    'rate_limited'        => 'Túl sok belépési kísérlet. Kérjük, próbálja újra később.',
    'session_expired'     => 'A munkamenet lejárt. Kérjük, jelentkezzen be újra.',
    'footer'              => 'Működteti: :app_name',
    'remember_me'         => 'Emlékezzen rám',
    'toggle_theme'        => 'Téma váltása',

    // Method selector
    'tab_password'        => 'Jelszó',
    'tab_otp'             => 'Belépési kód',
    'tab_magic_link'      => 'Belépési link',
    'send_code_button'    => 'Belépési kód küldése',
    'send_link_button'    => 'Belépési link küldése e-mailben',
    'check_email'         => 'A belépési linket elküldtük e-mailben.',
    'enter_code_heading'  => 'Belépési kód megadása',
    'enter_code_sub'      => '6 jegyű kódot küldtünk ide: :email',
    'verify_button'       => 'Ellenőrzés',
    'resend_code'         => 'Kód újraküldése',
    'back_to_login'       => 'Vissza a belépéshez',
    'code_invalid'        => 'Érvénytelen vagy lejárt kód. Kérjük, próbálja újra.',
    'link_invalid'        => 'Érvénytelen vagy lejárt link. Kérjen újat.',
    'code_sent'           => 'A belépési kódot elküldtük. Nézze meg e-mailjeit.',
    'send_failed'         => 'A belépési e-mailt nem sikerült elküldeni. Próbálja újra, vagy lépjen be jelszóval.',
    'passwordless_unavailable' => 'A jelszó nélküli belépés nem érhető el, mert az e-mail-küldés nincs beállítva.',

    // Team invitation
    'invitation_heading'  => 'Meghívó elfogadása',
    'invitation_sub'      => 'Meghívást kapott ide: :business. Belépési kódot küldünk erre a címre: :email',
    'invitation_button'   => 'Belépési kód kérése',
    'invitation_invalid'  => 'Ez a meghívó érvénytelen, lejárt vagy már felhasználták. Kérjen új meghívót attól, aki meghívta.',

    // OTP email
    'otp_email_subject'   => 'Belépési kódja -- :app_name',
    'otp_email_body'      => 'Belépési kódja:',
    'otp_email_expiry'    => 'A kód 10 percig érvényes.',
    'otp_email_ignore'    => 'Ha nem Ön kérte, nyugodtan hagyja figyelmen kívül ezt az e-mailt.',

    // Magic-link email
    'magic_link_email_subject' => 'Belépés: :app_name',
    'magic_link_email_body'    => 'A belépéshez kattintson az alábbi gombra:',
    'magic_link_email_cta'     => 'Belépés: :app_name',
    'magic_link_email_expiry'  => 'A link 15 percig érvényes, és csak egyszer használható.',
    'magic_link_email_ignore'  => 'Ha nem Ön kérte, nyugodtan hagyja figyelmen kívül ezt az e-mailt.',

    // Password reset
    'forgot_password_link'     => 'Elfelejtette a jelszavát?',
    'forgot_password_heading'  => 'Jelszó visszaállítása',
    'forgot_password_sub'      => 'Adja meg e-mail-címét, és küldünk egy visszaállítási linket.',
    'forgot_password_button'   => 'Visszaállítási link küldése',
    'forgot_password_sent'     => 'Ha ezzel az e-mail-címmel létezik fiók, elküldtük a visszaállítási linket.',
    'forgot_password_page'     => 'Elfelejtett jelszó · :app_name',
    'reset_password_heading'   => 'Új jelszó beállítása',
    'reset_password_button'    => 'Jelszó visszaállítása',
    'reset_password_success'   => 'A jelszót sikeresen visszaállította. Most már bejelentkezhet.',
    'reset_token_invalid'      => 'Érvénytelen vagy lejárt visszaállítási link. Kérjen újat.',
    'reset_password_label'     => 'Új jelszó',
    'reset_confirm_label'      => 'Jelszó megerősítése',
    'reset_password_mismatch'  => 'A jelszavak nem egyeznek.',
    'reset_password_too_short' => 'A jelszó legalább 8 karakter legyen.',
    'reset_password_page'      => 'Jelszó visszaállítása · :app_name',

    // Password reset email
    'reset_email_subject'      => 'Jelszó visszaállítása · :app_name',
    'reset_email_body'         => 'A jelszó visszaállításához kattintson az alábbi gombra:',
    'reset_email_cta'          => 'Jelszó visszaállítása',
    'reset_email_expiry'       => 'A link 60 percig érvényes, és csak egyszer használható.',
    'reset_email_ignore'       => 'Ha nem Ön kérte, nyugodtan hagyja figyelmen kívül ezt az e-mailt.',
];
