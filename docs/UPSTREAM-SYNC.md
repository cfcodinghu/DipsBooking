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
| `app/Migrations/NNN_*.php` | A mi migrációink (pl. `043_api_keys_tenant.php`) | Ha az upstream ugyanazt a sorszámot használja, az upstream fájl tartja a számát (az upstream-telepítések már így futtatták), a mi migrációnk a következő szabad számra kerül. Ellenőrizd, hogy a `Migrator` a már lefutott migrációt fájlnév szerint tartja-e nyilván; ha igen, az átnevezéshez külön upgrade-lépés kell. A `demo-seed.php`-t és a `db_version`-t is igazítsd. |
| `vendor/`, `public/assets/`, `storage/demo/demo.db` | — | Ne kézzel oldd fel: vedd bármelyik oldalt, majd építsd újra (5. lépés). |

Kétség esetén a mi biztonsági változtatásunk (D1, D2, tenant-izoláció) az erősebb; az upstream funkciót igazítjuk hozzá.
