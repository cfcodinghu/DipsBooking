# Üzemeltetési runbook

Élesítés és üzemeltetés egyetlen VPS-en (Ubuntu LTS, 2 vCPU, 4 GB RAM), Docker nélkül. A fejlesztői Docker-stack (`docker-compose.yml`) élesben nem használható. A kódból nem látható webszerver-szabályok forrása a `docs/DEPLOY-NOTES.md`.

A dokumentum a kódban ellenőrzött viselkedést írja le. Ami szolgáltatótól függ vagy nem ellenőrizhető, az a végén, a **Nyitott kérdések** között van.

Jelölések: `<domain>` az éles domain (pl. `foglalas.example.hu`), `<app>` a telepítési könyvtár (javasolt: `/var/www/dipsbooking`), `<deploy>` a kódot birtokló, sudo-képes rendszerfelhasználó.

---

## 1. Szerver előkészítése

1. Ubuntu LTS telepítése, majd frissítés:
   ```bash
   sudo apt update && sudo apt full-upgrade -y
   sudo timedatectl set-timezone UTC        # az alkalmazás APP_TIMEZONE=UTC-vel fut; a vállalkozások saját időzónát kapnak
   ```
2. Külön felhasználó a telepítéshez (`<deploy>`), SSH-kulcsos belépés; a root jelszavas SSH-belépés tiltása (`/etc/ssh/sshd_config`: `PermitRootLogin no`, `PasswordAuthentication no`), majd `sudo systemctl reload ssh`.
3. Tűzfal: csak SSH, HTTP, HTTPS.
   ```bash
   sudo ufw allow OpenSSH
   sudo ufw allow 'Nginx Full'     # az Nginx telepítése után létezik
   sudo ufw enable
   ```
   A MySQL (3306) kívülről nem lehet elérhető; alapból csak a `127.0.0.1`-en figyel.
4. Automatikus biztonsági frissítések: `sudo apt install unattended-upgrades` és `sudo dpkg-reconfigure -plow unattended-upgrades`.
5. Swap: 4 GB RAM mellett ajánlott egy 2 GB-os swapfájl, hogy a MySQL és a PHP-FPM csúcsterhelésnél se fogyjon el a memória (`fallocate -l 2G /swapfile`, `chmod 600`, `mkswap`, `swapon`, bejegyzés az `/etc/fstab`-ba).

## 2. PHP 8.3

Az alkalmazás PHP 8.3+-t igényel (`composer.json`). Szükséges kiterjesztések: `pdo`, `pdo_mysql`, `curl`, `fileinfo`, `gd`, `mbstring`, `openssl`, `sodium`, `zip` (`composer.json`), valamint `calendar` (a foglalási kalkulátorok `cal_days_in_month()`-ot hívnak, `docker/php/Dockerfile`).

```bash
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-curl php8.3-gd php8.3-mbstring php8.3-zip git unzip
php -v
php -m | grep -Ei '^(calendar|curl|fileinfo|gd|mbstring|openssl|pdo_mysql|sodium|zip)$'   # mind a 9 sor meg kell jelenjen
```

Ha az Ubuntu-verzió alapcsomagja nem PHP 8.3 (`php -v`), lásd a nyitott kérdéseket.

`/etc/php/8.3/fpm/conf.d/90-dipsbooking.ini` (a fejlesztői `docker/php/php.ini` értékei alapján):

```ini
memory_limit = 256M
upload_max_filesize = 16M
post_max_size = 20M
display_errors = Off
log_errors = On
date.timezone = UTC
expose_php = Off
; PHP 8.3-on a JIT 1235-ös módja hibásan fordítja az agent-szerződéseket (README).
; Az alapértelmezett "tracing" mód vagy a kikapcsolt JIT biztonságos.
opcache.enable = 1
```

A CLI-nek (cron, mentés, migráció) ugyanez kell: ugyanezt a fájlt hivatkozzuk be az `/etc/php/8.3/cli/conf.d/`-be is. Végül `sudo systemctl restart php8.3-fpm`.

A `vendor/` és a `public/assets/` commitolva van, ezért a szerveren **nem kell** Composer és Node.

## 3. MySQL 8

```bash
sudo apt install -y mysql-server
sudo mysql_secure_installation
mysql --version     # 8.0 vagy újabb
```

Adatbázis és dedikált felhasználó (a jelszót generáljuk, lásd 7. pont):

