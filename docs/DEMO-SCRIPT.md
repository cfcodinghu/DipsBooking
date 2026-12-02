# Bemutató forgatókönyv — Szalon Minta (5 perc)

Belső anyag a fodrászokkal való első beszélgetésekhez. A demó a helyi fejlesztői stacken fut, a kitalált „Szalon Minta” fodrászattal (`scripts/seed-demo-hairdresser.php`, `docs/WEBSITE-TEMPLATE.md`). Minden adat kitalált. Amit a `docs/PITCH.md` „Mi nincs még kész” része felsorol, azt a demón se mutassuk késznek.

## Előkészítés (a találkozó előtt, kb. 15 perc)

Windows-on Git Bash-ből (`make`), a repó gyökeréből.

- [ ] **Stack indítása:** `make up` (PHP-FPM, Nginx, MySQL, Mailpit; az első indítás percekig is tarthat).
- [ ] **Friss adatbázison egyszer:** `make seed` (telepítési beállítások, operátor).
- [ ] **Demó-szalon:** `make seed-demo` — újra létrehozza a Szalon Mintát (6 szolgáltatás, 3 munkatárs, nyitvatartás, néhány minta vendég és foglalás). Ismételhető, a `seed-dev` vállalkozásait nem érinti. Minden bemutató előtt érdemes újrafuttatni, hogy a korábbi próbafoglalások eltűnjenek.
- [ ] **Weboldal-előnézet** (külön terminálban, futva hagyni):
  `node sites/fodrasz-template/build.mjs sites/fodrasz-template/examples/szalon-minta.config.json --serve`
- [ ] **Böngészőfülek előre megnyitva:**
  1. Weboldal: http://localhost:8090/
  2. Foglalási oldal: http://localhost:8080/book/szalon-minta
  3. Mailpit (a kiküldött e-mailek): http://localhost:8025
  4. Admin: http://localhost:8080/admin/login — `tulajdonos@szalon-minta.test` / `DipsTeszt2026`, előre belépve
- [ ] **Logó (nem kötelező):** a seed nem tölt fel logót; ha kell, Admin → Beállítások → Márka (JPEG/PNG/WebP/GIF).
- [ ] **Próbafoglalás** egyszer végig, hogy a visszaigazoló levél megjelenjen a Mailpitben.
- [ ] **Telefonnézet:** a böngésző fejlesztői eszközében mobil nézet, 375 px széles (Chrome/Edge: F12 → eszköz-ikon). A valódi telefonról való megnyitás nem működik beállítás nélkül, mert a weboldal és a levelek linkjei `localhost`-ra mutatnak (lásd „Ha elromlik”).

## A bemutató (5 perc)

| Idő | Hol | Mit mutatunk | Mit mondunk |
|---|---|---|---|
| 0:00–0:45 | Weboldal, telefonnézet | Görgetés: nyitókép, „Időpontfoglalás” gomb, szolgáltatások árral és időtartammal, csapat, nyitvatartás, elérhetőség; az alsó sáv foglalás és hívás gombja | „Ez a szalon saját oldala. Minden a foglalás felé vezet, és a vendég innen fel is hívhatja Önt.” |
| 0:45–1:00 | Weboldal | Koppintás az „Időpontfoglalás” gombra | „Egy gombnyomás, és már a foglalásnál vagyunk.” |
| 1:00–2:15 | Foglalási oldal, telefonnézet | Szolgáltatás (pl. Női hajvágás) → munkatárs vagy „bízza ránk” → nap → szabad időpont → név, e-mail, telefon, hozzájárulás → foglalás | „Csak azok az időpontok látszanak, amikor tényleg van szabad fodrász. A vendégnek nem kell telefonálnia, és Önnek sem kell munka közben felvennie.” |
| 2:15–2:45 | Mailpit | A visszaigazoló levél megnyitása; a kezelő link | „A vendég azonnal kap egy visszaigazolást. A linkkel maga is le tudja mondani vagy át tudja tenni az időpontot. Az időpont előtt emlékeztetőt is kap.” |
| 2:45–3:30 | Admin (számítógép) → Foglalások | A friss foglalás a lista tetején; státusz-fülek (pl. Visszaigazolva, Lemondva, Nem jelent meg) | „Itt látja az összes foglalást. Ha valaki nem jött el, megjelöli, így látszik, kinél fordul elő gyakran.” |
| 3:30–4:15 | Admin → Naptár | Havi → heti → napi nézet, a mai nap foglalásai munkatársanként | „Ez a nap a szalonban. Számítógépen vagy tableten a legkényelmesebb.” (Telefonon a heti/havi nézetet ne mutassuk, lásd PITCH „Mi nincs még kész”.) |
| 4:15–5:00 | Admin → Szolgáltatások | Egy szolgáltatás megnyitása: ár vagy időtartam átírása, mentés; utána a foglalási oldal frissítése | „Az árat és az időtartamot Ön is átírhatja, és a foglalásnál azonnal az új jelenik meg. A weboldal szövegét kérésre mi frissítjük.” |

