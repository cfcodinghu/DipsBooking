# Weboldal-modell — felmérés

Állapot: felmérés. Az (A) változat első sablonja (fodrászat, linkes foglalással, opcionális beágyazással) elkészült: `docs/WEBSITE-TEMPLATE.md`, `sites/fodrasz-template/`. A felmérés alapja: `develop` (648a33f), kódolvasás alapján; a leírt viselkedést böngészőben nem próbáltuk ki, ahol ez számít, jelölve van.

**Üzleti modell.** Minden ügyfélvállalkozás kap egy saját bemutatkozó weboldalt, amelyen az időpontfoglalás a hangsúlyos elem; a foglalási motor a DipsBooking. A weboldal iparáganként egy sablonból készül, ügyfélenként a szöveg, a képek, a szolgáltatások és a színek cserélődnek.

---

## 1. A meglévő beágyazott mód

### 1.1 Hogyan működik

A beágyazás **script + iframe**: a külső oldalra egy script-címke kerül, ez egy lebegő gombot tesz az oldalra, kattintásra pedig egy iframe-es fedőréteg nyílik a foglalóoldallal.

| Elem | Útvonal | Forrás |
|---|---|---|
| Beágyazási kód (admin: Beállítások → Beágyazás) | `<script src="https://<platform>/embed/<slug>.js" defer></script>` | `app/Application/Settings/SettingsService.php:59-62` |
| Widget-szkript (vanilla JS, nincs függősége) | `GET /embed/{slug}.js`, `Cache-Control: public, max-age=3600`, `Access-Control-Allow-Origin: *` | `app/Controllers/Booking/EmbedController.php:101-270` |
| Widget-konfiguráció (JSON) | `GET /api/{slug}/embed-config`, `max-age=60`, `Vary: Accept-Language`, `ACAO: *` | `EmbedController.php:32-89` |
| Az iframe tartalma | `GET /book/{slug}?embed=1` | `app/Controllers/Booking/BookingPageController.php:101-133`, `templates/booking/page.php` |

Lépések:

1. A szkript (`window.__vbEmbed` jelzővel, egy oldalon egyszer fut) lekéri az `embed-config`-ot.
2. Beszúr egy `position:fixed` gombot (`#vb-embed-btn`) jobb vagy bal alsó sarokba, a vállalkozás márkaszínével és feliratával.
3. Kattintásra fedőréteget (`#vb-embed-overlay`) és benne iframe-et (`#vb-embed-iframe`, `src = /book/{slug}?embed=1`) nyit. Bezárás: X gomb, háttérre kattintás, Escape.
4. Sikeres foglalás után az iframe `postMessage({type: 'booking:confirmed'}, '*')` üzenetet küld (`resources/js/booking/experience.js:226-227`); a szkript ellenőrzi az üzenet originjét, és 1,5 másodperc múlva bezárja a réteget.

Az iframe-ben a foglalóoldal „chromeless” változata fut (`body.vb-embed-mode`): nincs fejléc (borítókép, logó, cím, leírás, lépésjelző), nincs demó-sáv, nincs „Powered by” lábléc (`page.php:59-99, 1332-1339`).

### 1.2 Paraméterek és stílusozhatóság

A vállalkozás által állítható (Beágyazás fül, `SettingsFields.php:78-82`):

| Mező | Hatás |
|---|---|
| `embed_button_label` | A gomb felirata (1–50 karakter) |
| `embed_button_position` | `bottom-right` / `bottom-left` |
| `allowed_embed_domains` | Mely domainek ágyazhatják be az iframe-et (lásd 1.4) |

A márka átvétele:

- **Márkaszín** (`brand_color`): a gomb háttere és az iframe-ben a foglalóoldal kiemelőszíne; a szövegszínt a rendszer WCAG-kontraszt alapján számolja (`BrandColorHelper::derive`).
- **Logó, borítókép, `booking_page_heading`, `booking_page_description`**: beágyazott módban **nem jelennek meg** (a fejléc rejtett). Az `embed-config` ugyan visszaadja a `logo_url`-t, de a szkript nem használja.
- **Nyelv:** a gomb és az iframe ugyanazt a locale-láncot használja (`Locale::resolveForBooking`: felülírás → böngésző `Accept-Language` → vállalkozás alapértelmezése).

