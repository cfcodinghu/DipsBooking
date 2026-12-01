# Magyar fordítás – jegyzetek

A `lang/hu/` a `lang/en/` pontos tükre (azonos fájlok, kulcsok, helyettesítők és többes számú szegmensek; ezt a `tests/Unit/Engine/HungarianLocaleTest.php` ellenőrzi). Ez a fájl a bizonytalan fordításokat és a nyitott kérdéseket gyűjti: ezeket nem találgattuk, hanem jelöljük, hogy egy anyanyelvi átnézés vagy termékdöntés lezárja őket.

## Egységes terminológia

| Angol | Magyar | Megjegyzés |
|---|---|---|
| booking | foglalás | |
| appointment, time slot (timeslot minta) | időpont | A capacity minta „slot”-ja: **idősáv** |
| service | szolgáltatás | |
| staff member | munkatárs | |
| customer | ügyfél | |
| business (tenant) | vállalkozás | |
| resource | erőforrás | A resource minta UI-szövegeiben az upstream „room” → **szoba** |
| capacity (minta) | létszám | |
| event | esemény | |
| operator | üzemeltető | |
| owner / manager | tulajdonos / menedzser | |
| blocked date | zárolt nap | |
| check-in / check-out | érkezés / távozás | |
| confirm(ed) | visszaigazol(va) | A „megerősítés” csak a felhasználói jóváhagyó gombokon (pl. „Törlés megerősítése”) |
| reschedule | áthelyezés | |
| audit log | eseménynapló | |
| slug | rövid azonosító | |

Megszólítás: udvarias, magázó, tegezés nélkül („Kérjük, adja meg…”).

## Bizonytalan fordítások (anyanyelvi átnézésre)

| Kulcs | Angol | Jelenlegi magyar | Kérdés |
|---|---|---|---|
| `admin.calendar.no_customer` | Walk-in | Előzetes foglalás nélkül | Elfogadott-e a „walk-in” szakmai szóhasználat, vagy rövidebb címke kell (pl. „Bejáró vendég”)? |
| `booking.object.reservation`, `booking.privacy.patterns.capacity` | Your reservation / Reservation | Az Ön asztalfoglalása / Asztalfoglalás | A capacity minta nem csak étterem (pl. szabadulószoba); jobb lehet a semleges „helyfoglalás”. |
| `booking.privacy.customer_since`, `admin.customers.stat_joined` | Customer since | Ügyfél ekkortól | Nyelvileg esetlen; alternatíva: „Első foglalás” vagy „Regisztráció dátuma” (jelentésbeli eltérés!). |
| `admin.audit.th_entity` | Entity | Objektum | Lehet „Érintett rekord”. |
| `admin.audit.action_auth_brute_force` | Brute force | Jelszópróbálgatás | Biztonsági szakszó; maradhat „Brute force” is. |
| `admin.tenants.archive_confirm` | Archive :name? … | Archiválja ezt: :name? … | A helyettesítő miatt a névelő nem illeszthető („a(z)”); érdemes a mondatot átfogalmazni. |
| `validation.*` | :field is required. | A(z) :field megadása kötelező. | A mezőnevek (`validation.attributes`) nagybetűsek, ezért mondat közben „A(z) Név megadása…” jelenik meg. Kisbetűs attribútumnevek vagy más mondatszerkezet kellhet. |
| `booking.days_short` | SU, MO, … | V, H, K, SZE, CS, P, SZO | Eltérő hosszúságú rövidítések; ellenőrizni kell a naptárrács szélességét. |
| `booking.duration.hours` / `hours_long` | h / :h h :m min | ó / :h ó :m perc | Az „ó” rövidítés helyett lehet „óra”. |
| `email.common.regards` | Best regards, | Üdvözlettel: | A záró írásjel (vessző/kettőspont/semmi) házi stílus kérdése. |
| `auth.hero_name`, `oauth.*` | VoxelBooking | VoxelBooking | A termék-/márkanév változatlan; a DipsBooking név bevezetése külön döntés. |

## Nyitott kérdések és ismert hiányok

1. **Naptáresemény-leírás a foglalási oldalon.** A `resources/js/booking/app.js` a naptárba exportált esemény leírását angolul, beégetve írja (`"${nights} night stay"`, `"With ${staff}"`), míg a szerveroldali megfelelő (`agent-booking.calendar.*`) már fordított. A javításhoz új `booking.*` kulcs kell (en + hu), és a két oldal szövegét össze kell hangolni. Az i18n audit ezt nem jelzi.
2. **Agent API / MCP leírások nyelve – eldöntve (D8).** A gépi felületek (Agent API, MCP, OAuth protokoll) mindig angolul válaszolnak (`MachineLocaleMiddleware`); az `agent*.php` magyar fordításai a böngészős felületeken (Kapcsolatok, OAuth-hozzájárulás, agent-review) jelennek meg.
3. **Angol JSON-hibaüzenetek.** Az `audit-i18n.py --include-api` 17 figyelmeztetése (pl. „Owner or operator access required.”) a `develop`-on is megvan; ezek nem mennek fordításon keresztül.
4. **Alapértelmezett pénznem – eldöntve.** Az új vállalkozások pénzneme alapból `HUF` (`BusinessService::DEFAULT_CURRENCY`, telepítő, létrehozó űrlap); a meglévő vállalkozásoké nem változik. A HUF tizedes nélkül jelenik meg (`Locale::ZERO_DECIMAL_CURRENCIES`).
5. **Időzóna a telepítőben.** A szerveroldali alapérték `Europe/Budapest`, de a varázsló a böngésző időzónáját automatikusan előválasztja (ez upstream viselkedés, a súgószöveg is így írja).
6. **Tesztkörnyezet.** A `scripts/test-isolated.php` `APP_FALLBACK_LOCALE=en`-t állít be, mert az örökölt upstream tesztek angol kimenetet ellenőriznek. A `hu` viselkedést a `HungarianLocaleTest` fedi le.
