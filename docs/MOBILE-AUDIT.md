# Mobil használhatósági felmérés (375 px)

Módszer: kódolvasás (`templates/`, `resources/css/admin.css`, `resources/css/booking.css`), böngésző nélkül. Dátum: 2026-12-01, ág: `feature/mvp-polish`. A sorszámok a javítások előtti állapotra vonatkoznak, ha nincs más jelölve.

## Rendben lévő területek

| Terület | Megállapítás |
|---|---|
| Oldalsáv | ≤768 px-en kicsúszó panel (`admin.css:2408`), overlay (`layout.php:63`), 44 px-es hamburger és bezáró gomb (`admin.css:6961`). |
| Táblázatok | ≤768 px-en a `.vb-table` kártyás elrendezésre vált (`admin.css:3059`, `data-label`), vízszintes görgetés nem kell; az audit-napló `.vb-scroll-x`-ben van. |
| Beállítások fülek | `.vb-tabs` vízszintesen görgethető, fade maszkkal (`admin.css:577`). |
| Belépés | Bal panel rejtve ≤768 px-en, 44 px-es mezők, 48 px-es gomb (`admin.css:3197`, `3201`, `3322`). |
| Dashboard | Egyoszlopos rács, metrikák 2 oszlopban, oldalfejléc gombjai 44 px (`admin.css:2243`, `6961`, `6987`). |
| Foglalási oldal | Naptárcellák és lapozó 44 px, idősávok 48 px, gombok 48 px, egyoszlopos elrendezés ≤700 px-en (`booking.css:3296–3324`, `3376`). |

## Javítva ebben az ágban

| Fájl, sor | Hiba | Javítás |
|---|---|---|
| `resources/css/admin.css:2666`, `2805` | A táblázat-eszköztár (`.vb-table-toolbar`) nem tör sort; a foglalások 8 státuszfüle + dátumszűrők 375 px-en kilógnak, a `.vb-table-container` `overflow: hidden` miatt a fülek egy része elérhetetlen (`templates/admin/bookings/index.php:69`). | ≤768 px: `flex-wrap`, a fülsor `overflow-x: auto`, a szűrőűrlap is tör (fájl vége). |
| `resources/css/admin.css:3467` | `.vb-filter-form` nem tör, a 160 px-es select mellett kilóg. | ≤768 px: `flex-wrap`. |
| `resources/css/admin.css:2814` | `.vb-filter-tab` kb. 28 px magas. | ≤768 px: `min-height: 44px`. |
| `resources/css/admin.css:384`, `4263` | Naptár előző/következő nyíl 30×30 px (`calendar/*.php`). | ≤768 px: 44×44 px a `.vb-calendar-nav-arrows`-ban. |
| `resources/css/admin.css:4284` | Hónap/hét/nap váltó (`.vb-segmented-item`) kb. 26 px magas. | ≤768 px: `min-height: 44px`. |
| `resources/css/booking.css:1797` | Téma-váltó gomb 36×36 px. | ≤700 px: 44×44 px. |

## Nyitott, nagyobb tételek

| Fájl, sor | Hiba | Javaslat |
|---|---|---|
| `resources/css/admin.css:4618–4629`, `templates/admin/tenants/calendar/week.php:90` | A heti nézet 375 px-en is 7 oszlopos (oszloponként kb. 45 px); a foglalás-pillek olvashatatlanok. | Mobilon a heti nézet helyett napi lista (napok egymás alatt), vagy vízszintesen görgethető rács `min-width`-del. Sablon- és CSS-változás. |
| `resources/css/admin.css:4741–4747`, `4941` | A havi nézet cellái kb. 48 px szélesek; a pill-szöveg 10 px, a cella egésze kattintható, de a pillek külön célpontként túl kicsik. | Mobilon csak darabszám/pont a cellában, koppintásra napi nézet. |
| `resources/css/admin.css:380`, `384` | `.vb-btn-sm` (30 px) és `.vb-btn-icon` (30 px) globálisan 44 px alatt (űrlapok, kártyák, táblázat-sorok gombjai). | `@media (pointer: coarse)` alatt `min-height: 44px` — oldalanként ellenőrizni kell, mert sűrű elrendezéseket tolhat szét. |
| `resources/css/admin.css:333` | Alap `.vb-btn` 36 px magas (kivéve az oldalfejlécet és a sor-menüt). | Mint fent, a durva mutatójú eszközökre emelve. |
| `resources/css/admin.css:3043` | Lapozó (`.vb-pagination`) gombjai kicsik, a szöveg és a navigáció egy sorban. | ≤480 px-en két sorba tördelés és 44 px-es gombok. |
| `resources/css/admin.css:2799` | A dátumszűrő mezők `max-width: 140px`, `vb-input-sm` magasság 44 px alatt. | Mobilon teljes szélességű, 44 px-es mezők. |