Ami **nem** állítható:

- Betűtípus (az iframe a saját Inter fontját tölti), egyedi CSS, sarokkerekítés, méret.
- Az iframe tartalmát a külső oldal nem tudja stílusozni (eltérő origin).
- A sötét/világos téma: az iframe a saját `localStorage` értékét vagy a látogató rendszerbeállítását (`prefers-color-scheme`) követi, nem a külső oldalét — sötét rendszertémájú látogatónál világos weboldalon sötét foglalóablak jelenhet meg (`page.php:46-51`; nem próbáltuk ki).
- A gomb a külső oldal DOM-jában van, ezért a külső oldal saját CSS-sel (`#vb-embed-btn { … !important }`) felülírhatja — ez nem támogatott, de lehetséges.
- Programozott megnyitás: a szkript nem ad nyilvános API-t (pl. `open()`), tehát a külső oldal saját „Foglaljon most” gombja nem tudja megnyitni a fedőréteget. Erre két mód van: link a teljes oldalra (`/book/{slug}`), vagy saját iframe (lásd 1.3).

### 1.3 Mit lehet vele elérni egy külső weboldalból

- **Lebegő gomb + felugró foglalás** (a támogatott mód): bármely oldalon, a script-címke beillesztésével.
- **Saját, oldalba ágyazott iframe** (`<iframe src="https://<platform>/book/<slug>?embed=1">`): a kód nem tiltja, ugyanazok a fejlécek vonatkoznak rá, de az admin felület nem kínálja, és dokumentálva sincs. A magasságot a külső oldalnak kell rögzítenie.
- **Sima link** a teljes foglalóoldalra (`/book/{slug}`): ez fejléccel, logóval, borítóképpel jelenik meg — márka szempontjából ez a leggazdagabb.
- **Konverziókövetés:** a külső oldal maga is figyelheti a `booking:confirmed` üzenetet (a cél `'*'`, csak a típus kerül bele, foglalási adat nem).

A beágyazott foglalás az adatbázisban `source = 'web'`-ként kerül rögzítésre: a `bookings.source` oszlop ismeri az `embed` értéket (`020_create_bookings.php:38`), de a `BookingCommands::channel()` sosem adja (`BookingCommands.php:159-166`). Beágyazott és közvetlen foglalás jelenleg nem különböztethető meg.

### 1.4 Fejlécek: X-Frame-Options, CSP, cookie-k

| Útvonal | X-Frame-Options | CSP `frame-ancestors` | Forrás |
|---|---|---|---|
| `/book/{slug}?embed=1` | nincs | `'self'` + az `allowed_embed_domains` hostjai | `BookingPageController.php:117-133`, `SecurityMiddleware.php:69-91` |
| `/book/{slug}` (nem beágyazott) | `SAMEORIGIN` | `'none'` | `SecurityMiddleware.php:85-91` |
| minden más | `SAMEORIGIN` | `'none'` | `SecurityMiddleware.php:23-24` |

- **Üres domainlista = csak saját domain.** Ha az `allowed_embed_domains` üres, a böngésző minden külső oldalon megtagadja az iframe betöltését. A szkript és a konfiguráció viszont bárhonnan letölthető (`ACAO: *`), a gomb ezért megjelenik, csak kattintás után üres/hibás ablak nyílik. Az `embed-config` visszaadja az `allowed_domains` listát, de a szkript nem ellenőrzi.
- **Domainformátum:** csak teljes hostnév, protokoll és útvonal nélkül; helyettesítő karakter (`*.pelda.hu`) nem megengedett (`SettingsService.php:118-144`). A `pelda.hu` és a `www.pelda.hu` külön sor.
- **Cookie-k:** beágyazott módban a foglalóoldal nem indít sessiont és nem állít cookie-t (CSRF token üres, `BookingPageController.php:104-108`). A foglalás POST-ját az API az `Origin` fejléc alapján fogadja el (az `Origin` hostja egyezzen a `Host` fejléccel, `CsrfMiddleware.php:134-177`). Ezért a harmadik féltől származó cookie-k böngészőoldali tiltása (Safari ITP, Chrome) a foglalást nem akadályozza. A session cookie egyébként `SameSite=Lax`, host-only (`Auth.php:56-63`), cross-site iframe-ben a böngésző nem is küldené.
- **CSP az iframe-ben:** `script-src 'self' 'unsafe-inline'`, `connect-src 'self'`, `img-src 'self' data:` — a foglalóoldal külső erőforrást nem tölt.
- A `/embed/` útvonalat a `robots.txt` tiltja (`SeoController.php:39`).

