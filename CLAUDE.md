# CLAUDE.md — DipsBooking

DipsBooking a [NowSquare/VoxelBooking](https://github.com/NowSquare/VoxelBooking) (AGPL-3.0-only) forkja: self-hosted, multi-tenant foglalási rendszer négy foglalási mintával (timeslot, resource, capacity, event). Kiinduló verzió: **1.3.0** (`VERSION`).

## Stack

| Réteg | Technológia |
|---|---|
| Backend | PHP 8.3+ (`declare(strict_types=1)`), saját mikro-framework (`app/Engine`), nincs Laravel/Symfony |
| Adatbázis | MySQL 8.0+ (CI: 8.0 és 8.4), PDO + prepared statementek, nincs ORM; demo módban SQLite (`storage/demo/demo.db`) |
| Frontend | Alpine.js 3 (`@alpinejs/csp` build), Tailwind CSS 4, Lucide ikonok |
| Build | Vite 6 → `public/assets/` (commitolva van, élesben nincs Node) |
| Tesztek | PHPUnit 11 (Unit + Integration), Vitest 4 (JS, jsdom), Python audit szkriptek |
| Fő Composer csomagok | fast-route, phpmailer, php-rrule, ulid, league/oauth2-server, opis/json-schema |

A `vendor/` és a `public/assets/` **commitolva van** — függőség vagy frontend forrás változásakor frissíteni és commitolni kell őket (a CI `git diff --exit-code -- public/assets`-sel ellenőrzi).

## Könyvtárstruktúra

```
app/
  bootstrap.php, routes.php, helpers.php   Belépés, útvonalak (FastRoute), globális helperek (__(), e(), …)
  Engine/          Framework mag: App, Router, Request/Response, Database, Migrator, Locale,
                   View, Auth, Mailer, Outbox, VenueDateTime, *Calculator (foglalási motor)
  Application/     Alkalmazási műveletek domainenként (Bookings, Business, Catalog, Customers,
                   Privacy, Settings, …) — közös UI/Agent API/MCP réteg; Shared/Access.php a jogosultság
  Agent/           Agent API v2, MCP szerver, OAuth (PKCE), műveleti regiszter, ráta-limitek
  Controllers/     Admin/, Booking/, Auth/, AgentApi/, Mcp/, OAuth/, Install/ …
  Middleware/      Auth, CSRF, Security, Throttle, Demo, Installed, AgentAuth/Cors
  Migrations/      NNN_leiras.php — mindegyik SQL utasítás-tömböt ad vissza
  Models/          Booking, Customer, Tenant (ORM nélkül)
config/            locales.php (locale-regiszter), currencies.php
lang/<locale>/     Fordítási fájlok (lang/hu/ és lang/en/)
public/            Web root: index.php, assets/ (Vite kimenet), uploads/
resources/         Tailwind és Alpine forrás (css/, js/admin, js/booking)
templates/         PHP nézetek (admin/, booking/, auth/, install/, partials/)
storage/           logs/, cache/, sessions/, keys/ (titkosító kulcs!), demo/
scripts/           Teszt-futtatók, auditok, release eszközök
tests/             Unit/, Integration/ (+ Transport/), Support/, Fixtures/, js/, scripts/
docs/agent-api/    Agent API release jegyzetek, parity ledger, bizonyítékok
sites/             Statikus ügyfél-weboldal sablonok, a platformtól függetlenül (docs/WEBSITE-TEMPLATE.md)
demo-seed.php      SQLite demo DB újragenerálása (sémának tükröznie kell a migrációkat)
```

## Futtatás

```bash
composer install
npm install
cp .env.example .env      # DB_* kitöltése; vagy az első látogatáskor a telepítő varázsló írja meg
npm run build             # éles assetek → public/assets/
npm run dev               # Vite HMR (http://localhost:5173)
```

Web szerver (Herd/Valet, Apache vagy Nginx) document root-ja a `public/` legyen; az alkalmazás csak domain/subdomain gyökerén fut, alkönyvtárban nem. Demo mód: `touch .demo` / `rm .demo`.

### Docker (ajánlott lokális környezet)

```bash
make up        # .env létrehozása .env.example-ből, PHP 8.3-fpm + Nginx + MySQL 8 + Mailpit indítása
make seed      # migrációk + "Teszt Vállalkozás A/B" (scripts/seed-dev.php, csak APP_ENV=local)
make seed-demo # "Szalon Minta" fodrász-demó (scripts/seed-demo-hairdresser.php, make seed után)
make migrate   # függő migrációk futtatása (scripts/migrate.php)
make test      # PHPUnit eldobható MySQL-en (tools konténer saját Docker daemonnal, dind)
make lint      # php -l minden PHP fájlra + PHPStan (level 5, phpstan-baseline.neon)
make shell / make logs / make down
```

App: http://localhost:8080 · Mailpit: http://localhost:8025 · MySQL a hostról: `127.0.0.1:3307`. Seed fiókok (jelszó: `DipsTeszt2026`): `admin@dipsbooking.test` (operátor), `tulajdonos@teszt-a.test`, `menedzser@teszt-a.test`, `tulajdonos@teszt-b.test`, `menedzser@teszt-b.test`. A munkatársak `staff` rekordok, a VoxelBooking-ban nincs saját belépésük. Windows-on a `make` Git Bash-ből vagy WSL-ből fut. A PHPStan a `tools/phpstan/` alatt külön van telepítve, a commitolt `vendor/` nem változik; a baseline csak akkor generálható újra (`make phpstan-baseline`), ha egy bejegyzést javítottunk.

## Tesztek és ellenőrzések

```bash
# PHP — CSAK eldobható adatbázison (Docker szükséges). Sosem a fejlesztői/éles DB-n.
php scripts/test-isolated.php --mysql-image=mysql:8.0
php scripts/test-isolated.php --mysql-image=mysql:8.0 --filter BookingFlowTest   # PHPUnit argumentumok átadhatók
php scripts/test-isolated.php --upgrade-check --mysql-image=mysql:8.0             # upgrade/visszaállítás próba
php scripts/test-isolated.php --keep --serve                                      # futó példány kézi vizsgálathoz

# JS
npm test

# Statikus auditok (a CI is futtatja)
php scripts/check-agent-parity.php --check-render   # UI ↔ Agent API parity ledger
python3 scripts/audit-i18n.py --include-api         # minden UI szöveg fordításon keresztül megy
python3 scripts/audit-css-tokens.py                 # csak kanonikus design tokenek a CSS-ben
```

A fenti PHPUnit-parancsok helyben csak kifejezett kérésre futnak; a szabályt a „Munkafolyamat és tesztelés” szakasz adja meg.

A tenant-izoláció (`--group tenant-isolation`) a CI-ban külön, kötelező job (`verify.yml` → „Tenant isolation (required)”): cross-tenant admin route-mátrix a route-listából generálva, visszavont tagság session-nel, Agent API v1 kulcs-kötés, a 043-as migráció upgrade-próbája. Új admin route-ot a `tests/Support/TenantIsolation.php` automatikusan felvesz; ismeretlen `{id}` szegmensnél, vagy ha egy új route csak a saját fiókra hat, a teszt bukik, amíg ott fel nem veszed.

Részletek és parancsok: `docs/DEV-SETUP.md`. Ismert, nem javított tesztbukások: `docs/KNOWN-ISSUES.md`.

A `tests/bootstrap.php` szándékosan nem tölti be a checkout `.env`-jét; a `vendor/bin/phpunit` közvetlen futtatása nem támogatott. A `demo-seed-mysql.php` táblákat dob el — normál adatbázison tilos futtatni. CI: `.github/workflows/ci.yml` (PHP lint, PHPStan) és `.github/workflows/verify.yml` (auditok, JS tesztek, PHPUnit PHP 8.3/MySQL 8.0 és PHP 8.5/MySQL 8.4) — mindkettő fut minden PR-nél.

## Munkafolyamat és tesztelés

Ez a szakasz felülírja a korábbi „Tesztelési szabály”-t (döntés: `docs/DECISIONS.md` D7). A fejlesztőgép 4 GB RAM-os.

- **Helyben csak lint és PHPStan fut** (`make lint`). PHPUnit helyben nem fut (célzott teszt, `--group` vagy `--upgrade-check` sem), kivéve ha a felhasználó kifejezetten kéri.
- **A teszteket a GitHub Actions CI futtatja, az az egyetlen kapu.** A „Tenant isolation (required)” job kötelező.
- **Push csak `feature/*` ágra** engedélyezett, `develop`-ra és `main`-re soha.
- **Minden feladat végén:** lint és PHPStan → commit → push a feature ágra → a PR-megnyitó link megadása (base repository: `cfcodinghu/DipsBooking`, base: `develop`, soha nem a `main`), pl. `https://github.com/cfcodinghu/DipsBooking/compare/develop...feature/<ag>?expand=1`.
- **CI-hiba esetén** (a felhasználó a naplóval jelzi): elemezd a naplót, és a legkisebb változtatással javítsd, ne találgass. Ha a `disposable-database` job bukik, először *Re-run failed jobs* (KI-1, `docs/KNOWN-ISSUES.md`); csak ha másodszor is bukik, javítsd.
- **A záró jelentés legfeljebb 10 sor:** mi változott, és mely fájlokat érdemes kézzel átnézni.

## Kódolási konvenciók

- PHP: `declare(strict_types=1);`, PSR-4 (`App\` → `app/`, `Tests\` → `tests/`), `final` osztályok, típusos szignatúrák, PHPDoc tömb-alakokra.
- SQL: mindig prepared statement (`Database::query($sql, $params)`), sosem string-interpoláció felhasználói adattal.
- Azonosítók: ULID, `CHAR(26) CHARACTER SET ascii`; időoszlopok `DATETIME` (nem `TIMESTAMP`).
- Új üzleti művelet az `app/Application/<Domain>/` rétegbe kerül, és a UI, az Agent API és az MCP ugyanazt használja; a parity ledgert (`docs/agent-api/parity-ledger.md`, `tests/Fixtures/agent-parity.json`) frissíteni kell.
- Nézetekben kimenet mindig escape-elve (`e()`); űrlapokon CSRF token.
- Frontend: Alpine CSP-build (inline kifejezések helyett regisztrált komponensek), Tailwind tokenek a `resources/css`-ből; RTL miatt CSS logikai property-k.
- Séma-változásnál a `demo-seed.php`-t is frissíteni kell, a `db_version`-t léptetni és a `demo.db`-t újragenerálni.
- Commit üzenetek: angol, felszólító/leíró mondat (az upstream stílusát követve).

## Kötelező szabályok

A meghozott projektdöntések (Agent API v1, session-érvényesség, minták keverése, munkatársi belépés, nyelvlista, ágmodell, munkamód, gépi szövegek angolul — D8) a **`docs/DECISIONS.md`**-ben vannak; ezek ugyanúgy kötelezők, mint az alábbi szabályok.

1. **Tenant-szűrés szerveroldalon.** Minden tenant-hez kötött lekérdezés a WHERE-ben `tenant_id`-re szűr, az *ellenőrzött* tenant azonosítóval. Tenant elérése mindig `App\Application\Shared\Access::tenant()` vagy `BusinessAccess::tenant()` útján (ezek ellenőrzik az aktor jogosultságát). Gyermek rekordot (booking, service, staff …) soha nem töltünk be csak `id` alapján — `id = ? AND tenant_id = ?`. A tenant-izoláció a meglévő `Access::tenant()` és `BusinessAccess::tenant()` rétegre épül: minden új útvonalnak ezt kell hívnia, mielőtt tenant-adathoz nyúl.
2. **`tenant_id`-t sosem fogadunk a böngészőtől.** Űrlap- vagy JSON-mezőből érkező `tenant_id` nem kerülhet adatbázisba. Beszúráskor/módosításkor a `tenant_id` a szerver által feloldott tenant rekordból jön. *Megjegyzés:* a meglévő admin útvonalak (`/admin/tenants/{tenant_id}/…`) és az Agent API `business_id` mezője a tenantot csak *kiválasztják*; ezt az értéket kizárólag az `Access`/`BusinessAccess` jogosultság-ellenőrzés után szabad használni. Új kódban ezt a mintát ne bővítsük nyers request-értékkel.
3. **Minden migráció visszagörgethető.** Új migráció a fel- és a visszalépést is tartalmazza (pl. `['up' => [...], 'down' => [...]]`), a `down` a `up` pontos inverze. *Jelenlegi állapot:* az upstream `Migrator` csak előre fut, a meglévő 33 migráció egyszerű SQL-tömb, `down` nélkül. A down-támogatás bevezetése (`Migrator` bővítése, visszafelé kompatibilisen a tömb-formátummal) külön, jóváhagyott feladat; addig új migrációhoz a down SQL-t is el kell készíteni és a PR-ban dokumentálni.
4. **Minden UI szöveg nyelvi fájlból jön, `hu` az alapértelmezett.** Sablonban, controllerben, JS-ben nincs beégetett felhasználói szöveg: `__('fajl.kulcs')` / `Locale::plural()`, kulcsok a `lang/<locale>/*.php`-ban. Új kulcsot a `lang/hu/` és a `lang/en/` fájlokba is fel kell venni. *Jelenlegi állapot:* a `hu` az alapértelmezett és fallback locale (`Locale::DEFAULT_LOCALE`); a nyelvválasztó csak a lefordított nyelveket (`hu`, `en`) kínálja, a többi regisztrált locale rejtve marad. Az `APP_FALLBACK_LOCALE` csak a tesztkörnyezetben (`en`) írja felül. A kulcs-paritást a `HungarianLocaleTest` ellenőrzi; bizonytalan fordítások: `docs/I18N-NOTES.md`.
5. **Időkezelés.** A VoxelBooking helyszíni falióra-idő modelljét megtartjuk (`VenueDateTime`), UTC-re nem váltunk. Új vállalkozások alapértelmezett időzónája `Europe/Budapest`.
6. **AGPL-3.0.** A `LICENSE`, a README licenc-szakasza, a `composer.json`/`package.json` licenc mezői és minden meglévő szerzői jogi jelzés változatlanul marad. A módosított verzió forrását hálózati felhasználók számára elérhetővé kell tenni (AGPL §13). Új fájlok is AGPL-3.0-only alatt kerülnek a projektbe.
7. **Üzleti logika változtatása csak kifejezett kérésre**, tesztekkel együtt.

## Git munkafolyamat

- `main` — stabil ág, csak a `develop`-ból kap PR-t; `develop` — munkaág; `feature/<rovid-leiras>` — a `develop`-ból ágazik és oda megy vissza PR-ral (D6).
- Remote-ok: `origin` = `cfcodinghu/DipsBooking`, `upstream` = `NowSquare/VoxelBooking`. Upstream frissítés: `git fetch upstream` majd merge a `develop`-ba, lépésenként: `docs/UPSTREAM-SYNC.md`. A GitHub „Sync fork” gombját a `main`-en nem használjuk.
