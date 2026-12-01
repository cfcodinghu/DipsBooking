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
