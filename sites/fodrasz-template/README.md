# Fodrász weboldal-sablon

Egyoldalas, statikus bemutatkozó oldal fodrászatoknak; az időpontfoglalás a DipsBooking foglalási oldalára mutat. Framework és külső függőség nélkül: HTML, CSS, néhány sor JS, és egy Node-os build szkript (Node 18+, csak beépített modulok).

```bash
node build.mjs examples/szalon-minta.config.json --serve   # demó → dist/, előnézet: http://localhost:8090/
node build.mjs path/ugyfel/site.config.json --out path/ugyfel/dist
```

Teljes leírás (mezők, új ügyfél, kiszolgálás, ellenőrzőlista): [`docs/WEBSITE-TEMPLATE.md`](../../docs/WEBSITE-TEMPLATE.md).

| Fájl | Szerep |
|---|---|
| `site.config.json` | Kiinduló konfig új ügyfélhez (helykitöltő szövegekkel) |
| `examples/szalon-minta.config.json` | A demó-szalon; a `scripts/seed-demo-hairdresser.php` is ebből olvas |
| `build.mjs` | Ellenőrzi a konfigot, előállítja a `dist/`-et, opcionális helyi előnézet |
| `src/template.mjs`, `src/format.mjs` | Oldalszerkezet, formázás (ár, időtartam, nyitvatartás), validálás |
| `src/styles.css`, `src/main.js` | Stílus (a színeket a build teszi elé) és a progresszív JS |

## Licenc és erőforrások

- A sablon a DipsBooking része, **AGPL-3.0-only** (lásd a repó `LICENSE` fájlját).
- **Betűtípus:** nincs csomagolt vagy letöltött betűtípus; a CSS rendszerbetűket használ (`system-ui`, illetve talpas címekhez `Iowan Old Style` / `Palatino` / `Georgia`), ezért betűtípus-licenc nem kell.
- **Képek:** a díszítés a sablonban rajzolt SVG (saját munka, ugyanazon licenc alatt). Fotót a sablon nem tartalmaz és nem tölt le; az ügyfél képei a konfig mellé kerülnek, és a build másolja őket a `dist/img/`-be.
- **Adatvédelem:** nincs süti, nincs analitika vagy nyomkövetés, nincs külső betűtípus- vagy képszolgáltató. A térkép csak hivatkozás, nincs beágyazva.