Ha marad idő: Admin → Zárolt napok (szabadság, ünnepnap), illetve kézi foglalás telefonos vendégnek (Foglalások → Új foglalás).

**Amit ne mutassunk vagy ne ígérjünk:** munkatársi belépés, SMS, online fizetés, egyedi domain egy kattintással (ezek nincsenek meg). Az emlékeztető a demón élőben nem jelenik meg: az ütemezett feladat (cron) küldi, ami a fejlesztői stacken nem fut magától.

## Ha elromlik

| Tünet | Teendő |
|---|---|
| **Foglaláskor „Hiba történt a foglalás létrehozásakor” (500-as hiba).** A naplóban (`storage/logs/app.log` vagy `docker compose logs app`): `payload_key_missing` | A titkosító kulcs vagy a napló rootként jött létre, a webszerver nem éri el. Javítás: `docker compose exec app chown -R www-data:www-data storage/keys storage/logs`. Megelőzés: a `make migrate`, `make seed`, `make seed-demo` már `www-data`-ként fut; kézi parancsot is így futtass (`docker compose exec --user www-data app …`). (DEV-SETUP „Gyakori hibák”) |
| **A `make seed-demo` azt írja: „The platform is not installed”** | Friss adatbázis: előbb `make seed`. |
| **A `make seed-demo` azt írja: „APP_ENV must be 'local'”** | A `.env`-ben `APP_ENV=local` legyen. |
| **Nem jön levél a Mailpitbe** | Ellenőrizd, hogy fut-e a Mailpit konténer (`docker compose ps`), és a `.env`-ben `MAIL_HOST=mailpit`, `MAIL_PORT=1025`. A `.env` módosítása után nem kell újraindítani a konténert. |
| **A linkek rossz címre visznek** (pl. más port) | Az abszolút linkek az `APP_URL`-ből épülnek; a `.env`-ben `APP_URL=http://localhost:8080` legyen. A weboldal foglalás gombja a konfig `booking_url` mezőjéből jön. |
| **A weboldal-előnézet nem indul (foglalt port)** | Más port: `--port 8091`, és azt nyisd meg. |
| **Valódi telefonról kellene mutatni** | Beállítás nélkül nem megy: a linkek `localhost`-ra mutatnak, a weboldal-előnézet csak a gépen érhető el. Ehhez az `APP_URL`-t és a konfig `booking_url`-jét a gép hálózati címére kellene állítani, az előnézetet `--host 0.0.0.0`-val indítani. Ezt nem próbáltuk ki; a bemutatón maradjunk a böngésző mobilnézeténél. |
| **Bármi más** | `make seed-demo` újrafuttatása (csak a Szalon Mintát hozza létre újra), majd `docker compose logs app`. Végső esetben a bemutató a képernyőn megnyitott foglalási oldallal és a Mailpit korábbi levelével is elmondható. |