### 1.5 Az AGPL „Forráskód” link

- A foglalóoldal láblécében a forráskód-link **beágyazott módban is látszik**, a „Powered by” beállítástól függetlenül (`page.php:1341-1344`), beágyazva kisebb, halványabb (`resources/css/booking.css:3188-3193`).
- A cél a `SOURCE_URL` környezeti változó (`app/helpers.php:288-304`); érvénytelen vagy üres értéknél `https://github.com/cfcodinghu/DipsBooking`.
- A lebegő gomb (a külső oldal DOM-jában) nem tartalmaz forráskód-linket; a link az iframe-ben, a platform által kiszolgált oldalon van.

### 1.6 Korlátok

| Terület | Korlát |
|---|---|
| Magasság | A fedőréteg: szélesség `100% − 32px`, max. 460px; magasság `100dvh − 48px`, max. 720px; a tartalom az iframe-en belül görget. Saját iframe-nél nincs automatikus magasságállítás (az iframe csak `booking:confirmed` üzenetet küld, méretet nem). |
| Mobil | A fedőréteg kis képernyőn is működik (`dvh`), de a teljes oldalnál kisebb (16px szél, 24px fent/lent), és az iframe-en belüli görgetés mobilon nehézkesebb lehet (nem próbáltuk ki; a `docs/MOBILE-AUDIT.md` a beágyazott módot nem vizsgálta külön). |
| Márka | Csak egy szín; logó, borítókép, címsor beágyazva nem látszik; betűtípus és téma nem állítható. |
| Cookie / tárhely | Nincs cookie; a téma `localStorage`-ban van, ami harmadik fél iframe-ben a böngésző szerint partícionált. |
| Domainek | Wildcard nincs; minden domainváltozatot fel kell venni; üres lista esetén a beágyazás nem működik külső oldalon. |
| Foglaláskezelés | A visszaigazoló e-mail kezelő linkje (`/book/{slug}/manage/…`) a platform domainjére (`APP_URL`) mutat, nem a beágyazó oldalra. |
| Statisztika | A beágyazott foglalás `source = 'web'`, nem `embed`. |
| Gyorsítótár | A szkript 1 óráig gyorsítótárazott; a gomb felirata/színe az `embed-config`-ból jön (60 s), így a beállítás-változás gyorsan átér. |

---

## 2. Egyedi domain (foglalas.ugyfeldomain.hu vagy saját domain)

### 2.1 Jelenlegi állapot

- A tenant-feloldás kizárólag **slug** alapján történik, az útvonalban: `/book/{slug}`, `/api/{slug}/…`, `/embed/{slug}.js` (`app/routes.php:309-347`). A routing (FastRoute) a `Host` fejlécet nem nézi.
- A `Host` fejlécet ma (a `feature/host-header-fix` után) csak a `CsrfMiddleware::isSameOrigin` használja, az `Origin` összevetéséhez; URL-t nem épít belőle. A korábbi Host-alapú linképítést (`EmbedController::script` widget-origin, `Mailer` feladó-tartalék és „foglaljon újra” link, HTTPS-átirányítás, admin másolható foglalási linkek) `app_url()`-re cseréltük.
- Minden abszolút link (`app_url()`, `Endpoints::baseUrl()`) az `APP_URL`-ből épül. Élesben `APP_URL` nélkül az `app_url()` kivételt dob, a `Host` fejlécre nem esik vissza (`docs/DEPLOY-NOTES.md`, „`APP_URL`”).
- Az Nginx egyetlen `server_name`-et szolgál ki (`docs/RUNBOOK.md` 5. pont), a TLS-t `certbot --nginx -d <domain>` adja (6. pont).
- A session cookie host-only (`domain => ''`), tehát egy második hostnév nem kapja meg az admin session cookie-t.

