# Weboldal-sablon: fodrászat

A `docs/WEBSITE-MODEL.md` (A) változata: ügyfelenként egy statikus, egyoldalas bemutatkozó oldal egy iparági sablonból, a foglalás a DipsBooking foglalási oldalán. A sablon a `sites/fodrasz-template/` könyvtárban van, a platform kódjától független (nem hív PHP-t, nem olvas adatbázist). A platformon semmi nem változott miatta.

## 1. A demó indítása

```bash
make up                       # fejlesztői stack (http://localhost:8080)
make seed                     # csak friss adatbázison kell: telepítési beállítások, operátor
make seed-demo                # "Szalon Minta" (scripts/seed-demo-hairdresser.php)
node sites/fodrasz-template/build.mjs sites/fodrasz-template/examples/szalon-minta.config.json --serve
```

- Weboldal: http://localhost:8090/ · Foglalási oldal: http://localhost:8080/book/szalon-minta
- Admin: http://localhost:8080/admin/login, `tulajdonos@szalon-minta.test` / `DipsTeszt2026`
- A seed csak `APP_ENV=local` mellett fut, ismételhető, és csak a saját vállalkozását (`szalon-minta` slug) és a saját belépését törli/hozza létre újra; a `seed-dev.php` vállalkozásait nem érinti. Kimenete a slug és a foglalási oldal URL-je, az `APP_URL`-ből (ha az `.env`-ben nincs `APP_URL`, `http://localhost:<APP_PORT>`-ot ír és figyelmeztet).
- A szolgáltatásokat, árakat, a nyitvatartást, a csapatot és az elérhetőséget a seed az `examples/szalon-minta.config.json`-ból olvassa, így a weboldal és a foglalási oldal ugyanazt mutatja. A munkatársak beosztása, a szolgáltatás–munkatárs hozzárendelés, a vendégek és a minta foglalások csak a seedben vannak.
- A márkaszínt, a foglalási oldal címét/leírását, a beágyazó gomb feliratát és az engedélyezett beágyazási domaint a seed a `SettingsService`-en át írja, tulajdonosként (ugyanaz az út, mint az admin Beállítások űrlap: validálás, auditnapló). Az engedélyezett domain alapból `szalon-minta.localhost`; más demó-domainhez: `docker compose exec app php scripts/seed-demo-hairdresser.php --embed-domain=demo.pelda.hu`.
- Logót a seed nem tölt fel (a platform csak feltöltött JPEG/PNG/WebP/GIF logót fogad); demó előtt az adminban (Beállítások → Márka) feltölthető.

## 2. Új ügyfél weboldala

Az ügyfél tartalma (szöveg, képek, elérhetőség) nem a platform része: ügyfelenként **a repón kívül**, saját könyvtárban tartsuk (pl. `~/ugyfeloldalak/<ugyfel>/`).

1. **Platform:** a vállalkozás felvétele a platformon (szolgáltatások, munkatársak, nyitvatartás, márkaszín, logó). A slug adja a foglalási címet.
2. **Konfig:** `cp sites/fodrasz-template/site.config.json ~/ugyfeloldalak/<ugyfel>/site.config.json`, a képek ugyanide (pl. `img/` alkönyvtárba).
3. **Kitöltés:** a mezők a 3. pontban. A szolgáltatások neve, ára és időtartama egyezzen a platformon felvettekkel.
4. **Build:** `node sites/fodrasz-template/build.mjs ~/ugyfeloldalak/<ugyfel>/site.config.json --out ~/ugyfeloldalak/<ugyfel>/dist`. A build megáll, ha kötelező mező hiányzik, rossz a formátum, vagy a színek kontrasztja 4.5:1 alatti, és kiírja, mit kell javítani. A kimeneti könyvtárat csak akkor üríti, ha azt korábban is ő hozta létre (`.fodrasz-build` jelölő).
5. **Előnézet:** ugyanez `--serve` kapcsolóval (alapból `http://localhost:8090/`, `--port`, `--host` állítható). Csak helyi előnézetre való, nem éles kiszolgálásra.