```sql
CREATE DATABASE dipsbooking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'dipsbooking'@'localhost' IDENTIFIED BY '<generált jelszó>';
GRANT ALL PRIVILEGES ON dipsbooking.* TO 'dipsbooking'@'localhost';
FLUSH PRIVILEGES;
```

A migrációk táblát hoznak létre és módosítanak, ezért az alkalmazás felhasználójának a saját adatbázisán teljes jog kell; más adatbázishoz nem kap jogot. 4 GB RAM-hoz az `innodb_buffer_pool_size` beállítását lásd a nyitott kérdéseknél.

## 4. Kód telepítése

```bash
sudo mkdir -p /var/www/dipsbooking && sudo chown <deploy>:<deploy> /var/www/dipsbooking
git clone --branch main https://github.com/cfcodinghu/DipsBooking.git /var/www/dipsbooking
cd /var/www/dipsbooking
git status -sb       # "## main...origin/main": az éles checkout a fork main ágát követi
```

Írható könyvtárak a PHP-FPM felhasználójának (Ubuntu-n `www-data`):

```bash
sudo chown -R www-data:www-data storage public/uploads
sudo chmod 700 storage/keys
# A telepítő varázsló írja meg a .env-et: a telepítés idejére a könyvtárnak írhatónak kell lennie.
sudo chown www-data:<deploy> /var/www/dipsbooking && sudo chmod 775 /var/www/dipsbooking
```

A telepítés után (6. pont) a projektkönyvtár írási jogát vissza kell venni (`sudo chown <deploy>:<deploy> /var/www/dipsbooking && sudo chmod 755 /var/www/dipsbooking`), a `.env` pedig `chmod 640`, tulajdonos `<deploy>:www-data`.

A `.demo` fájl élesben nem létezhet (`ls -a` ne mutassa): demo módot kapcsol be.

## 5. Nginx

```bash
sudo apt install -y nginx
```

`/etc/nginx/sites-available/dipsbooking`:

```nginx
server {
    listen 80;
    server_name <domain>;
    root /var/www/dipsbooking/public;
    index index.php;
    client_max_body_size 20m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Feltöltés-védelem: docs/DEPLOY-NOTES.md, a "location ~ \.php$" ELÉ.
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

    location ~ \.php$ {
        try_files $uri =404;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        # A kliens által küldött értéket mindig felülírjuk (Request::isSecure megbízik benne): DEPLOY-NOTES.
        fastcgi_param HTTP_X_FORWARDED_PROTO $scheme;
        fastcgi_param HTTP_X_FORWARDED_FOR $remote_addr;
    }

    location ~ /\. {
        deny all;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/dipsbooking /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

Az alkalmazás csak domain vagy subdomain gyökerén fut, alkönyvtárban nem (README).

**A feltöltés-védelmi szabály ellenőrzése** (kötelező, a `docs/DEPLOY-NOTES.md` szerint, a HTTPS beállítása után):

```bash
echo '<?php echo 1;' | sudo tee /var/www/dipsbooking/public/uploads/teszt.php >/dev/null
curl -s -o /dev/null -w '%{http_code}\n' https://<domain>/uploads/teszt.php   # várt: 403
sudo rm /var/www/dipsbooking/public/uploads/teszt.php
```

## 6. Let's Encrypt és első telepítés

1. A domain A/AAAA rekordja a VPS IP-címére mutat (`dig +short <domain>`).
2. Tanúsítvány:
   ```bash
   sudo apt install -y certbot python3-certbot-nginx
   sudo certbot --nginx -d <domain> --redirect
   sudo certbot renew --dry-run      # a megújítást a csomag időzítője (systemd timer) végzi
   ```
3. A telepítő varázsló: `https://<domain>/` megnyitása. Az öt lépés: rendszer-ellenőrzés (PHP-kiterjesztések, írható `storage/logs` és `public/uploads`), adatbázis (megírja a `.env`-et és lefuttatja a migrációkat; ekkor jön létre a `storage/keys/agent-payload.key`), majd az operátori fiók és az alapbeállítások. A varázsló a `.env`-be `APP_DEBUG=false`, `APP_TIMEZONE=UTC` és HTTPS-en `FORCE_HTTPS=true` értéket ír.
4. Telepítés után a `.env` kézi kiegészítése (7. pont), a projektkönyvtár írási jogának visszavétele (4. pont), végül `sudo systemctl reload php8.3-fpm`.

