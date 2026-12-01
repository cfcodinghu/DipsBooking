# Élesítési megjegyzések

Az éles környezet beállításához szükséges, a kódból nem látható szabályok. A P14 élesítési runbook ebből a fájlból dolgozik.

## Feltöltések (`public/uploads/`) — PHP-futtatás tiltása

A `public/uploads/` a web root alatt van, és felhasználói fájlokat tartalmaz (logók, médiák). Az alkalmazás csak JPEG/PNG/WebP/GIF képet fogad (`App\Engine\ImageUpload`, `App\Application\Media\MediaService`), de a webszervernek ettől függetlenül is garantálnia kell, hogy innen **soha ne fusson PHP**, és feltöltött tartalom ne jelenjen meg HTML-ként az oldal originjén (védelem a mélységben).

### Nginx (kötelező)

Az éles `server` blokkba ugyanaz a szabály kerül, mint a fejlesztői `docker/nginx/default.conf`-ba. A blokk a `location ~ \.php$` **elé** kerüljön (olvashatóság miatt; a működéshez a `^~` a döntő).

```nginx
location ^~ /uploads/ {
    autoindex off;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Content-Security-Policy "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox" always;

    location ~* \.(php[0-9]?|phtml|phar|phps|pht|pgif|inc|cgi|pl|py|sh)(/|$) {
        return 403;
    }
    location ~* \.(html?|xhtml|shtml|svgz?|xml)$ {
        add_header X-Content-Type-Options "nosniff" always;
        add_header Content-Security-Policy "default-src 'none'; sandbox" always;
        add_header Content-Disposition "attachment" always;
    }
    location ~ /\. {
        return 403;
    }

    try_files $uri =404;
}
```

Miért működik:

- **Location-sorrend:** az Nginx előbb a leghosszabb illeszkedő prefix location-t keresi. Ha az `^~` módosítóval van megjelölve, a regex location-öket (`~`, `~*`) **nem** vizsgálja tovább, így a szerver szintű `location ~ \.php$` az `/uploads/` alatti kérésekre nem fut le. A blokkon belül nincs `fastcgi_pass`, tehát PHP-kiszolgálás itt nem lehetséges; a beágyazott regex location-ök csak a blokkon belül számítanak.
- A PHP-szerű kiterjesztések (a `teszt.php/valami` path-info alakkal együtt) 403-at kapnak, a forrásuk sem töltődik le.
- `X-Content-Type-Options: nosniff`: a böngésző nem találgat típust (pl. képnek álcázott HTML).
- HTML/SVG/XML esetén `Content-Disposition: attachment` és sandbox CSP: a fájl letöltődik, nem renderelődik inline. A beágyazott location-ben az `add_header` sorokat meg kell ismételni, mert az Nginx nem örökli a szülő `add_header`-eit, ha a gyerekben van saját.

Ellenőrzés élesítés után:

```bash
echo '<?php echo 1;' | sudo tee <docroot>/public/uploads/teszt.php >/dev/null
curl -s -o /dev/null -w '%{http_code}\n' https://<domain>/uploads/teszt.php   # várt: 403
sudo rm <docroot>/public/uploads/teszt.php
```

### Apache

Apache alatt a `public/uploads/.htaccess` (commitolva van) végzi ugyanezt: `php_flag engine off`, `Options -Indexes`, és a `.php`/`.phtml`/`.php3–5`/`.phps` fájlokra `Deny from all`. Élesítéskor ellenőrizni kell, hogy:

- a fájl a telepítésben megvan (`public/uploads/.htaccess`), és a deploy nem írja felül / nem hagyja ki;
- a vhost-on `AllowOverride` engedi a `.htaccess`-t (legalább `Options FileInfo Limit` / `All`), különben a szabály hatástalan;
- PHP-FPM esetén (`php_flag` csak mod_php alatt hat) a vhost-ban az `/uploads` könyvtárra külön tiltás van, pl. `<Directory "<docroot>/public/uploads"> <FilesMatch "\.(php[0-9]?|phtml|phar|phps)$"> Require all denied </FilesMatch> </Directory>`.

## `APP_URL` — kötelező az éles `.env`-ben

Minden abszolút URL (belépési link, meghívó, jelszó-visszaállítás, foglaláskezelő és „foglaljon újra” link, HTTPS-átirányítás, beágyazó szkript originje, OAuth kibocsátó, sitemap, cron-URL) **kizárólag** az `APP_URL`-ből épül (`app_url()`, `app/helpers.php`). A kérés `Host` fejléce (`HTTP_HOST`) erre nem használható: egy hamis `Host` fejlécű kérés különben a támadó domainjére mutató linket tehetne például a belépési e-mailbe (host-fejléc mérgezés).

- **Formátum:** csak origin, `https://<domain>` (séma + host, opcionális port; útvonal, query, fragment és userinfo nélkül). Hibás formátumnál az `app_url()` kivételt dob.
- **Hiányzó érték élesben hiba, nem csendes visszaesés.** Ha az `APP_URL` üres, és az `APP_ENV` nem `local`, `development`, `dev`, `testing`, `test` vagy `staging` (az üres vagy hiányzó `APP_ENV` is élesnek számít), az `app_url()` `RuntimeException`-t dob: a linket építő kérés hibával áll meg, rossz linkű e-mail nem megy ki. A `FORCE_HTTPS=true` HTTP→HTTPS átirányítása is az `APP_URL` hostjára mutat, ezért `APP_URL` nélkül élesben az is hibát ad.
- **Nem éles környezetben** `APP_URL` nélkül a tartalék a webszerver-konfigurációból jövő `SERVER_NAME` (vagy `localhost`), a `Host` fejléc soha. A Docker `.env.example` `APP_URL=http://localhost:8080`-at ad.
- **Telepítés:** a varázsló nem írja az `APP_URL`-t (és az `APP_ENV`-et sem). Telepítés után, az első belépési e-mail előtt kézzel kell beírni (RUNBOOK 7. pont, LAUNCH-CHECKLIST B5). A varázsló záró oldala addig relatív foglalási linket mutat; ha a feladó-cím nincs megadva, a tartalék `noreply@localhost`.
- **Ellenőrzés élesítés után:** kérj belépési linket egy hamis `Host` fejléccel (pl. `curl -H 'Host: hamis.example' …/admin/login`, majd a kód-kérés ugyanazzal a fejléccel), és nézd meg, hogy a kapott e-mailben a link `https://<domain>`-ra mutat. Az Nginx `default_server` 444 blokkja (WEBSITE-MODEL 2.2) ettől függetlenül ajánlott, hogy ismeretlen `Host` el se érje a PHP-t.
- **Egyedi domain (később):** az engedélyezett hostok listája nincs megépítve; a tervezett kapcsolódási pont a `docs/WEBSITE-MODEL.md` 2.5 szakaszában. Addig minden link a platform `APP_URL`-jére mutat.
