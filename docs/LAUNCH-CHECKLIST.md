# Élesítési ellenőrzőlista — az első éles ügyfél előtt

Az első éles ügyfél (vállalkozás) bekapcsolása előtt elvégzendő tételek. A lista a repó dokumentumaiból készült: `docs/RUNBOOK.md` (a továbbiakban RB), `docs/DEPLOY-NOTES.md`, `docs/KNOWN-ISSUES.md`, `docs/MOBILE-AUDIT.md`, `docs/I18N-NOTES.md`, `docs/DECISIONS.md`. A végrehajtás lépései a forrásban vannak; itt csak a tétel, a felelős, a kész-feltétel és a blokkolás szerepel.

Oszlopok:

- **Végzi:** *Fejlesztő* = a repóban, feature ágon, PR-ral (Claude Code vagy a fejlesztő); *Üzemeltető* = a szerveren, a szolgáltatóknál, DNS-ben vagy szerződésben.
- **Blokkol:** *Igen* = enélkül az első éles ügyfél nem indulhat; *Nem* = indulás után is pótolható; *Nyitott* = a dokumentumokból nem dönthető el, lásd a **Nyitott kérdések** megfelelő pontját.

Jogi és adatvédelmi tételeknél (F) a lista csak jelzi a teendőt, tartalmi vagy jogi tanácsot nem ad.

---

## A) Szerver és hálózat

| # | Tétel | Végzi | Kész-feltétel | Blokkol | Forrás |
|---|---|---|---|---|---|
| A1 | VPS és Ubuntu LTS kiválasztása, PHP 8.3 elérhetősége | Üzemeltető | `php -v` 8.3+ a szerveren | Igen | RB 1–2, NyK 1 |
| A2 | Rendszerfrissítés, rendszer-időzóna UTC | Üzemeltető | `timedatectl` → UTC | Igen | RB 1.1 |
| A3 | Külön `<deploy>` felhasználó, SSH-kulcs, root- és jelszavas SSH tiltva | Üzemeltető | `sshd_config`: `PermitRootLogin no`, `PasswordAuthentication no`; jelszóval nem lehet belépni | Igen | RB 1.2 |
| A4 | Tűzfal: csak SSH, HTTP, HTTPS; MySQL kívülről nem érhető el | Üzemeltető | `ufw status` csak ezt mutatja; a 3306 kívülről zárt | Igen | RB 1.3 |
| A5 | Automatikus biztonsági frissítések | Üzemeltető | `unattended-upgrades` telepítve és bekapcsolva | Igen | RB 1.4 |
| A6 | 2 GB swap | Üzemeltető | `swapon --show` mutatja, `/etc/fstab`-ban szerepel | Nem | RB 1.5 |
| A7 | PHP-kiterjesztések és `90-dipsbooking.ini` (FPM és CLI), `display_errors = Off` | Üzemeltető | A `php -m` szűrő mind a 9 sort kiírja; az ini mindkét `conf.d`-ben él | Igen | RB 2 |
| A8 | Nginx vhost, docroot a `public/`, domain gyökerén | Üzemeltető | `nginx -t` hibátlan, a `default` site eltávolítva | Igen | RB 5 |
| A9 | Feltöltés-védelem (`location ^~ /uploads/`) | Üzemeltető | `https://<domain>/uploads/teszt.php` → **403**, a tesztfájl törölve | Igen | DEPLOY-NOTES, RB 5 |
| A10 | DNS A/AAAA rekord, Let's Encrypt tanúsítvány, HTTP→HTTPS átirányítás | Üzemeltető | `dig +short <domain>` a VPS IP-je; `certbot renew --dry-run` sikeres | Igen | RB 6.1–6.2 |
| A11 | Fájljogok: `storage`, `public/uploads` → `www-data`; `storage/keys` 700; telepítés után a projektkönyvtár írásjoga visszavéve; `.env` 640 | Üzemeltető | A RB 4. pont szerinti tulajdonos és jogok | Igen | RB 4, 6.4 |
| A12 | MySQL/PHP-FPM hangolás 4 GB RAM-hoz | Üzemeltető | Az éles MySQL `innodb_buffer_pool_size` értéke a 4 GB-os szerverhez igazítva (kb. 1 GB). A terheléses próba (és utána a `pm.max_children`) a második vagy harmadik ügyfél előtt | Nem (döntés, 2026-12-01) | RB NyK 4 |
| A13 | Monitorozás és riasztás (uptime, cron, mentés, lemezhely) | Üzemeltető | Indulásig két feltétel: (1) az üzemeltető naponta ellenőrzi az Ütemező oldalt (a cron legutóbbi futása) és a mentési naplót (`storage/logs/backup.log`); (2) egy külső uptime-figyelő figyeli a főoldalt. A teljes riasztás később. **Figyelem:** ha a cron leáll, a foglalások létrejönnek, de az e-mail értesítések és az emlékeztetők **némán elmaradnak** (RB 9), ezért a napi ellenőrzés nem hagyható ki | Nem, a két feltétellel (döntés, 2026-12-01) | RB NyK 5 |
| A14 | Hozzáférések: ki kap SSH- és operátori hozzáférést | Üzemeltető | A `docs/ACCESS-REGISTER.md` kitöltve: minden hozzáférés (SSH, operátori fiók, adatbázis, tárhely, DNS, e-mail szolgáltató) személlyel, kezdő dátummal, móddal és ellenőrzővel | Igen (döntés, 2026-12-01) | RB NyK 7 |