## 7. A `.env` éles értékei és a titkok

A varázsló által írt értékeken felül, illetve azokat ellenőrizve:

```dotenv
APP_NAME=DipsBooking
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=UTC
APP_LOCALE=hu
APP_URL=https://<domain>
FORCE_HTTPS=true
SOURCE_URL=https://github.com/cfcodinghu/DipsBooking
# AGENT_API_V1_ENABLED marad kikapcsolva (D1)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dipsbooking
DB_USERNAME=dipsbooking
DB_PASSWORD=<generált jelszó>
```

- `APP_URL`: a cron, az e-mailek és a CLI-feladatok ebből építik a linkeket (`app_url()`), kérés-fejlécek nélkül. Csak origin lehet (séma + host, útvonal nélkül).
- `TRUSTED_PROXIES`: csak akkor, ha az Nginx elé reverse proxy / CDN kerül.
- `SOURCE_URL`: az AGPL §13 szerinti forráskód-link célja (admin oldalsáv és foglalási oldal lábléce). Ha az éles kód eltér a fork `main` ágától, ide a ténylegesen futó verzió forrását kell megadni.

**Titkok generálása.** Az alkalmazásnak nincs `.env`-ben tárolt `APP_KEY`-e; a titkok:

| Titok | Hol van | Hogyan keletkezik |
|---|---|---|
| Adatbázis-jelszó | `.env` (`DB_PASSWORD`) | Kézzel: `openssl rand -base64 32 \| tr -d '/+=' \| cut -c1-32` |
| Payload-kulcs (webhook-titkok, agent review-k titkosítása) | `storage/keys/agent-payload.key` | A telepítő / az első migráció hozza létre (`PayloadCipher::provisionForInstallation()`) |
| OAuth aláíró- és titkosító kulcs | `storage/keys/oauth.json` | Az első OAuth-használatkor jön létre (`OAuth\KeyStore`) |
| Cron token | `settings.cron_token` (adatbázis) | Az **Admin → Rendszerbeállítások → Ütemező** oldal első megnyitásakor generálódik |
| SMTP jelszó / Resend API-kulcs | `settings` tábla vagy `.env` `MAIL_PASSWORD` | A szolgáltatótól (8. pont) |

A `storage/keys/` elvesztése után a titkosított adatok nem olvashatók vissza, és az alkalmazás ilyenkor szándékosan **nem** generál új kulcsot, ha már van titkosított adat (`payload_key_lost` a naplóban). Ezért a `.env`-et és a `storage/keys/`-t külön, titkosítva kell menteni (10. pont).

**A seed élesben soha nem fut.** A `scripts/seed-dev.php` csak `APP_ENV=local` mellett indul el, a `demo-seed.php` / `demo-seed-mysql.php` táblákat dob el, a `scripts/test-isolated.php` tesztkörnyezethez való. Egyiket sem futtatjuk a szerveren, és a `make` parancsok sem élesre valók.

## 8. E-mail: SMTP vagy Resend, SPF, DKIM, DMARC

A levelezés beállítása az **Admin → Rendszerbeállítások → E-mail** oldalon történik; az adatbázisban tárolt érték elsőbbséget élvez, a `.env` `MAIL_*` értékei csak tartalékok (`.env.example`).

- **SMTP:** `MAIL_TRANSPORT=smtp`, host, port (465 SSL vagy 587 STARTTLS), felhasználónév, jelszó, feladó cím.
- **Resend:** `MAIL_TRANSPORT=resend`, `MAIL_PASSWORD=<Resend API-kulcs>`; HTTPS-en (443) megy, ezért akkor is működik, ha a VPS-szolgáltató a kimenő SMTP-portokat tiltja. A host/port/titkosítás ilyenkor nem számít.
- A feladó (`MAIL_FROM_ADDRESS`) a saját domainünkön legyen, a feladó domain a levelező szolgáltatónál hitelesítve.

DNS (a pontos értékeket a levelező szolgáltató adja, nem a DipsBooking):

| Rekord | Cél | Megjegyzés |
|---|---|---|
| SPF (`TXT @`) | Engedélyezi a küldő szolgáltatót | Egy domainen csak **egy** SPF rekord lehet; a szolgáltató `include:`-ját a meglévőbe kell fűzni |
| DKIM (`TXT` vagy `CNAME`, a szolgáltató szelektorával) | Aláírás | A szolgáltató felületéről másolandó |
| DMARC (`TXT _dmarc`) | Szabályzat és jelentések | Kezdésnek `v=DMARC1; p=none; rua=mailto:<cím>`, a jelentések átnézése után `p=quarantine` |