## 3. A konfig mezői (`site.config.json`)

| Mező | Kötelező | Leírás |
|---|---|---|
| `name`, `slogan`, `description` | igen | Név; egymondatos szlogen; meta- és megosztási leírás (150–160 karakter) |
| `page_title` | nem | A böngészőfül címe; üresen: „<név> – fodrászat, <város> \| Időpontfoglalás” |
| `site_url` | élesben igen | A weboldal saját címe (`https://szalonneve.hu/`): ebből lesz a canonical, az `og:url` és az abszolút `og:image` |
| `booking_url` | igen | A platform foglalási oldala: **`<a platform APP_URL-je>/book/<slug>`**. Fejlesztésben `http://localhost:8080/book/<slug>`; éles oldalnál a platform éles `APP_URL`-jéből (`https://<platform-domain>/book/<slug>`). A platform minden abszolút linkje az `APP_URL`-ből épül (`docs/DEPLOY-NOTES.md`), ezért a weboldalon is ezt az origint kell használni, nem a szerver más hostnevét. |
| `embed` | igen | `false` (alapértelmezés) vagy `true`: a platform beágyazó szkriptje is az oldalra kerül (4. pont) |
| `currency`, `timezone` | nem | `HUF` (Ft) / `EUR`; az időzóna a „Most nyitva” sorhoz (alap: `Europe/Budapest`) |
| `colors` | igen | `brand` (gombok, kiemelés; egyezzen a platform márkaszínével), `brand_text` (szöveg a márkaszínen), `accent` (díszítés), `background`, `surface` (kártyák), `text`, `muted`; mind `#RRGGBB` |
| `logo`, `og_image`, `og_image_alt` | nem | Képfájlok a konfighoz képest relatív úttal. Megosztási kép: 1200×630 JPEG/PNG; csak `site_url` mellett kerül a fejlécbe |
| `hero` | igen | `title`, `text`, `image` (nem kötelező; üresen SVG-díszítés), `image_alt` |
| `services_intro`, `services[]` | igen | `name`, `description`, `duration_minutes`, `price` (egész, forint) |
| `team_intro`, `team[]` | nem | `name`, `title`, `bio`, `photo` (üresen monogram), `photo_alt` |
| `about` | nem | `title`, `paragraphs[]`, `highlights[]`, `image`, `image_alt` |
| `hours[]` | igen | `{ "day": "monday", "open": "09:00", "close": "19:00" }`; a hiányzó nap zárva. A kijelzés az azonos órájú napokat összevonja („Hétfő–péntek”) |
| `hours_note` | nem | Pl. ünnepnapi eltérés |
| `contact` | igen | `street`, `postal_code`, `city`, `country`, `phone`, `email`, `maps_url` (üresen Google Maps keresőlink a névre és a címre), `directions` |
| `privacy_url`, `social[]`, `footer_note` | nem | Adatkezelési tájékoztató linkje; `{ "label", "url" }` lista; lábléc-megjegyzés |

Képek: helyi fájl kell (JPEG, PNG, WebP, AVIF, SVG); URL-t (külső képszolgáltatást) a build elutasít. Javasolt méret: hős 1000×1200 (álló), rólunk 1200×900, portré 400×400, webre tömörítve (200 KB alatt).

## 4. Foglalás a weboldalon

**Elsődleges: link.** A fejléc, a hős rész, minden szolgáltatás, az elérhetőség-szekció és mobilon az alsó sáv „Időpontfoglalás” gombja a `booking_url`-re mutat. Ott a foglalási oldal teljes: logó, borítókép, címsor, márkaszín, magyar felület.

**Opcionális: beágyazás** (`"embed": true`). A build a `<script src="<platform>/embed/<slug>.js" defer>` címkét teszi az oldalra (a címet a `booking_url`-ből képzi), és a mobil alsó sávot elhagyja, mert a widget saját lebegő gombja ugyanott van. A sablon saját gombjai továbbra is linkek. Korlátok (`docs/WEBSITE-MODEL.md` 1.2, 1.4, 1.6):