## B) Alkalmazás-konfiguráció

| # | Tétel | Végzi | Kész-feltétel | Blokkol | Forrás |
|---|---|---|---|---|---|
| B1 | Kód a fork `main` ágáról (`git clone --branch main`) | Üzemeltető | `git status -sb` → `## main...origin/main`, tiszta munkafa | Igen | RB 4 |
| B2 | Telepítő varázsló lefutott (adatbázis, migrációk, operátori fiók) | Üzemeltető | Operátori belépés működik; létezik a `storage/keys/agent-payload.key` | Igen | RB 6.3 |
| B3 | `APP_ENV=production` kézzel beírva (a varázsló nem írja) | Üzemeltető | A `.env`-ben szerepel | Igen | RB 7, 11 |
| B4 | `APP_DEBUG=false`, `APP_TIMEZONE=UTC`, `APP_LOCALE=hu`, `FORCE_HTTPS=true` | Üzemeltető | A `.env` a RB 7. pont mintájával egyezik | Igen | RB 7 |
| B5 | `APP_URL=https://<domain>`, csak origin (útvonal nélkül) — **kötelező**: nélküle élesben minden linképítés hibát dob, a `Host` fejlécre nincs visszaesés (host-fejléc mérgezés elleni védelem) | Üzemeltető | A `.env`-ben szerepel; egy hamis `Host` fejléccel kért belépési link e-mailje is `https://<domain>`-ra mutat | Igen | RB 7, DEPLOY-NOTES „`APP_URL`” |
| B6 | `SOURCE_URL` a ténylegesen futó kód forrására mutat (AGPL §13) | Üzemeltető | Az admin oldalsáv és a foglalási oldal lábléce a fork elérhető forrására visz | Igen | RB 7, CLAUDE.md 6. szabály |
| B7 | `AGENT_API_V1_ENABLED` nincs bekapcsolva | Üzemeltető | `https://<domain>/api/agent/v1/schema` → 404 | Igen | D1 |
| B8 | `TRUSTED_PROXIES` csak reverse proxy / CDN esetén | Üzemeltető | Proxy nélkül nincs beállítva | Nem | RB 7 |
| B9 | Titkok: DB-jelszó generálva; `agent-payload.key` létrejött; a cron token az Ütemező oldalon generálva | Üzemeltető | Mindhárom megvan; titok nem került ticketbe, naplóba, chatbe | Igen | RB 7 |
| B10 | A seed és a demo soha nem fut: nincs `.demo`; `seed-dev.php`, `demo-seed*.php`, `test-isolated.php`, `make` nem fut a szerveren | Üzemeltető | `ls -a` nem mutat `.demo`-t; a telepítési jegyzőkönyvben nincs ilyen parancs | Igen | RB 4, 7 |
| B11 | Cron 5 percenként (`/cron/run?token=…`), a crontab mások által nem olvasható | Üzemeltető | Az Ütemező oldalon a legutóbbi futás ideje frissül | Igen | RB 9 |
| B12 | Folyamat arra, ha élesben a `main`-től eltérő kód (hotfix) fut: annak forrása is közzétéve | Fejlesztő + Üzemeltető | Leírt folyamat (címke/ág a forkban) | Nem — induláskor a `main` fut (B1), a forrását a B6 közzéteszi; a folyamat az első hotfix előtt kell | RB 7, NyK 8 |
| B13 | `X-Forwarded-Proto` megbízhatósága: a `Request::isSecure` ennek a fejlécnek ellenőrzés nélkül hisz | Üzemeltető | Az alkalmazás csak az Nginxen át érhető el (a PHP-FPM unix socketen vagy csak localhoston / belső hálózaton hallgat); az Nginx mindig felülírja az `X-Forwarded-Proto` és `X-Forwarded-For` fejlécet (`fastcgi_param HTTP_X_FORWARDED_PROTO $scheme;`, `fastcgi_param HTTP_X_FORWARDED_FOR $remote_addr;`), a klienstől kapottat nem továbbítja — a DEPLOY-NOTES Nginx példája szerint | Igen | DEPLOY-NOTES „`X-Forwarded-Proto`”, RB 5 |
| B14 | Kulcs- és naplófájlok jogosultsága: a `storage/keys/agent-payload.key` és a `storage/logs` a PHP-FPM felhasználójáé (`www-data`); a telepítés és minden migráció (`sudo -u www-data php scripts/migrate.php`) ugyanezen felhasználóként fut; a payload-kulcs mentése külön, titkosított helyen, nem a napi mentéssel egy archívumban | Üzemeltető | `ls -l storage/keys storage/logs`: tulajdonos `www-data`, `storage/keys` 0700, a kulcs 0600; egy próbafoglalás 201-et ad, a naplóban nincs `payload_key_missing`; a kulcs titkosított mentése megvan, és a `scripts/backup.sh` archívuma nem tartalmazza (kulcs nélkül a titkosított adatok nem olvashatók vissza) | Igen | RB 4, 10, 12; DEV-SETUP „Gyakori hibák” |