Ellenőrzés: tesztlevél az admin felületről, majd a fogadó oldalon a levél fejlécében `spf=pass`, `dkim=pass`, `dmarc=pass`.

## 9. Cron: értesítések és emlékeztetők (5 percenként)

A cron kézbesíti a sorba állított e-maileket (visszaigazolás, emlékeztető, meghívó) és a webhookokat, újrapróbálja a sikerteleneket, karbantart és alkalmazza az adatmegőrzési szabályokat (README). Nélküle a foglalás létrejön, de **egyetlen értesítés sem megy ki**.

A pontos parancs a tokennel az **Admin → Rendszerbeállítások → Ütemező** oldalon van; alakja:

```cron
*/5 * * * * curl -fsS --max-time 120 'https://<domain>/cron/run?token=<cron_token>' > /dev/null 2>&1
```

A `<deploy>` felhasználó crontabjába (`crontab -e`) kerül. A token titok: a crontab ne legyen mások által olvasható, és a token ne kerüljön naplóba/ticketbe. Élesítés után az Ütemező oldalon ellenőrizni kell, hogy a legutóbbi futás ideje frissül.

## 10. Napi mentés és külső tárolás

**Mit ment a `scripts/backup.sh`:** az adatbázis teljes dumpját (`mysqldump --single-transaction`) és a `public/uploads` tartalmát egyetlen, időbélyeges archívumba (`storage/backups/dipsbooking-<UTC idő>.tar.gz`, `MANIFEST`-tel és SHA-256 ellenőrzőösszegekkel). **Nem** menti a `.env`-et és a `storage/keys/`-t. A `--retention-days N` (alapból 14) a régebbi archívumokat törli.

Napi cron a `<deploy>` felhasználónál (a `storage/backups` legyen írható számára):

```cron
15 2 * * * cd /var/www/dipsbooking && scripts/backup.sh --retention-days 14 >> storage/logs/backup.log 2>&1
```

**Külső tárolás.** A szerveren lévő mentés a szerver elvesztése ellen nem véd. Minden napi archívumot a mentés után egy másik szolgáltatónál / régióban lévő tárolóra kell másolni, titkosítva (pl. `rclone copy` vagy `restic` egy objektumtárolóra). A konkrét célt és eszközt lásd a nyitott kérdések között. Szempontok: a szerver csak írni tudjon a tárolóba, törölni ne (zsarolóvírus ellen); a külső tároló megőrzési ideje hosszabb a helyinél (pl. 30 nap napi + 12 havi).

**Titkok külön mentése.** A `.env`-et és a `storage/keys/` tartalmát a telepítés után egyszer, illetve minden változásukkor titkosítva (pl. `gpg --symmetric`) egy jelszókezelőbe vagy külön tárolóba kell menteni, a napi mentésektől elkülönítve. A visszaállításhoz ugyanaz a `agent-payload.key` kell, amelyik a mentés idején élt. **Kulcs nélkül a dumpban lévő titkosított adatok (webhook-titkok, agent review-k) nem olvashatók vissza.** A kulcs ne kerüljön a napi mentéssel ugyanabba az archívumba vagy tárolóba: aki a mentést megszerzi, ne kapja meg vele a kulcsot is. A `scripts/backup.sh` ennek megfelelően a `storage/keys/`-t és a `.env`-et soha nem teszi az archívumba (csak a dumpot és a `public/uploads`-t).

## 11. Visszaállítás és visszaállítási próba

**`scripts/restore.sh` kapcsolói:**

```text
scripts/restore.sh BACKUP.tar.gz [--wipe] [--yes] [--allow-production] [--no-safety-backup] [--env-file FILE]
```