**Következmény (kódolvasás alapján, nem kipróbálva):** ha az Nginx egy további hostnevet is a platformra irányít, a `https://foglalas.ugyfel.hu/book/<slug>` kódváltoztatás nélkül működne, beleértve a foglalás POST-ját is (az `Origin` és a `Host` ugyanaz). Ugyanezen a hoston viszont minden más útvonal is elérhető lenne (`/admin`, `/login`, más vállalkozások `/book/<más-slug>` oldala).

### 2.2 Mit kellene módosítani

| Terület | Teendő |
|---|---|
| DNS (ügyfél) | Aldomain: `CNAME foglalas.ugyfel.hu → <platform host>`. Saját fődomain (apex): CNAME ott nem lehet, `A`/`AAAA` rekord kell a szerver IP-jére — IP-váltáskor minden ügyfélnél módosítani kell. |
| TLS | Hostnevenként tanúsítvány. Kézzel: `certbot --nginx -d foglalas.ugyfel.hu` (HTTP-01, a DNS-nek már a szerverre kell mutatnia). Sok ügyfélnél automatizálás kell (pl. igény szerinti tanúsítványkiadás reverse proxyval, vagy szkriptelt certbot); a választás nyitott kérdés. |
| Nginx | Ügyfélenként `server` blokk (vagy közös blokk hostnév-listával); `location = /` → átirányítás vagy kiszolgálás a vállalkozás foglalóoldalára; `/admin`, `/login`, `/install`, `/oauth`, `/api/agent`, `/mcp` tiltása az ügyfél-hostokon; **`default_server` blokk, amely minden ismeretlen `Host`-ot eldob** (`return 444`), hogy hamis Host ne érjen el PHP-t. |
| Tenant-feloldás Host alapján | Új `custom_domain` mező (egyedi index, migráció `up`/`down`-nal, `demo-seed.php`, `db_version`). Egy kis feloldó (pl. `TenantResolver::byHost()`), amely **csak ellenőrzött, aktív** domainre ad találatot. Ügyfél-hoston a slug-alapú útvonalak csak a hosthoz tartozó vállalkozást szolgálják ki (a `slug` és a host tenantja egyezzen, különben 404). |
| Linkek | E-mailekben a kezelő- és „foglaljon újra” link: platformdomain vagy ügyféldomain? Ha az ügyféldomain, a `Mailer` és a `CustomerCapability::manageLink` linképítését a tenant domainjére kell állítani. A korábbi `Mailer.php:1911` `HTTP_HOST`-alapú linkje javítva: ma `app_url()`-ből épül (cron alatt is helyes). |
| Beágyazás | `allowed_embed_domains`-be az ügyfél weboldalának hostja; a widget-szkript originje ma az `APP_URL` (platformdomain), ügyfél-hostra csak a 2.5 szerinti ellenőrzött feloldással mutathat. |
| Admin felület | Domain megadása, DNS-ellenőrzés (pl. TXT-rekord vagy a CNAME célja), állapot (függőben / ellenőrzött / tanúsítvány kész). Ha új admin route, a tenant-izolációs teszt (`tests/Support/TenantIsolation.php`) felveszi; Agent API parity-sor is kell. |

### 2.3 Biztonsági kockázatok