## C) Adatbázis

| # | Tétel | Végzi | Kész-feltétel | Blokkol | Forrás |
|---|---|---|---|---|---|
| C1 | `dipsbooking` adatbázis `utf8mb4_unicode_ci`-vel; `mysql_secure_installation` lefutott | Üzemeltető | Az adatbázis létezik a megadott karakterkészlettel | Igen | RB 3 |
| C2 | Szűk jogú alkalmazás-felhasználó: jog **csak** a saját adatbázisán (`dipsbooking.*`), globális jog nélkül, csak `localhost`-ról. A `restore.sh` dump-szűrője mintaalapú; a valódi védelmet ez a jogkör adja | Üzemeltető | `SHOW GRANTS FOR 'dipsbooking'@'localhost';` csak `USAGE ON *.*` és `… ON dipsbooking.*` sort mutat | Igen | RB 3, 11 „Ismert korlátok” |
| C3 | A `restore.sh` ugyanezzel a felhasználóval fut (a `.env` `DB_*` értékeiből) | Üzemeltető | A visszaállítási próbában (E4) nem kell más (pl. root) felhasználó | Igen | RB 11 |

## D) E-mail

| # | Tétel | Végzi | Kész-feltétel | Blokkol | Forrás |
|---|---|---|---|---|---|
| D1 | Levelező szolgáltató kiválasztása: SMTP vagy Resend (ha a VPS a kimenő SMTP-portokat tiltja: Resend) | Üzemeltető | Döntés rögzítve | Igen | RB 8, NyK 1–2 |
| D2 | Beállítás az **Admin → Rendszerbeállítások → E-mail** oldalon; feladó a saját domainen, a domain a szolgáltatónál hitelesítve | Üzemeltető | A szolgáltató felülete a domaint hitelesítettnek mutatja | Igen | RB 8 |
| D3 | SPF: egyetlen SPF rekord, benne a szolgáltató `include:`-ja | Üzemeltető | `dig TXT <domain>` egy `v=spf1` rekordot ad | Igen | RB 8 |
| D4 | DKIM a szolgáltató szelektorával | Üzemeltető | A rekord a szolgáltató felületéről másolva, ott ellenőrzöttként jelenik meg | Igen | RB 8 |
| D5 | DMARC: kezdésnek `p=none` jelentés-címmel; később `p=quarantine` | Üzemeltető | `dig TXT _dmarc.<domain>` mutatja; a jelentések címzettje kijelölve | Igen (`p=none`) / Nem (`quarantine`) | RB 8, NyK 2 |
| D6 | Kézbesítési próba | Üzemeltető | Tesztlevél az admin felületről; a fogadó fejlécben `spf=pass`, `dkim=pass`, `dmarc=pass` | Igen | RB 8 |

## E) Mentés