| Kapcsoló | Hatás |
|---|---|
| `--wipe` | Nem üres célt is elfogad: a `DB_DATABASE` **összes táblája és nézete** eldobódik (csak ezé, teljesen minősített névvel), a meglévő feltöltések a `storage/restore-trash/<idő>-uploads/` alá kerülnek. A megerősítést **nem** váltja ki. |
| `--yes` | Gépelés nélküli megerősítés. Nem interaktív futásnál (nincs terminál) kötelező, enélkül a szkript megáll. Éles környezetben figyelmen kívül marad. |
| `--allow-production` | Kötelező, ha az `APP_ENV` éles. **Élesnek számít minden érték, ami nem** `local`, `development`, `dev`, `testing`, `test` vagy `staging`, az üres/hiányzó `APP_ENV` is (a telepítő varázsló nem ír `APP_ENV`-et). Élesben az adatbázis nevét mindig be kell gépelni, felügyelet nélküli éles visszaállítás nincs. |
| `--no-safety-backup` | Kikapcsolja a biztonsági mentést. Alapból nem üres cél esetén a törlés előtt a `scripts/backup.sh` elmenti a jelenlegi állapotot a `storage/backups/pre-restore/` alá; ha ez nem sikerül, semmi nem törlődik. |
| `--env-file FILE` | Ebből a `.env`-ből olvassa a `DB_*` és `APP_ENV` értékeket (alapból a projekt `.env`-je). |

**Biztonsági szabályok (a futás sorrendjében):** minden ellenőrzés az első destruktív lépés (DROP, a feltöltések áthelyezése, visszatöltés) előtt fut le, és bármelyik bukása esetén semmi nem változik:

1. kapcsolók; a mentés létezik és olvasható, a `.env` olvasható, a szükséges eszközök megvannak;
2. környezet: éles `APP_ENV` (az üres is) `--allow-production` nélkül → megtagadás;
3. adatbázis-beállítás: a `DB_DATABASE` csak `A–Z a–z 0–9 _` lehet; `mysql`, `information_schema`, `performance_schema`, `sys` tiltott; a host, a port és a felhasználónév formátuma is ellenőrzött;
4. a `public/uploads` és a `storage/` nem lehet szimbolikus link;
5. archívum: ép gzip; a tagok szigorú listája (egy `dipsbooking-<idő>/` könyvtár, benne pontosan `MANIFEST`, `database.sql`, `uploads.tar.gz`), csak sima fájl és könyvtár; a SHA-256 ellenőrzőösszegek egyeznek;
6. dump: nem üres, nem csonka (`-- Dump completed` záró sor), és nincs benne más adatbázist, felhasználót vagy fájlrendszert érintő utasítás (`USE`, `CREATE/DROP DATABASE`, `GRANT`, `LOAD DATA`, `INTO OUTFILE` …), sem mysql-kliensparancs (`\!`, `source`, `tee` …);
7. feltöltés-archívum: csak `./` alatti relatív utak, egyik útelem sem lehet `..` vagy ponttal kezdődő (így `.htaccess` sem), nincs abszolút út, szimbolikus vagy kemény link; a kicsomagolás egy ideiglenes könyvtárba megy, a jogosultságok egységesek lesznek (könyvtár 755, fájl 644);
8. cél: a kapcsolat tényleg a `DB_DATABASE`-re mutat; nem üres cél `--wipe` nélkül → megtagadás;
9. kiírja a célt (host, port, adatbázis, felhasználó, uploads-könyvtár), a tervet, és megerősítést kér;
10. ezután: biztonsági mentés → DROP → a régi feltöltések áthelyezése → visszatöltés (`--one-database`, és ahol a kliens tudja, `--sandbox` / `--system-command=OFF`) → a feltöltések áthelyezése a `public/uploads` alá.

A jelszó egy 0600-s ideiglenes opciófájlban megy a kliensnek, sem a parancssorban (`ps`), sem a kimenetben nem jelenik meg; a `.env` tartalmát a szkript nem írja ki.

**Ha a visszatöltés közben hiba történik**, a szkript nem nulla kóddal megáll, és kiírja, milyen állapotban maradt a cél (pl. „PARTIALLY RESTORED and must not be used”), a biztonsági mentés és a régi feltöltések helyét, valamint a visszaállítás parancsát (`scripts/restore.sh <biztonsági mentés> --wipe`). Részlegesen visszaállított adatbázissal az alkalmazást nem szabad elindítani.

**Visszaállítás élesen (katasztrófa után):**