- **Host-fejléc hamisítás.** Ha a tenant-feloldás a `Host` fejlécre épül, a kliens azt szabadon küldi. Védelem: az Nginx csak ismert hostneveket enged tovább (`default_server` → 444); az alkalmazás a hostot csak az adatbázisban *ellenőrzöttként* jelölt domainlistával veti össze; ismeretlen hostnál 404, soha nem „alapértelmezett tenant”. Abszolút linket (e-mail, OAuth audience, widget-origin) nem építünk ellenőrizetlen `Host`-ból. Az `EmbedController::script` korábban ezt tette (a szkript 1 óráig nyilvánosan gyorsítótárazható, így CDN/proxy mögött gyorsítótár-mérgezést okozhatott); ma az originje az `APP_URL`. Javítva a `feature/host-header-fix` ágon: minden abszolút link `app_url()`-ből épül, élesben `APP_URL` nélkül hibával áll meg (2.5).
- **Tenant-izoláció.** A Host-alapú feloldás csak a *nyilvános* felületen választ tenantot, és ugyanúgy szűr `tenant_id`-re, mint ma a slug (CLAUDE.md 1–2. szabály). Az admin és az Agent API jogosultsága nem függhet a hostnévtől; az admin csak a platform-domainen fut. Domain-elfoglalás ellen: egy domain csak ellenőrzés (DNS-bizonyíték) után kapcsolódhat tenanthoz, és egy domain egyszerre csak egyhez (egyedi index).
- **Lógó DNS (subdomain takeover).** Ha az ügyfél elhagyja a platformot, de a CNAME megmarad, a rekord a platformra mutat. A tenant törlésekor / domain-eltávolításkor a hostot az Nginxből is ki kell venni, és a domain nem rendelhető automatikusan másik tenanthoz.
- **Session és cookie.** Ügyfél-hoston nem futhat bejelentkezés: a host-only cookie ezt ma is elválasztja, de a `/login` és `/admin` tiltása az Nginxben megakadályozza, hogy egy ügyféldomain admin-belépési oldalt mutasson (adathalász-látszat).
- **HSTS.** `FORCE_HTTPS=true` mellett a válasz `Strict-Transport-Security: …; includeSubDomains` fejlécet küld. Ügyfél-hoston ez az ügyfél aldomainjére és *annak* aldomainjeire vonatkozik — a fődomainre nem, de ezt az ügyféllel tisztázni kell.
- **TLS-automatizálás.** Igény szerinti tanúsítványkiadásnál a kiadást ellenőrzött domainlistához kell kötni, különben bárki tetszőleges hostnévre kérhet tanúsítványt a szerverrel.

### 2.4 Becsült munka

| Szint | Tartalom | Becslés |
|---|---|---|
| Kézi aldomain (kód nélkül) | Operátor ügyfelenként: DNS CNAME, Nginx `server` blokk (`/` → `/book/<slug>`, admin-útvonalak tiltása), `certbot -d`, `default_server` 444 | **kicsi** (ügyfelenként kézi lépések; a kódot nem érinti) |
| Host-alapú feloldás, operátor által felvitt domain | Migráció + `TenantResolver`, host↔slug egyezés-ellenőrzés, `/` a foglalóoldal, e-mail linkek, tesztek (izoláció, hamis Host) | **közepes** |
| Önkiszolgáló egyedi domain | Admin UI, DNS-ellenőrzés, automatikus TLS, Nginx-generálás vagy proxy, domain-eltávolítás, Agent API parity, dokumentáció | **nagy** |

**MVP-be minimálisan:** a kézi aldomain-változat, és csak `foglalas.<ügyfél>.hu` formában (CNAME, apex nélkül), az első néhány ügyfélnél; a `default_server` 444 blokk és az admin-útvonalak tiltása az ügyfél-hostokon kötelező része. Ez a RUNBOOK kiegészítése, kódváltoztatás nélkül. A működést (főleg a foglalás POST-ját és a kezelő linkeket) éles előtt kézzel ki kell próbálni.

### 2.5 Engedélyezett hostok — tervezett kapcsolódási pont (nincs megépítve)

Ma az abszolút URL egyetlen forrása az `app_url()` (`app/helpers.php`), és az csak az `APP_URL`-t ismeri. Egyedi domainnél a hostlistát **ide** kell bekötni, nem az egyes hívókba:

- **Linkek:** egy új, tenant-tudatos építő (pl. `tenant_url(array $tenant, string $path)`), amely a tenant *ellenőrzött* `custom_domain`-jét adja, ha van, különben `app_url($path)`-t. A kérés `Host` fejléce itt sem forrás: a domain az adatbázisból jön, nem a kérésből. Érintett hívók: `Mailer::buildManageUrl`, a „foglaljon újra” link (`renderCancellationEmail`), `CustomerCapabilityRecovery`, a `Mailer.php` `bookingPageUrl`-je.
- **Kérés-oldali ellenőrzés:** a tervezett `TenantResolver::byHost()` (2.2) a bejövő `Host`-ot csak az ellenőrzött domainlistával veti össze; találat nélkül 404. Ez a feloldás, nem linképítés: az `app_url()` ettől függetlenül nem olvassa a `Host`-ot.
- **Widget-origin:** `EmbedController::script` ma `app_url()`; ügyfél-hostról betöltve a `TenantResolver::byHost()` találata adhatja az ügyfél-hostot (a kódban jelölve).
- **Nem változik:** a slug-alapú tenant-feloldás, az admin, az OAuth kibocsátó (`Endpoints::baseUrl()`) és az Agent API a platform `APP_URL`-jén marad.