- Beágyazva **csak a márkaszín látszik**: a logó, a borítókép és a foglalási oldal címsora nem jelenik meg.
- A widget nem nyitható meg a sablon saját gombjáról (nincs nyilvános `open()`), csak a lebegő gombbal.
- A betűtípus és a sötét/világos téma nem követi a weboldalt; az ablak mobilon kisebb a teljes oldalnál, és belül görget.
- A platformon az `allowed_embed_domains`-be fel kell venni a weboldal hostját (`www.` változat külön sor). Üres lista mellett a gomb megjelenik, de az ablak üres marad.
- A weboldal CSP-je beágyazáskor lazább: a widget `<style>` elemet és inline stílust szúr be, ezért `style-src 'unsafe-inline'`, és a platform originje a `script-src`, `connect-src`, `frame-src` listába kerül. Link módban ezek nincsenek.

### Ellenőrzés a demón (2026-12-02, fejlesztői stack)

| Kérés | Eredmény |
|---|---|
| `GET /book/szalon-minta` | 200; `X-Frame-Options: SAMEORIGIN`, `frame-ancestors 'none'` (a teljes oldal nem ágyazható be, ez így helyes) |
| `GET /book/szalon-minta?embed=1` | 200; nincs `X-Frame-Options`; `frame-ancestors 'self' szalon-minta.localhost` |
| `GET /embed/szalon-minta.js`, `GET /api/szalon-minta/embed-config` | 200, `Access-Control-Allow-Origin: *`; a szkript originje `http://localhost:8080` (`APP_URL`) |

**Következtetés:** a fejlécek a beágyazást a megadott hostról engedik, de a CSP `frame-ancestors` port nélküli hostja csak az alapértelmezett portra illeszkedik (http: 80, https: 443). A helyi előnézet (`http://szalon-minta.localhost:8090`) ezért **tiltott** származás; élesben, `https://<ügyfél-domain>` alatt (443-as port) a beállítás megfelel. Böngészőben nem próbáltuk ki. Helyben a beágyazást nem kerültük meg; a demó a linkes megoldással fut.

Ha a helyi, nem szabványos portú beágyazás kell, két lehetőség van:

1. **Kódváltozás nélkül:** a demóoldal kiszolgálása a 80-as porton (`node build.mjs … --serve --port 80`, ha a port szabad), és `http://szalon-minta.localhost/` megnyitása.
2. **Platform-változtatással** (üzleti logika, csak kifejezett kérésre, tesztekkel és Agent API parity-sorral): az `allowed_embed_domains` fogadjon `host:port` alakot is (`SettingsService::validateChanges` hostnév-regexe), a `BookingPageController::show` pedig így adja tovább a `frame-ancestors`-ba.

## 5. Kiszolgálás

Csak a `dist/` tartalma kerül a szerverre (`index.html`, `styles.css`, `main.js`, `favicon.svg`, `img/`); a `.fodrasz-build` jelölő elhagyható. Nincs futó kód, adatbázis vagy PHP.

```bash
rsync -av --delete --exclude .fodrasz-build ~/ugyfeloldalak/<ugyfel>/dist/ deploy@<szerver>:/var/www/<ugyfel>/
```

Nginx (külön `server` blokk ügyfelenként; a TLS-t `certbot --nginx -d szalonneve.hu -d www.szalonneve.hu` adja, RUNBOOK 6. pont mintájára):