1. Cron leállítása (crontab sor kikommentezése), karbantartási ablak.
2. Ha új szerver: 1–5. pont, a kód ugyanabból a verzióból (`git checkout <a MANIFEST app_version-jának megfelelő commit>`), a `.env` és a `storage/keys/` visszamásolása a titok-mentésből (`chmod 700 storage/keys`, tulajdonos `www-data`). **A kulcsot a visszaállítás és az első kérés előtt kell visszatenni.**
3. `scripts/restore.sh <archívum> --allow-production` (új, üres adatbázisba), vagy a sérült adatbázisra `--wipe --allow-production`.
4. `sudo chown -R www-data:www-data public/uploads`, majd `sudo -u www-data php scripts/migrate.php` (ha a kód újabb a mentésnél), `sudo systemctl reload php8.3-fpm`.
5. Ellenőrzés: operátori belépés, egy vállalkozás foglalási oldala, logók, az **Admin → Rendszerbeállítások → Ütemező** oldalon a legutóbbi futás, a naplóban nincs `payload_key_lost`. Cron visszakapcsolása.

**Visszaállítási próba (havonta, és minden nagyobb frissítés előtt):** soha nem az éles adatbázison, hanem egy eldobható példányon (külön VM, vagy a fejlesztői Docker-stack):

1. A legutóbbi külső mentés letöltése (ezzel a külső tárolás is ellenőrződik), valamint a titok-mentés.
2. Üres adatbázis és üres `public/uploads`, `APP_ENV` nem `production`.
3. `scripts/restore.sh <archívum>`; a kimenet `db_version`-je egyezzen a `MANIFEST`-ével.
4. Szúrópróba: a foglalások és ügyfelek száma, egy logó megjelenik, egy webhook titka olvasható (a payload-kulcs a mentéshez tartozik).
5. Az eredmény és az időtartam rögzítése (mennyi adat veszhet el = a mentési gyakoriság; mennyi idő a helyreállítás).

A fejlesztői stacken lefuttatott próba (2026-12-01): mentés → ideiglenes `settings` rekord + a logófájl törlése → `restore.sh --wipe --yes` → a rekord eltűnt, a logó (azonos SHA-256) visszakerült és a webszerver kiszolgálja (HTTP 200). Negatív próbák, mindegyik a törlés előtt állt meg, az adatbázis és a feltöltések változatlanok maradtak: `APP_ENV=production`, hiányzó `APP_ENV`, éles + `--yes` terminál nélkül, nem üres cél `--wipe` nélkül, `--wipe` megerősítés nélkül, csonka gzip, csonka dump (újraszámolt ellenőrzőösszeggel), hiányzó `uploads.tar.gz`, hibás ellenőrzőösszeg, `../` és abszolút út a külső és a belső archívumban, szimbolikus link, `.htaccess` a feltöltésekben, `DROP DATABASE mysql` és `\!` kliensparancs a dumpban. Egy, a szűrőn átjutó, de hibás SQL-sort tartalmazó dump a visszatöltés közben hangosan megállt („PARTIALLY RESTORED”, kilépési kód 1), és a kiírt biztonsági mentésből a cél teljesen helyreállt.

**Ismert korlátok:** a mentés nincs aláírva, a `MANIFEST` csak a sérülést szűri, a szándékos módosítást nem. Csak saját, megbízható helyről származó mentést állítsunk vissza. A dump-szűrő mintaalapú, ezért a valódi védelmet az adja, hogy az alkalmazás adatbázis-felhasználója csak a saját adatbázisán kap jogot (3. pont). Méretkorlát (pl. tömörítési bomba ellen) nincs.

## 12. Frissítési folyamat

A frissítés forrása mindig a fork `main` ága. Az upstream (NowSquare/VoxelBooking) változásai **nem** közvetlenül kerülnek a szerverre:

1. **Fejlesztés:** upstream-szinkron a `docs/UPSTREAM-SYNC.md` szerint (`feature/upstream-sync-<dátum>` → PR a `develop`-ba, a migrációs számozási szabállyal), CI zöld; majd PR a `develop`-ból a `main`-be.
2. **Élesítés előtt:** a kiadás jegyzetében nézzük meg, van-e új migráció (`app/Migrations/`) vagy új `.env`-kulcs (`.env.example` diff).
3. **Élesen:**
   ```bash
   cd /var/www/dipsbooking
   scripts/backup.sh                      # friss mentés közvetlenül a frissítés előtt
   git fetch origin && git status -sb     # tiszta munkafa, a main követi az origin/main-t
   git pull --ff-only origin main
   sudo -u www-data php scripts/migrate.php   # "Applied N migration(s). Schema version A -> B."
   sudo systemctl reload php8.3-fpm
   ```
   A migráció a PHP-FPM felhasználójaként (`www-data`) fusson, ne a `<deploy>` felhasználóval vagy rootként: a `Migrator` szükség esetén létrehozza a `storage/keys/agent-payload.key`-t (0700/0600), és a `storage/logs/app.log`-ba ír. Más tulajdonossal a webszerver nem olvassa a kulcsot (a foglalás `payload_key_missing` hibával 500-at ad), és nem írja a naplót.
   Ugyanezt végzi az **Admin → Frissítések** Git-útvonala is (fetch, `reset --hard` a követett ágra, majd migráció; piszkos munkafánál megáll). A **ZIP-feltöltéses** frissítést nem használjuk: egy upstream VoxelBooking ZIP felülírná a fork módosításait.