---

## 3. Három megvalósítási változat

- **(A)** Külön statikus weboldal iparági sablonból (pl. HTML + build-szkript ügyfél-adatfájlból), a foglalás beágyazva vagy aldomainen.
- **(B)** A platform maga szolgálja ki a bemutatkozó oldalt; egyszerű oldalszerkesztő a vállalkozás beállításaiban.
- **(C)** Külső CMS (pl. WordPress) iparági témával, a foglalás beágyazva.

| Szempont | (A) Statikus sablon + beágyazás | (B) Platform szolgálja ki | (C) Külső CMS + beágyazás |
|---|---|---|---|
| Fejlesztési munka | Kicsi–közepes: sablon iparáganként + egy generáló szkript; a platformon nincs változás | Nagy: új adatmodell (oldalak, szekciók, képek), szerkesztő UI, nyilvános renderelés, SEO, i18n, Agent API parity, tenant-izolációs tesztek, migrációk `down`-nal | Kicsi–közepes: téma/child-theme iparáganként; a platformon nincs változás |
| Ügyfélenkénti munka | Közepes: adatfájl kitöltése (szöveg, képek, szolgáltatások, szín), build, feltöltés, domain; a módosítást mi végezzük | Kicsi a beállítás után: az ügyfél maga szerkeszt; a szolgáltatások és színek már a platformon vannak, nem kell kétszer felvinni | Közepes–nagy: CMS-példány vagy multisite-oldal, tartalom, bővítmények; az ügyfél szerkeszthet, de betanítás kell |
| Üzemeltetési teher | Alacsony: statikus fájlok, nincs futó kód; tárhely + TLS | Alacsony többlet: ugyanaz a szerver és mentés; a terhelés a platformra kerül | Magas: CMS- és bővítményfrissítések, mentés, biztonsági javítások ügyfelenként vagy multisite-on |
| AGPL-következmény | A sablon és a statikus oldal külön mű, a beágyazás script-címkéje alapján nem a platform része (jogi megerősítés: nyitott kérdés); a platform forráskód-kötelezettsége változatlan | A szerkesztő és a sablonok a platform részei → AGPL alatt, forrásuk közzéteendő; az ügyféltartalom (szöveg, kép) státusza nyitott kérdés | A CMS (WordPress: GPL) és a platform külön; a platformra ugyanaz vonatkozik, mint (A)-nál; a CMS-témák GPL-kötelezettsége külön kérdés |
| Biztonság | Legkisebb támadási felület (nincs szerveroldali kód az oldalon); a beágyazás meglévő, ismert fejlécekkel | Új nyilvános felület a platformon, ügyfél által bevitt tartalommal (XSS, feltöltések) a foglalási adatok mellett; minden hiba a platformot érinti | A CMS és bővítményei a leggyakoribb támadási célpontok; a foglalási adat nincs rajta, de az ügyfél oldala sérülhet |
| Skálázhatóság | Jó: statikus tárhely/CDN; ügyfélszám nő → a kézi build-munka nő | Jó technikailag (egy kódbázis); az ügyfélszám nem növeli az üzemeltetést | Gyenge–közepes: ügyfelenként frissítendő példány vagy multisite-kockázat |
| Betaníthatóság | Ügyfélnek nincs mit tanulnia (mi módosítunk); munkatársnak egyszerű (adatfájl + parancs) | Ügyfélnek egy felület (foglalás + weboldal ugyanott) | Ügyfélnek külön rendszer (CMS + foglalási admin) |

**Összegzés (nem döntés):** a demóhoz és az első ügyfelekhez (A) a legkisebb kockázat és munka, mert a platformot nem érinti. (B) akkor éri meg, ha az ügyfélszám miatt a kézi frissítés a szűk keresztmetszet, vagy ha a szolgáltatáslista kettős karbantartása gondot okoz. (C) akkor, ha az ügyfelek maguk akarnak szerkeszteni és ezt fizetik; az üzemeltetési teher a legnagyobb.

