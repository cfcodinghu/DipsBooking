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