4. **Utána:** foglalási oldal, admin belépés, Ütemező oldal ellenőrzése. Hiba esetén visszaállás: `git checkout <előző commit>` és, ha migráció is futott, visszaállítás a frissítés előtti mentésből (a `Migrator` csak előre fut, CLAUDE.md 3. szabály).

---

## Vállalkozás felfüggesztése és aktiválása

A felfüggesztés a vállalkozás archiválása (`tenants.status = 'archived'`); az aktiválás visszaállítja `active`-ra. Csak operátor végezheti: **Admin → Vállalkozások → (vállalkozás) → Felfüggesztés / Aktiválás** (`POST /admin/tenants/{id}/archive`, `/activate`), vagy operátori Agent API/MCP kapcsolaton a `business_set_status` művelettel (`BusinessService::setStatus()`). Adat nem törlődik.

**Felfüggesztéskor:**

- **A tagok kilépnek.** A tulajdonosok és menedzserek meglévő session-je a következő kérésnél megszűnik: az `AuthMiddleware` minden kérésnél ellenőrzi a tagságot, és archivált vállalkozásnál törli a session-t (D2). Új belépés jelszóval vagy kóddal sem lehetséges, és a vállalkozáshoz szóló, még fel nem használt meghívó sem használható.
- **Az Agent API v2 és MCP tokenek nem vonódnak vissza**, de a tag tokenje nem éri el a vállalkozást: a `PrincipalResolver` a nem operátori principal vállalkozás-listájából kiszűri az archivált vállalkozásokat, így minden rá irányuló hívás `not_found` (HTTP 404) választ kap. Aktiváláskor ugyanezek a tokenek újra működnek, újracsatlakozás nélkül.
- **Az operátori kapcsolat eléri az archivált vállalkozást** (a `PrincipalResolver` operátornál nem szűr státuszra), így olvasni és a státuszt visszaállítani tud. A legtöbb írási művelet viszont archivált vállalkozáson operátornak is `not_found` (`BusinessAccess::tenant()` alapból kizárja az archiváltat); ilyenkor előbb aktiválni kell.
- **A publikus felület 404-et ad:** a foglalási oldal (`/book/{slug}`), a publikus foglalási API (`/api/{slug}/…`), a beágyazási szkript és konfiguráció (`/embed/{slug}.js`, `/api/{slug}/embed-config`), valamint a publikus agent/MCP végpont csak `status = 'active'` vállalkozást szolgál ki.

**Aktiváláskor** a tagok újra be tudnak lépni, a tokenjeik újra elérik a vállalkozást, a publikus oldal és API újra elérhető. A felfüggesztés alatt lejárt meghívók újra kiküldendők.

Ellenőrzés felfüggesztés után: `curl -s -o /dev/null -w '%{http_code}\n' https://<domain>/book/<slug>` → `404`.

---

## Egyedüli tulajdonos elvesztése

**Szabály a kódban:** tulajdonos nem hívhat meg társtulajdonost; a tulajdonos csak menedzsert hívhat meg, más szerepkört a szerver `forbidden` (403) hibával elutasít (`TeamService::invitedRole()`), a felületen nincs is szerepkör-választó. Új tulajdonost csak operátor vehet fel. Az utolsó aktív tulajdonos nem deaktiválható (`last_owner`, 409), és senki nem deaktiválhatja saját magát. Szerepkör-módosító művelet (menedzser → tulajdonos) **nincs** sem a felületen, sem az Agent API-ban.

### A) A tulajdonos csak a jelszavát felejtette el

Ha a postafiókja megvan: a belépőoldalon jelszó-visszaállítás vagy belépési kód. Operátori beavatkozás nem kell.

### B) A tulajdonos elérhetetlen (távozott, elvesztette a postafiókját) — ajánlott út

