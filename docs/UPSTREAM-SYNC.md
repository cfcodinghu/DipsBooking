# Upstream-frissítés behozatala

A `NowSquare/VoxelBooking` (upstream) változásai a `develop`-ba jönnek, soha nem a `main`-be (D6). A GitHub „Sync fork” gombját a `main`-en nem használjuk.

## Lépések

1. Ág a `develop`-ból:
   ```bash
   git fetch origin upstream
   git checkout -b feature/upstream-sync-<datum> origin/develop
   ```
2. Mi jön be:
   ```bash
   git log --oneline origin/develop..upstream/main
   git diff --stat origin/develop...upstream/main
   ```
   Az upstream `VERSION`-t és a release jegyzeteit is nézd meg.
3. Merge (nem rebase, hogy a fork története megmaradjon):
   ```bash
   git merge --no-ff upstream/main
   ```
4. Ütközések feloldása (lásd lent), majd `git add` és `git commit`.
5. Generált fájlok újraépítése az upstream forrásból, nem kézi szerkesztéssel:
   - `vendor/`: `composer install`
   - `public/assets/`: `npm install && npm run build`
   - `storage/demo/demo.db`: `php demo-seed.php` (ha a séma vagy a seed változott)
6. Lint és PHPStan helyben (`make lint`), majd push a feature ágra, PR a `develop`-ba. A teszteket a CI futtatja (D7).

## Ütközések a mi módosításainkkal

| Fájl | Mit őrzünk meg | Hogyan |
|---|---|---|
| `app/routes.php` | Az Agent API v1 feltételes regisztrációja (`AGENT_API_V1_ENABLED`, D1) és a saját útvonalaink | Az upstream új útvonalait vedd át, a v1-blokkot hagyd feltételesen. Új admin route-ot a `TenantIsolation` teszt automatikusan felvesz; ha ismeretlen `{id}` szegmense van, a `tests/Support/TenantIsolation.php`-ban fel kell venni. |
| `app/Middleware/AuthMiddleware.php` | A kérésenkénti tagság-ellenőrzés és szerepkör-frissítés (D2) | Az upstream változását a mi ellenőrzésünk köré illeszd; az `Access::sessionMember()` hívás nem kerülhet ki. |
| `app/Application/Shared/Access.php` | A tenant-hozzáférés ellenőrzése (`tenant()`, `sessionMember()`) | Mindkét oldal logikáját tartsd meg; ha az upstream új metódust ad, az is az ellenőrzött tenantra szűrjön (CLAUDE.md 1–2. szabály). |
| `docs/agent-api/parity-ledger.md`, `tests/Fixtures/agent-parity.json` | Mindkét oldal sorai | Uniót képezz, ne válassz oldalt; utána `php scripts/check-agent-parity.php --check-render`. |
| `app/Migrations/NNN_*.php` | A mi migrációink (pl. `043_api_keys_tenant.php`) | A lent leírt **migrációs számozási szabály** szerint: a nálunk már kiadott migráció száma soha nem változik, az ütköző vagy túl alacsony számú upstream migráció kap új számot. |
| `vendor/`, `public/assets/`, `storage/demo/demo.db` | — | Ne kézzel oldd fel: vedd bármelyik oldalt, majd építsd újra (5. lépés). |

Kétség esetén a mi biztonsági változtatásunk (D1, D2, tenant-izoláció) az erősebb; az upstream funkciót igazítjuk hozzá.

## Migrációs számozási szabály

**Hogyan követi a `Migrator` a lefutott migrációkat** (`app/Engine/Migrator.php`): nem fájlnév szerint, hanem egyetlen számlálóval. A `settings.db_version` a legmagasabb lefutott sorszám; minden futáskor azok a fájlok futnak, amelyek `NNN_` előtagja **nagyobb** ennél, növekvő sorrendben, és utánuk a `db_version` a fájl sorszámára áll.

**Miért nem biztonságos a korábbi javaslat** („az upstream fájl tartja a számát, a miénk a következő szabad számra kerül”) egy már telepített rendszeren:

- A miénk átszámozása után (pl. `043` → `044`) a telepített rendszeren `db_version = 43`, így a már lefutott migrációnk **másodszor is lefut** (duplikált `ALTER`/`CREATE` → hibával megáll a frissítés, vagy kétszer hajtja végre az adatmódosítást).
- Az upstream `043`-as fájlja ugyanott **soha nem fut le**, mert `43 > 43` hamis, és erről semmilyen hibaüzenet nem szól.
- Ugyanez igaz minden olyan upstream migrációra, amelynek száma nem nagyobb a nálunk már kiadott legmagasabb számnál (pl. az upstream egy kihagyott számot, `036`/`037`/`040`, utólag felhasznál).

**A javított szabály:**

1. A DipsBooking-ban egyszer már kiadott (`develop`-ba került) migráció **számát és tartalmát soha nem változtatjuk**.
2. Upstream szinkronkor minden olyan bejövő upstream migrációt, amelynek sorszáma ütközik egy nálunk lévővel **vagy nem nagyobb** a nálunk kiadott legmagasabb sorszámnál, a merge-commitban `git mv`-vel átnevezünk a következő szabad számra (a mi legmagasabb számunk fölé). Ez biztonságos, mert DipsBooking-telepítésen az upstream fájl még sosem futott. A fájl tartalmát nem módosítjuk.
3. Az átszámozást ebben a dokumentumban, egy táblázatban rögzítjük (upstream név → DipsBooking név, upstream commit), hogy a következő szinkronnál a git rename-követése és a felülvizsgáló is lássa.
4. Upstream-ről közvetlenül átálló telepítéseket (amelyek már az upstream számozással futottak) nem támogatunk migrációs úton; ilyen esetben adatbázis-export/import kell.
5. Séma-változásnál a `demo-seed.php` sémáját is igazítjuk, a `db_version` a legmagasabb migrációs sorszám, a `demo.db`-t újrageneráljuk (CLAUDE.md, „Kódolási konvenciók”).

Hosszabb távon a fájlnév szerinti nyilvántartás (lefutott migrációk táblája) megszüntetné ezt a kockázatot; ez a `Migrator` down-támogatásával (CLAUDE.md 3. szabály) együtt, külön jóváhagyott feladat.

**Következmény a `hu` bevezetésére:** az új vállalkozások `Europe/Budapest` időzónáját nem séma-alapértékkel (`tenants.timezone`), hanem alkalmazásszinten adjuk meg (`BusinessService::DEFAULT_TIMEZONE`, telepítő varázsló). A vállalkozás létrehozásakor az időzóna amúgy is mindig explicit értékkel kerül be, így séma-migrációra nem volt szükség, és a meglévő vállalkozások időzónája nem változik.

| Upstream migráció | DipsBooking migráció | Upstream commit |
|---|---|---|
| — | — | — |
