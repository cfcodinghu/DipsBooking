# Éjszakai jelentés: P1 audit

- **Dátum:** 2026-12-01
- **Ág:** `feature/audit` (a `develop` `e5f8b22` commitjából). **Nincs pusholva**, csak helyi commit.
- **Létrehozott fájlok:** `docs/AUDIT.md`, `docs/NIGHT-REPORT.md`. Más fájl nem változott, csomagot nem telepítettem, a `.env`-hez nem nyúltam, nem töröltem semmit.

## Mit csináltam

A feladatleírás mind a 9 pontját statikus kódolvasással dolgoztam fel. A részletek fájl- és sorhivatkozásokkal a `docs/AUDIT.md`-ben vannak. A licenceket egy ideiglenes, a scratchpadben futtatott Node-szkripttel gyűjtöttem ki a `composer.lock`-ból és a `package-lock.json`-ból; a repóba nem került belőle semmi.

## Legfontosabb megállapítások

1. **A tenant-izoláció írási oldalon erős.** Minden módosító admin, Agent API v2 és MCP útvonal az alkalmazási rétegen megy át. Ott a DB-ből újraolvasott aktor (`PrincipalResolver`) és az `ActorContext::business()` kapu ellenőriz. Az **Agent API v2 `business_id` mezője nem kockázatos**: csak a szerver által feloldott halmazból választ.
2. **Agent API v1 (`/api/agent/v1/bookings|services|availability`):** a `tenant_id` query-paraméterből jön, tenant-ellenőrzés nélkül. A kulcsok operátor-szintűek, ez upstream-tervezés (legacy, csak olvasható), és új kulcsot az app nem ad ki. Ettől még sérti a CLAUDE.md 1. és 2. szabályát. **Döntés kell.**
3. **Az olvasó admin nézetek egy része csak session alapján dönt a jogosultságról.** Az `Auth::check()` nem olvassa újra az `is_active`/`role` mezőt, és deaktiváláskor a session nem érvénytelenedik. Egy deaktivált business user a session lejártáig láthatja például a szolgáltatás- és munkatárslistát, írni viszont nem tud.
4. **A két PHPStan baseline-pont nem valódi hiba** (`$parts`, `$actor`). A `$actor` esete törékeny, egysoros átrendezéssel kezelhető.
5. **A foglalási minta tenant-szintű és módosíthatatlan** (`tenants.booking_pattern`, `BusinessService.php:111–112`). A keverés nagy (XL) munka. Konkrét akadály: a `TimeSlotCalculator` staff nélkül minden tenant-foglalást foglaltnak vesz, mintától függetlenül.
6. **Licencek:** nincs AGPL-lel összeférhetetlen függőség. A legszigorúbb éles függőség a PHPMailer (LGPL-2.1).
7. **Hiányzik:** `hu` nyelv, `Europe/Budapest` alapértelmezés (most `UTC`), migráció-`down`, munkatársi belépés, ügyfélszerkesztés (CRM csak olvasható), SMS, munkatársankénti értesítés.

## Mi bizonytalan

- **Tesztet nem futtattam.** A hoston nincs `php`, a `scripts/test-isolated.php` és a `make test` pedig Docker-image letöltéssel és konténerindítással járt volna. Ezt nem tartottam „csak audit” körbe tartozónak, ezért nem csináltam.
- **Deaktivált user és a katalógus-nézetek (AUDIT 3.1):** a nézetek a `CatalogUi::versions()`-t is hívják, ami DB-alapú aktort kér. Lehet, hogy deaktivált usernél hibára futnak, és ténylegesen nem szivárog adat. Ezt csak integrációs teszt döntheti el.
- **Agent API v2:** a `business_id` ellenőrzését az `Executor` és az `AuthorizationPolicy` szintjén igazoltam. Nem néztem végig egyenként mind a 132 operációt; azokat, amelyek sémájában nincs `business_id`, de tenant-adatot érintenek (például receipt- vagy preview-alapúak), csak mintavételesen ellenőriztem (`PreviewStore.php:99–100`, `OperationReceiptStore.php:76–77`).
- **Naptár-funkciók:** a sablonokat (drag-and-drop, munkatárs-szűrő) nem néztem végig.
- **Eredeti sprintterv:** nem találtam a repóban. A 9. pont saját javaslat, nem egy meglévő terv módosítása.
- **`vendor/` dev-csomagok:** nem ellenőriztem, hogy a commitolt `vendor/`-ben benne vannak-e a dev-függőségek (licenc szempontjából mindegy, mert mind MIT vagy BSD).

## Döntések, amelyek tőled kellenek

1. **Agent API v1:** kikapcsolás, tenant-hez kötés, vagy dokumentált kivétel?
2. **Session-érvényesség:** kérésenkénti DB-ellenőrzés vagy session-verziószám deaktiváláskor? Ez az S1 része lenne.
3. **Minták keverése:** kell-e, és melyik adatmodellel? Ez üzletilogika-változtatás, kifejezett jóváhagyás kell hozzá (CLAUDE.md 7. szabály).
4. **Munkatársi belépés modellje:** `business_users.role='staff'` és `staff_id` (javasolt), vagy login a `staff` táblán?
5. **Sprintsorrend:** elfogadható-e az AUDIT 9. pontja (S1 biztonság → S2 migráció-down → S3 hu → S4 munkatárs → S5 CRM → S6 értesítések → S7 keverés)? Hol az eredeti terv?
6. **Locale-lista:** maradjon-e a 11 fordítás nélküli locale, vagy csak `hu` és `en`?
7. **Tesztfuttatás:** engedélyezed-e a következő körben a Dockeres izolált tesztfuttatást, image-letöltéssel együtt?

## Váratlan hibák

Megállást igénylő hiba nem volt. Két apró eszközprobléma akadt, mindkettőt megkerültem, a repót egyik sem érintette:
- a host `python3` egy Windows Store stub (`Permission denied`), ezért Node-ot használtam;
- a `composer.lock` `require()`-rel nem tölthető be (a `.lock` kiterjesztés miatt), ezért `fs.readFileSync` és `JSON.parse` lett a megoldás.

A teljes nyitott-kérdés lista az `AUDIT.md` végén van.