1. Ha a vállalkozás fel van függesztve, előbb **aktiválni** kell (archivált vállalkozásba operátor sem hívhat meg tagot).
2. Operátorként: **Admin → Vállalkozások → (vállalkozás) → Csapat → Felhasználó meghívása** (`/admin/tenants/{id}/users/invite`). Név, e-mail, szerepkör: **Tulajdonos**.
   - Ha az SMTP be van állítva: „Belépési e-mail küldése most” bekapcsolva. A levélben egyszer használható, 72 óráig érvényes link van; elfogadás után belépési kódot kap a meghívott címre.
   - Ha nincs SMTP: kezdő jelszó megadása; a felhasználónak első belépéskor jelszót kell cserélnie (`force_password_change = 1`). A jelszót biztonságos csatornán kell átadni.
   - Az e-mail cím nem lehet már használatban (`identity_unavailable`, 409).
3. Ha az új tulajdonos aktív, a régi tulajdonos ugyanott **Inaktiválás**-sal letiltható (most már nem ő az utolsó aktív tulajdonos). Session-je és tokenjei a következő kérésnél megszűnnek (D2).

Ugyanez operátori Agent API v2/MCP kapcsolaton: `team_invite` (`role: "owner"`), majd `team_member_set_active` (`is_active: false`). Mindkettő review-köteles művelet.

### C) Meglévő menedzser előléptetése (csak SQL)

Felület és API nincs rá. Ha mégis ez kell (pl. a menedzser már bent van, és nincs működő e-mail), operátori döntés után, **mentés után**, közvetlenül az adatbázisban:

```sql
-- előtte: azonosítók ellenőrzése
SELECT id, name, email, role, is_active FROM business_users WHERE tenant_id = '<tenant_id>';

UPDATE business_users
   SET role = 'owner'
 WHERE id = '<business_user_id>' AND tenant_id = '<tenant_id>' AND role = 'manager' AND is_active = 1;
-- várt: 1 row affected
```

A szerepkör a felhasználó következő kérésénél érvényes (a session szerepköre minden kérésnél az adatbázisból frissül, D2). Hátránya: nem kerül az audit naplóba, ezért a beavatkozást (ki, mikor, miért) külön rögzíteni kell. Ezután a régi tulajdonos a B) 3. lépése szerint deaktiválható.

**Ami nem megoldás:** az `AgentAuth::generateKey()` a legacy Agent API v1 kulcsát hozza létre (D1); felhasználót és szerepkört nem kezel, tulajdonos pótlására nem használható. Új `business_users` sort se szúrjunk be kézzel: a meghívás az `auth_emails` táblába is ír, és a kézi beszúrás ezt kihagyná.

---

## Nyitott kérdések

1. **VPS-szolgáltató és Ubuntu-verzió:** melyik szolgáltató, melyik LTS (22.04 alapból PHP 8.1-et ad; ott külső PHP-csomagforrás kellene, ezt nem írtuk le). Tiltja-e a kimenő SMTP-portokat (ha igen: Resend)?
2. **Levelező szolgáltató:** SMTP (melyik) vagy Resend; a feladó domain és a DKIM-szelektor; ki kapja a DMARC-jelentéseket.
3. **Külső mentési tároló:** szolgáltató, régió, eszköz (`rclone`/`restic`), titkosítási kulcs őrzése, megőrzési idő, költség.
4. **MySQL hangolás 4 GB RAM-hoz:** `innodb_buffer_pool_size` és a PHP-FPM `pm.max_children` értéke mérés nélkül nem adható meg; terheléses próba után kell beállítani.
5. **Monitorozás és riasztás:** uptime-figyelés, a cron és a napi mentés sikertelenségének jelzése, lemezhely — eszköz még nincs kiválasztva.
6. **Felfüggesztett vállalkozás háttérfeladatai:** a már sorba állított e-mailek/emlékeztetők és webhookok kézbesítését a felfüggesztés nem ellenőrzötten befolyásolja; a viselkedést meg kell vizsgálni, mielőtt ügyfélnek ígéretet teszünk.
7. **Hozzáférés-kezelés:** kinek van SSH- és operátori hozzáférése, hol tároljuk a titok-mentést és a cron tokent.
8. **`SOURCE_URL` és a futó verzió:** ha élesben a fork `main`-jétől eltérő kód fut (hotfix), az AGPL §13 miatt annak forrását is közzé kell tenni; a folyamatot (címke/ág a forkban) meg kell határozni.