| # | Tétel | Végzi | Kész-feltétel | Blokkol | Forrás |
|---|---|---|---|---|---|
| E1 | Napi `scripts/backup.sh` cron (`--retention-days 14`), a `storage/backups` írható | Üzemeltető | Másnap reggel van friss archívum, a `backup.log` hibátlan | Igen | RB 10 |
| E2 | Külső, titkosított tárolás más szolgáltatónál/régióban; a szerver csak írhat, nem törölhet; hosszabb megőrzés a helyinél | Üzemeltető | Az aznapi archívum megvan a külső tárolón | Igen | RB 10, NyK 3 |
| E3 | Titok-mentés: `.env` és `storage/keys/` titkosítva, a napi mentésektől külön; a cron token helye rögzítve | Üzemeltető | A titok-mentés visszafejthető, a helye dokumentált | Igen | RB 10, NyK 7 |
| E4 | Visszaállítási próba **tiszta szerveren** (nem az élesen): letöltés a külső tárolóról + titok-mentés → `restore.sh` üres célba | Üzemeltető | `db_version` egyezik a `MANIFEST`-tel; foglalás- és ügyfélszám, logó, webhook-titok szúrópróba rendben; időtartam rögzítve | Igen | RB 11 |
| E5 | Havi visszaállítási próba és minden nagyobb frissítés előtt | Üzemeltető | Naptárba felvéve, az eredmények rögzítve | Nem | RB 11 |

## F) Jogi és adatvédelmi

A repóban ezekhez nincs dokumentum. A tételek csak jelzések; a tartalmukról szakember dönt.

| # | Tétel | Végzi | Kész-feltétel | Blokkol | Forrás |
|---|---|---|---|---|---|
| F1 | Adatkezelési tájékoztató (az üzemeltetőé és a foglalási oldalt használó vállalkozásé) | Üzemeltető (jogi szakemberrel) | Elkészült, elérhető; a foglalási oldalon a helye eldöntve | Igen — adatfeldolgozóként személyes adatot kezelünk, adatkezelési tájékoztató kell; jogi átnézés szükséges (jogi tanácsot nem adunk) | — (NyK 4) |
| F2 | Adatfeldolgozói szerződés minden ügyfél-vállalkozással | Üzemeltető (jogi szakemberrel) | Az első ügyféllel aláírva | Igen — adatfeldolgozóként személyes adatot kezelünk, adatfeldolgozói szerződés kell; jogi átnézés szükséges (jogi tanácsot nem adunk) | — (NyK 4) |
| F3 | ÁSZF a szolgáltatáshoz | Üzemeltető (jogi szakemberrel) | Elkészült, az első ügyfél elfogadta | Igen — adatfeldolgozóként személyes adatot kezelünk; jogi átnézés szükséges (jogi tanácsot nem adunk) | — (NyK 4) |
| F4 | Egészségügyi adat (pl. egészségügyi szolgáltató ügyfél) esetén a külön követelmények felmérése | Üzemeltető (jogi szakemberrel) | Írásos döntés: az első ügyfél kezel-e ilyen adatot, és ha igen, mi szükséges | Igen — egészségügyi adatnál külön követelmények vonatkoznak; jogi átnézés szükséges (jogi tanácsot nem adunk) | — (NyK 5) |
| F5 | AGPL §13: a módosított forrás elérhető a hálózati felhasználóknak | Üzemeltető | B6 kész | Igen | CLAUDE.md 6. szabály, RB 7 |

## G) Próbák az éles szerveren

Minden tétel előfeltétele az A–E csoport „Igen” tételeinek teljesülése. Végzi mindegyiket: **Üzemeltető**.

| # | Próba | Kész-feltétel | Blokkol | Forrás |
|---|---|---|---|---|
| G1 | Belépés | Operátori belépés HTTPS-en működik; jelszó-visszaállító levél megérkezik | Igen | RB 6, 11.5 |
| G2 | Új vállalkozás létrehozása | Létrejön `Europe/Budapest` időzónával és `HUF` pénznemmel; a foglalási minta a helyes (létrehozás után nem módosítható, D3); a `/book/<slug>` oldal betölt | Igen | CLAUDE.md 5. szabály, I18N-NOTES 4, D3 |
| G3 | Meghívó e-mail | Tulajdonosi meghívó kiküldve; a levél megérkezik (`spf/dkim/dmarc=pass`); a link a helyes domainre visz; elfogadás után a meghívott belép | Igen | RB „Egyedüli tulajdonos” B), 8 |
| G4 | Foglalás | Foglalás a publikus oldalon; a visszaigazoló e-mail legfeljebb ~5 percen belül megérkezik (cron); a foglalás az adminban látszik | Igen | RB 9 |
| G5 | Felfüggesztés és aktiválás (próba-vállalkozáson) | Felfüggesztés után `/book/<slug>` → **404**, a tag session-je megszűnik; aktiválás után minden újra működik | Igen | RB „Vállalkozás felfüggesztése” |
| G6 | Mentés-visszaállítás | Az éles szerveren futtatott `backup.sh` archívuma a külső tárolóra kerül, és egy tiszta szerveren (E4) visszaállítható. Az éles adatbázisra **nem** állítunk vissza próbaként | Igen — visszaállítási próba nélkül nincs érvényes mentés | RB 11 |
| G7 | Próbaadatok takarítása | A próba-vállalkozás(ok) archiválva vagy eltávolítva, mielőtt az első ügyfél adatai bekerülnek | Nyitott | NyK 6 |