```nginx
server {
    listen 443 ssl;
    http2 on;
    server_name szalonneve.hu www.szalonneve.hu;
    root /var/www/<ugyfel>;
    index index.html;

    # ssl_certificate … (certbot írja be)

    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Permissions-Policy "camera=(), microphone=(), geolocation=()" always;
    # A HTML meta-CSP mellé: a frame-ancestors csak fejlécben hat.
    add_header Content-Security-Policy "frame-ancestors 'none'" always;
    add_header Strict-Transport-Security "max-age=31536000" always;

    location = /index.html { add_header Cache-Control "no-cache" always; }
    location ~* \.(css|js|svg|png|jpe?g|webp|avif)$ {
        add_header Cache-Control "public, max-age=86400" always;
        add_header X-Content-Type-Options "nosniff" always;
    }
    location ~ /\. { return 404; }
    location / { try_files $uri $uri/ =404; }
}

server {
    listen 80;
    server_name szalonneve.hu www.szalonneve.hu;
    return 301 https://$host$request_uri;
}
```

A `location` blokkokban az `add_header` sorok nem öröklődnek a szülőből, ezért a `nosniff` ott újra szerepel. A CSS/JS fájlnevek nem tartalmaznak hash-t: módosítás után legfeljebb egy napig a régi verzió is kiszolgálódhat a böngésző gyorsítótárából.

Éles oldalnál a konfigban: `site_url` = az oldal címe, `booking_url` = a platform éles `APP_URL`-je + `/book/<slug>`. Beágyazás esetén a platformon az `allowed_embed_domains`: `szalonneve.hu` és `www.szalonneve.hu`.

## 6. Mit kérjünk be az ügyféltől

- Vállalkozás neve, a kiírandó cím (utca, irányítószám, város), telefonszám, e-mail-cím; parkolás, megközelítés.
- Nyitvatartás naponként; ünnepnapi szabály.
- Szolgáltatások: név, rövid leírás, időtartam, ár (és mitől tér el az ár).
- Munkatársak: név, megnevezés, 1–2 mondat, portré (és a hozzájárulásuk a név és a fotó megjelenéséhez), ki milyen szolgáltatást végez, ki mikor dolgozik.
- Bemutatkozó szöveg (2–3 bekezdés), 2–4 kiemelés (pl. kártyás fizetés, akadálymentesség).
- Logó (vektoros vagy legalább 512 px), márkaszín(ek), fotók (vendégtér, munka közben), a fotók felhasználási joga.
- Saját domain és ki kezeli a DNS-t; adatkezelési tájékoztató linkje; közösségi oldalak címe.
- Link vagy beágyazás (alapból link), és beágyazásnál a weboldal összes hostneve.

## 7. Ellenőrzőlista minden új oldalhoz

- [ ] Szövegek: név, szlogen, bemutatkozás, munkatársak helyesírása, az ügyfél jóváhagyta.
- [ ] Árak, időtartamok és szolgáltatásnevek egyeznek a platform szolgáltatásaival (`/admin/tenants/<id>/services`).
- [ ] Telefonszám: mobilon a „Hívás” gomb és az elérhetőség-link valóban tárcsáz.
- [ ] E-mail-cím és a térkép-link a helyes címre mutat.
- [ ] Nyitvatartás egyezik a platform nyitvatartásával és munkatársi beosztásával.
- [ ] `booking_url` a platform éles `APP_URL`-jével kezdődik, és megnyitva 200-at ad (`curl -s -o /dev/null -w '%{http_code}' <booking_url>`).
- [ ] Teszt foglalás végig a weboldal gombjáról; megérkezik a visszaigazoló e-mail; a kezelő link működik; a teszt foglalás törölve.
- [ ] Mobil nézet 375 px szélességen (fejléc, hős gomb, alsó sáv, szolgáltatáskártyák, nyitvatartás-táblázat), és asztali nézet.
- [ ] `site_url` kitöltve; megosztási előnézet (cím, leírás, kép) rendben.
- [ ] A build hiba nélkül lefutott (kontraszt-ellenőrzéssel); képek tömörítve, alt szövegekkel.
- [ ] Beágyazásnál: `allowed_embed_domains` minden hostnévvel, a lebegő gomb megnyitja az ablakot, egy foglalás az ablakból is végigmegy.
- [ ] HTTPS működik, a `http://` és a `www` változat átirányít.
