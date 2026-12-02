# Fejlesztői környezet és tesztelés

A környezet felállítása (Docker, `make up`, `make seed`, seed fiókok) a `CLAUDE.md` „Futtatás” szakaszában van. Ez a fájl a helyi tesztelés szabályát rögzíti.

A helyi `.env`-ben `APP_LOCALE=hu` legyen; a seed újrafuttatása a két teszt-vállalkozást törli és újra létrehozza, így azok új tenant-azonosítókat kapnak.

## Tesztelési szabály

A fejlesztőgép 4 GB RAM-os. A teljes PHPUnit-sor (~2000 teszt) helyben lassú, és memóriahiány miatt megszakadhat.

| Hol | Mi fut |
|---|---|
| Helyben, minden változtatásnál | célzott tesztek: az érintett tesztosztályok és a `tenant-isolation` csoport; lint; PHPStan |
| Helyben, adatot érintő migrációnál | a fentiek, plusz a migráció célzott tesztje és a `--upgrade-check` |
| GitHub Actions, minden PR-nél | a teljes PHPUnit-sor (PHP 8.3/MySQL 8.0 és PHP 8.5/MySQL 8.4), upgrade-próba, auditok, JS tesztek, és a külön „Tenant isolation (required)” job |

A teljes sort helyben csak akkor futtatjuk, ha kifejezetten kérik.

## Parancsok

Windows-on Git Bash-ből (`make`) vagy közvetlenül `docker compose`-zal:

```bash
# Célzott tesztek (eldobható MySQL-en)
docker compose --profile tools run --rm tools php scripts/test-isolated.php --mysql-image=mysql:8.0 --filter "OsztalyNevTest|MasikTest"

# Tenant-izoláció csoport
docker compose --profile tools run --rm tools php scripts/test-isolated.php --mysql-image=mysql:8.0 --group tenant-isolation

# Upgrade-próba (v28 → legújabb), adatot érintő migrációnál
docker compose --profile tools run --rm tools php scripts/test-isolated.php --upgrade-check --mysql-image=mysql:8.0

# Lint és PHPStan
make lint
```

Az `ARGS` változóval ugyanez `make test`-tel is megy: `make test ARGS="--filter OsztalyNevTest"`.

## Tudnivalók

- Ha egy megszakított futás után eldobható MySQL-konténer marad a dind-ben, a címkéje alapján azonosítható: `docker compose exec -e DOCKER_HOST=unix:///var/run/dind/docker.sock dind docker ps -a --filter label=voxelbooking.disposable-test`.
- Ismert, nem javított tesztbukások: `docs/KNOWN-ISSUES.md`.

## Gyakori hibák

**500-as hiba foglaláskor, a felületen „Hiba történt a foglalás létrehozásakor”.** A naplóban (`storage/logs/app.log`, vagy ha az nem írható, `docker compose logs app`): `Booking creation failed {… "exception":"RuntimeException","message":"payload_key_missing" …}`.

- **Ok:** a `storage/keys/agent-payload.key`-t a `Migrator` hozza létre (0700-s könyvtár, 0600-s fájl) azzal a felhasználóval, amelyik a migrációt futtatja. Ha ez root volt (pl. a régi `docker compose exec app php scripts/migrate.php` vagy `make seed`), a PHP-FPM (`www-data`) nem éri el a kulcsot, és a foglalás nem jön létre. Ugyanígy a root-tulajdonú `storage/logs/app.log`-ba a webszerver nem tud írni.
- **Javítás** a konténerben:
  ```bash
  docker compose exec app chown -R www-data:www-data storage/keys storage/logs
  ```
- **Megelőzés:** a `make migrate`, `make seed` és `make seed-demo` már `www-data`-ként fut (`docker compose exec --user www-data app …`). Kézi parancsnál is így futtasd, ami a `storage/` alá vagy az adatbázisba ír.
- Az `APP_URL` és a többi `.env`-érték kérésenként töltődik be; a `.env` módosítása után a konténert nem kell újraindítani.