---

## Nyitott kérdések

A dokumentumokból nem eldönthető tételek. Lezárásuk után a fenti táblázat „Nyitott” értéke „Igen”-re vagy „Nem”-re változik. **Dönt:** *fejlesztő* (Claude Code / a fejlesztő), *üzemeltető* vagy *jogász*.

1. **A14 — Hozzáférés-nyilvántartás és az adatfeldolgozói szerződés.** A blokkolás eldöntve (Igen), a sablon: `docs/ACCESS-REGISTER.md`. Nyitott: megfelel-e a nyilvántartás tartalma és ellenőrzési rendje annak, amit az adatfeldolgozói szerződés (F2) és az adatvédelmi kötelezettségek megkövetelnek? **Dönt:** jogász.
2. **Felfüggesztés és sorban álló értesítések (RB NyK 6):** a felfüggesztés előtt sorba állított e-mailek és webhookok sorsa nem ellenőrzött. Kell-e vizsgálni az első ügyfél előtt, vagy elég, ha nem teszünk róla ígéretet? **Dönt:** üzemeltető; a vizsgálatot a fejlesztő végzi.
3. **Mobil nyitott tételek (MOBILE-AUDIT):** a heti/havi naptárnézet 375 px-en olvashatatlan, több gomb 44 px alatt van. Blokkolja-e az első ügyfelet, ha a személyzet telefonról használja az admint? **Dönt:** üzemeltető; a javítást a fejlesztő végzi.
4. **Jogi dokumentumok (F1–F3):** a blokkolás eldöntve (Igen). Nyitott: ki készíti el őket, és az alkalmazásban kell-e hozzájuk link (az fejlesztői feladat lenne, új fordítási kulcsokkal). **Dönt:** jogász (tartalom), üzemeltető (link).
5. **Egészségügyi adat (F4):** a blokkolás eldöntve (Igen). Nyitott: az első ügyfél ágazata, és hogy a foglaláshoz kér-e be egészségügyi adatot; ha igen, mik a külön követelmények. **Dönt:** üzemeltető (ágazat), jogász (követelmények).
6. **Próbaadatok (G7):** a próbákhoz külön próba-vállalkozás készül-e, és a próbák után archiválni vagy törölni kell (a felfüggesztés adatot nem töröl, RB)? Blokkolja-e az első ügyfelet, ha a próbaadatok az éles adatbázisban maradnak? **Dönt:** üzemeltető.
7. **Bizonytalan magyar fordítások (I18N-NOTES):** az anyanyelvi átnézés (pl. „Az Ön asztalfoglalása” a capacity mintánál, „Ügyfél ekkortól”, a `validation.*` mondatok) és a márkanév („VoxelBooking” a belépő- és OAuth-oldalon) kérdése az első ügyfél előtt lezárandó-e? Ki nézi át? **Dönt:** üzemeltető.
8. **Angol szövegek a felületen (I18N-NOTES 1, 3):** a foglalási oldal naptár-exportjának beégetett angol leírása és a 17 angol JSON-hibaüzenet. Blokkolja-e az indulást? **Dönt:** üzemeltető; a javítást a fejlesztő végzi.
9. **KI-1 (flaky `RescheduleEndpointTest`):** a hipotézis szerint tesztadat-maradvány okozza, de ez nem bizonyított, így alkalmazáshiba sem zárható ki teljesen. Kell-e kivizsgálni az első ügyfél előtt? **Dönt:** fejlesztő.
10. **Operátori fiókok és felhasználói hozzáférés:** ki lesz az első ügyfél tulajdonosi fiókjának meghívója, és SMTP hiányában a kezdő jelszó átadásának biztonságos csatornája (RB „Egyedüli tulajdonos” B) 2.)? **Dönt:** üzemeltető.