---

## 4. A legkisebb lépés egy valódi demóhoz (nem megépítve)

Cél: egy leendő ügyfélnek megmutatható, egy iparág bemutatkozó oldala, amelyen a foglalás működik. A platform kódja nem változik.

1. **Iparág kiválasztása** egy olyan foglalási mintával, amely a megcélzott ügyfélkörnek megfelel (pl. `timeslot` minta szolgáltatásokkal és munkatársakkal). A konkrét iparág nyitott kérdés.
2. **Demó-vállalkozás a platformon** egy futó példányon: név, márkaszín, logó, 4–6 szolgáltatás árral és időtartammal, 1–2 munkatárs, nyitvatartás, magyar nyelv, `Europe/Budapest`. Adatvédelmi szöveg és hozzájárulás beállítva, hogy a foglalási folyamat élethű legyen.
3. **Egy statikus HTML-sablon** (egy oldal), az (A) változat szerint: hero (cím, alcím, borítókép, „Időpontfoglalás” gomb), szolgáltatások listája (kézzel, a demó-vállalkozás adataival egyezően), rólunk, elérhetőség/térkép-link, lábléc. Színek CSS-változóban, a márkaszínnel egyezően.
4. **A foglalás beágyazása:** egy kiemelt szekcióban saját iframe `https://<platform>/book/<slug>?embed=1` címmel, rögzített magassággal (pl. 720px), a hero gombja erre a szekcióra görget; mobilon a gomb a teljes foglalóoldalra (`/book/<slug>`) mutat. Alternatíva: a hivatalos widget-szkript (lebegő gomb). A választásnál figyelembe kell venni, hogy a widget nem nyitható meg a sablon saját gombjáról (1.2).
5. **Engedélyezett domain:** a demóoldal hostja az `allowed_embed_domains`-be (www-változat külön).
6. **Ellenőrzés kézzel:** asztali és mobil böngésző (Safari is, a cookie-mentes működés miatt), egy teljes foglalás, a visszaigazoló e-mail, a lemondó/kezelő link, a forráskód-link láthatósága az iframe-ben.

Ami ehhez **nem** kell: egyedi domain a foglaláshoz, platform-kódváltoztatás, oldalszerkesztő. A sablon helye (repó, tárhely) és a demóoldal domainje nyitott kérdés.

---

## 5. Nyitott kérdések

1. Melyik iparággal induljon az első sablon, és melyik foglalási mintát használja?
2. Hol fusson a demóhoz a platform (van-e már éles vagy staging példány), és milyen domainen?
3. Hol legyen a statikus weboldal-sablon forrása (ebben a repóban vagy külön), és hol legyenek kiszolgálva az ügyféloldalak?
4. Ki szerkeszti az ügyféloldal tartalmát módosításkor: mi vagy az ügyfél? Ez dönti el az (A)/(B)/(C) választást.
5. Az ügyfél saját domainje alatt fut-e a weboldal (pl. `ugyfel.hu`), és ki kezeli a DNS-t?
6. Kell-e a foglalásnak saját aldomain (`foglalas.ugyfel.hu`), vagy elég a beágyazás a weboldalon?
7. Az e-mailekben lévő kezelő linkek a platform domainjére vagy az ügyféldomainre mutassanak?
8. AGPL: jogi megerősítés kell arra, hogy a beágyazó statikus oldal / CMS-téma nem minősül a platform származékos művének, illetve (B) esetén mi a státusza az ügyfél által bevitt tartalomnak és a sablonoknak.
9. Kell-e a beágyazott foglalásokat megkülönböztetni a statisztikában (`source = 'embed'`)? Ez üzleti logika-változás, csak kifejezett kérésre.
10. Elfogadható-e, hogy beágyazva nem látszik a logó és a borítókép, és a téma nem követi a weboldalét, vagy ez a demóhoz már változtatást igényel?
11. TLS-automatizálás eszköze, ha az egyedi domain túlnő a kézi változaton (jelenleg certbot + Nginx).
12. Árazás: a weboldal része-e az előfizetésnek, vagy külön szolgáltatás? (A változat-választást befolyásolja.)
