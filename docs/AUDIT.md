# DipsBooking — P1 audit

- **Ág:** `feature/audit` (a `develop` `e5f8b22` commitjából ágazik)
- **Dátum:** 2026-12-01
- **Módszer:** statikus kódolvasás (migrációk, `app/routes.php`, middleware-ek, controllerek, `app/Application/*`, `app/Agent/*`, lock fájlok). Tesztet nem futtattam: a hoston nincs PHP, a Dockeres futtatás pedig image-letöltéssel járt volna. Ahol egy állítás futtatás nélkül nem igazolható, „**bizonytalan**” jelölést kapott.
- **Jelölések:** ✅ rendben · ⚠️ kockázat vagy konvenció-sértés · ❌ hiányzó ellenőrzés

---

## 1. Táblák és kapcsolatok (ER-leírás)

A séma 33 migrációból áll (`app/Migrations/001…042`; a 012–017, 036–037 és 040 sorszám hiányzik). Valódi FOREIGN KEY csak egy részükön van, a többi kapcsolat implicit, és azt a kód tartja fenn.

### 1.1 Tenant-hez kötött táblák (`tenant_id NOT NULL`)

| Tábla | Migráció | `tenant_id` FK | Egyéb kapcsolatok | Megjegyzés |
|---|---|---|---|---|
| `services` | `005_create_services.php:15,37` | ✅ CASCADE | — | csak timeslot mintánál használt |
| `staff` | `006_create_staff.php:14,29` | ✅ CASCADE | — | van `email` mező (`:16`), de **nincs jelszó/login**; `UNIQUE(tenant_id,email)` `:27` |
| `availability` | `008_create_availability.php:16,25` | ✅ | `staff_id` → `staff` FK `:26` (NULL = vállalkozás-szintű) | |
| `resources` | `009_create_resources.php:14,29` | ✅ | — | 027 bővíti check-in/out napokkal |
| `business_users` | `011_create_business_users.php:18,32` | ✅ | — | `role` ∈ {owner, manager} `:22`; **`email` globálisan UNIQUE** `:29` → egy felhasználó egy tenant |
| `customers` | `019_create_customers.php:14,32` | ✅ | — | `UNIQUE(tenant_id,email)` `:28`; `notes`, `profile_data` mezők megvannak |
| `bookings` | `020_create_bookings.php:16,49` | ✅ | `customer_id` → `customers` FK `:50`; `service_id`, `staff_id`, `resource_id`, `event_id` (`:18–21`) **FK nélkül**; `rescheduled_to_id` önhivatkozás FK nélkül | `booking_pattern` soronként is tárolva `:17` |
| `reminders` | `020_create_bookings.php:56,66` | ✅ | `booking_id` → `bookings` FK `:65` | |
| `tenant_email_templates` | `022_…:26,38` | ✅ | — | `UNIQUE(tenant_id,type)` |
| `blocked_dates` | `023_create_blocked_dates.php:15,26` | ✅ | `staff_id` FK `:27`, `resource_id` FK `:28` | |
| `seasonal_pricing` | `024_create_seasonal_pricing.php:15,25` | ✅ | `resource_id` FK `:24` | |
| `capacity_slots` | `025_create_capacity_slots.php:20,35` | ✅ | — | **nincs service/resource kötés**, a kapacitás tenant-szintű |
| `events` | `026_create_events.php:24,46` | ✅ | — | |
| `webhook_subscriptions` | `039_webhooks.php:7` | ❌ nincs FK | — | |
| `webhook_deliveries` | `039_webhooks.php:16` | ❌ nincs FK | `subscription_id` FK nélkül | |
| `agent_media_grants` | `035_media_grants.php:7` | ❌ nincs FK | — | |
| `customer_capabilities` | `041_customer_capabilities.php:10` | ❌ nincs FK | | |

### 1.2 Opcionális `tenant_id` (NULL = rendszerszintű)

`audit_log` (`004:23`), `email_log` (`021:14`), `agent_operation_receipts` és `agent_previews` (`031:10,22`), `delivery_outbox` (`033:7`). Ezek egyikén sincs FK.

### 1.3 Tenant nélküli (globális) táblák

`settings` (001), `operators`, `auth_emails`, `login_tokens` (002), `api_keys` (010, **nincs tenant-kötés**, lásd 3.3), `rate_limits` (018), `service_staff` (007: csak `service_id`/`staff_id` FK, tenant implicit), `business_applications` (028), `agent_rate_budgets` (029), `agent_connections` (030: a tenant-hozzáférés a `business_ids` JSON mezőben van, `:13`), `agent_credentials` (030), `oauth_*` (032), `system_job_requests` (038), `customer_recovery_limits` (041:21).

### 1.4 Kapcsolati vázlat

```
tenants 1─* services *─* staff            (service_staff)
tenants 1─* staff 1─* availability         (staff_id NULL = üzleti nyitvatartás)
tenants 1─* resources 1─* seasonal_pricing
tenants 1─* capacity_slots
tenants 1─* events
tenants 1─* customers 1─* bookings
bookings *─0..1 services / staff / resources / events   (FK nélkül)
bookings 1─* reminders
tenants 1─* business_users                (owner | manager)
operators                                  (globális, minden tenant)
agent_connections.business_ids[]  →  tenants  (JSON, FK nélkül)
```

**A foglalási minta tenant-szintű:** `tenants.booking_pattern` (`003_create_tenants.php:19`). Az alapértelmezett időzóna `'UTC'` (`003_create_tenants.php:18`), lásd 5. és 9. pont.

---

## 2. Szerepkörök és jogosultság-ellenőrzés

### 2.1 Szerepkörök

| Szerepkör | Honnan jön | `ActorContext::role` |
|---|---|---|
| Operátor | `operators` tábla, session `auth_type=operator` (`app/Engine/Auth.php:362`) | `operator` |
| Tulajdonos | `business_users.role='owner'` | `business_owner` (`app/Agent/PrincipalResolver.php:84–88`) |
| Menedzser | `business_users.role='manager'` | `business_manager` |
| Ellenőrzött ügyfél | customer capability (`PrincipalResolver.php:27–50`) | `verified_customer` |
| Anonim foglaló | nyilvános API (`BookingApiController.php:300–307`) | `prospective_customer` |

**Elnevezési csapda:** az `ActorContext::isStaff()` (`app/Agent/ActorContext.php:39–42`) jelentése „operátor, tulajdonos vagy menedzser”, nem a `staff` tábla munkatársa. Az `Access::tenant()` alapértelmezett `$minimumRole = 'staff'` paramétere (`app/Application/Shared/Access.php:17`) is ezt jelenti. Ha bevezetünk egy valódi „munkatárs” szerepkört (8. pont), ezt át kell nevezni.

### 2.2 Az ellenőrzés rétegei

1. **`AuthMiddleware`** (`app/Middleware/AuthMiddleware.php`)
   - Nincs session → átirányítás a login oldalra (`:44–46`).
   - Operátor → mindent átenged (`:53–55`).
   - Business user → az `OPERATOR_ONLY_PREFIXES` csak a `/admin/settings` és a `/admin/deletion-queue` (`:33–36`). Ha van `{tenant_id}` route-paraméter, a session `auth_tenant_id`-jához hasonlít (`:69–75`).
   - ⚠️ Csak a **sessionből** dolgozik: az `Auth::check()` (`Auth.php:286–308`) nem olvassa újra a `business_users.is_active`/`role` mezőt. Deaktiváláskor a session nem érvénytelenedik: a `TeamService`-ben nincs session-kezelés.
   - ⚠️ Az `{id}` nevű paraméterű tenant-route-okat (`/admin/tenants/{id}/edit|archive|activate`, `routes.php:181–184`) a middleware nem vizsgálja. A controller és a szolgáltatás viszont operátorra korlátoz (`TenantsController.php:88`, `BusinessService.php:96–125`: az `BusinessAccess::actor` alapértelmezett policy-ja `operator`).
2. **Legacy controller-ellenőrzés:** `Auth::canAccessTenant()` (`Auth.php:518–529`) és `Auth::canManageTenant()` (`Auth.php:538–545`). Ezek szintén csak sessionből dolgoznak. Használják: `CalendarController.php:41,99,162`, `CustomersController.php:36,75,164`, `ServiceController.php:173`, `StaffController.php:181–185`, `ResourceController.php:179`, `AvailabilityController.php:219`, `BlockedDatesController.php:128`, `CapacitySlotsController.php:31`, `EventsController.php:33,79,110`, `TenantSettingsController.php:175`, `BusinessUsersController.php:105–109`, `BookingsController.php:262`.
3. **Ad hoc `Auth::isOperator()`:** `DashboardController.php:27`, `TenantsController.php:39,67,88,227`, `BookingsController.php:52,89,118,208,525`, `ApplicationsController.php:31`, `ImpersonationController.php:31`, `UpdateController.php:42,59,76,202,271`.
4. **Alkalmazási réteg (DB-ből frissített aktor).** A `SessionActor::resolve()` (`app/Agent/SessionActor.php:12–35`) → `PrincipalResolver::resolve()` minden híváskor újraolvassa az `operators`/`business_users` rekordot, az `is_active`-ot és a szerepkört (`PrincipalResolver.php:57–99`). A tenant-kapuk:
   - **`ActorContext::business()`** (`ActorContext.php:25–37`) a központi kapu: a kért azonosítónak benne kell lennie a szerver által feloldott `businessIds`-ban, különben 404.
   - **`Access::tenant()`** (`Shared/Access.php:14–45`): refresh, `business()`, szerepkör, scope és archivált-szűrés. Hívói: `CustomerDirectory.php:17,59,119`, `WebhookService.php:26,41,372,383`, `MediaService.php:17,64,176,321`, `EmailTemplates.php:37,63`, `SettingsService.php:16,174`.
   - **`BusinessAccess::actor()` + `::tenant()`** (`Business/BusinessAccess.php:68–118`). Az `actor()` végzi a refresh-t, a policy- és a scope-ellenőrzést; a `tenant()` önmagában csak a `business()`-t hívja, ezért **mindig `actor()` után kell hívni**. Hívói: `BusinessService.php:36,107,125,147`, `DashboardService.php:22`, `TeamService.php:21,35,47,143,165,206`.
   - **Domain-saját kapuk**, amelyeket a CLAUDE.md nem említ: `BookingQueries::tenant()` (`Bookings/BookingQueries.php:13–25`), `BookingCommands::authorize()` (`Bookings/BookingCommands.php:413–442`, az aktív `business_users` rekordot is ellenőrzi), `CatalogService::authorizeActor()` és a tenant-feloldás (`Catalog/CatalogService.php:555–605`; írni csak operátor vagy tulajdonos tud, `:594`), `AvailabilityService::tenant()` (`Availability/AvailabilityService.php:13–16`), `DeletionService::authorize()` (`Privacy/DeletionService.php:13`), `PrivacyService` (`:23,134,172`).
5. **Agent API v2 / MCP:** `Executor::authorizeInput()` (`app/Agent/Executor.php:200–215`) a `business_id`-t `ActorContext::business()`-on át ellenőrzi. Írásnál zárolás és refresh után újra ellenőriz (`:72–84`). Ezután jön az `AuthorizationPolicy::authorize()` (`app/Agent/AuthorizationPolicy.php:19–44`).
6. **Agent API v1:** `AgentAuthMiddleware` (`app/Middleware/AgentAuthMiddleware.php:30–90`): csak bearer kulcs és scope. **Nincs tenant-ellenőrzés**, lásd 3.3.

**Összegzés:** az **írási** útvonalak szinte kivétel nélkül az alkalmazási rétegen mennek át, amely DB-ből frissített aktorral dolgozik ✅. Az **olvasó** admin nézetek egy része viszont csak session-alapú ellenőrzés után, közvetlen SQL-lel olvas (például `ServiceController.php:42–49`) ⚠️.

---

## 3. Route-lista és tenant-ellenőrzés

Forrás: `app/routes.php`. Minden route-on fut a globális middleware-lánc (`:27–34`). Az admin csoportot az `AuthMiddleware` védi (`:122–124`).

### 3.1 Admin, tenant-kontextusú route-ok (`/admin/tenants/{tenant_id}/…`)

| Route-csoport | `routes.php` | Middleware tenant-egyezés | Controller-kapu | Alkalmazási kapu | Értékelés |
|---|---|---|---|---|---|
| Webhookok (8) | 135–142 | ✅ | — | `SessionActor` → `WebhookService` → `Access::tenant` | ✅ |
| Tenant dashboard | 194 | ✅ | — | `BusinessUi::actor` → `DashboardService` → `BusinessAccess` | ✅ |
| Foglalások listája / exportja | 197, 199 | ✅ | — | `BookingQueries::browserPage/export` → `BookingQueries::tenant` | ✅ |
| Foglalás létrehozása (GET/POST) | 198, 200 | ✅ | `canAccessTenant` `BookingsController.php:262` | `BookingCommands` | ✅ |
| Foglalás részletei | 201 | ✅ | `bookingDetail()` `:554–575` | `BookingQueries::get` | ✅ |
| Státusz / áthelyezés | 202–203 | ✅ | `Booking::find($id)` **csak id alapján**, utána tenant-összevetés (`:195–199`, `:220–224`) | `BookingCommands::changeStatus/reschedule` | ⚠️ konvenció-sértés (1. szabály), de nem kihasználható |
| Business userek (5) | 206–210 | ✅ | `canAccessTenant` + `canManageTenant` `:105–109` | `TeamService` → `BusinessAccess` | ✅ |
| Tenant-beállítások (14) | 213–228 | ✅ | `canAccess` `:175` | `BrowserSettings` → `SettingsService` → `Access::tenant`; e-mail sablonok: `EmailTemplates` | ✅ |
| Ügyfelek (3) | 231–233 | ✅ | `canAccessTenant` | `CustomerDirectory` → `Access::tenant` | ✅ |
| Szolgáltatások (8) | 236–243 | ✅ | `canAccess` (session) | írás: `CatalogUi::mutate` → `CatalogService` ✅; olvasás: közvetlen SQL `tenant_id`-szűréssel `ServiceController.php:42–49` | ⚠️ olvasás csak session-ellenőrzéssel |
| Munkatársak (8) | 246–253 | ✅ | `canAccess` | mint fent; `StaffController.php:133–135` a `service_staff`-ot csak `staff_id` alapján olvassa (előtte a tenant-szűrt staff-betöltés lefut) | ⚠️ |
| Nyitvatartás (5) | 256–260 | ✅ | `canAccess` | `CatalogUi::schedule` | ⚠️ olvasás: session |
| Zárt napok (3) | 263–265 | ✅ | `canAccess` | `CatalogUi::mutate` | ⚠️ olvasás: session |
| Erőforrások (8) | 268–275 | ✅ | `canAccess` | `CatalogUi::mutate` | ⚠️ olvasás: session |
| Kapacitás-sávok (4) | 278–281 | ✅ | `canAccessTenant` és `canManageTenant` | `CatalogUi::mutate` | ⚠️ olvasás: session |
| Események (7) | 284–290 | ✅ | `canAccessTenant` és `canManageTenant` | `CatalogUi::mutate` | ⚠️ olvasás: session |
| Naptár (3) | 294–296 | ✅ | `canAccessTenant` | `BookingCalendar::load(BookingCommands::sessionActor())` `CalendarController.php:238` | ✅ |
| Megszemélyesítés | 299 | ✅ (operátornál nem releváns) | `isOperator` `ImpersonationController.php:31` | — | ✅ |

A „⚠️ olvasás: session” jelentése: a listázó és szerkesztő **nézetek** az adatot közvetlen SQL-lel, helyes `tenant_id`-szűréssel olvassák, de a jogosultságot csak a session alapján döntik el. Egy deaktivált vagy lefokozott felhasználó a session lejártáig (8 óra, „remember me” esetén tovább; `Auth.php:296–302`) **látja** ezeket az oldalakat, írni viszont nem tud. **Bizonytalan:** a nézetek többsége a `CatalogUi::versions()`/`version()`-t is hívja, ami `SessionActor`-t használ. Lehet, hogy emiatt ezek a nézetek deaktivált usernél hibára futnak, és nem jelenítenek meg adatot. Ezt integrációs teszttel kell eldönteni.

### 3.2 Admin, operátor-szintű route-ok

| Route | `routes.php` | Kapu | Értékelés |
|---|---|---|---|
| `/admin` | 127 | `isOperator`, business user → redirect (`AuthMiddleware.php:78–84`) | ✅ |
| `/admin/connections*` | 128–132 | `SessionActor` (saját kapcsolatok) | ✅ |
| `/admin/agent-reviews/{id}` | 133–134 | `PreviewStore::forReviewer` (`PreviewStore.php:99–100`) | ✅ |
| `/admin/settings*`, `/admin/account` | 145–156 | middleware-prefix (settings); `SystemUi::actor` | ✅ (`/admin/account` saját fiók) |
| `/admin/deletion-queue*` | 159–161 | middleware-prefix; a vevőt csak id alapján olvassa (`DeletionQueueController.php:84,115`), utána `DeletionService` | ✅ |
| `/admin/applications*` | 164–166 | `isOperator` (index), `ApplicationService` (approve/reject) | ✅ |
| `/admin/updates*` | 169–173 | `isOperator` mind az 5 metódusban | ✅ |
| `/admin/tenants` index/export/create/store | 177–180 | `isOperator` vagy `BusinessAccess` operátor-policy | ✅ |
| `/admin/tenants/{id}/edit|archive|activate` | 181–184 | **a middleware nem vizsgálja** (`{id}`, nem `{tenant_id}`); a controller és a `BusinessService` operátorra korlátoz | ✅, de törékeny |
| `/admin/bookings*` (cross-tenant) | 187–191 | `isOperator` mind az 5 metódusban | ✅ |

### 3.3 Nyilvános és API route-ok

| Route | `routes.php` | Tenant-feloldás | Értékelés |
|---|---|---|---|
| `/book/{slug}`, `/embed/{slug}.js`, `/api/{slug}/…` | 304–342 | slug → tenant. Az aktor `businessIds = [tenant.id]` (`BookingApiController.php:300–308`); a hivatkozott service/staff/resource rekordokat az `AvailabilityService::reference($t, …)` tenant-hez köti (`AvailabilityService.php:263–266,297`) | ✅ |
| `/book/{slug}/privacy/{customer_id}`, `/manage/{booking_id}` | 334–342 | customer capability (`PrincipalResolver.php:27–50`) | ✅ |
| `/cron/run`, `/cron/retention` | 345–346 | `cron_token` **GET paraméterben** (`CronController.php:30–33`) | ⚠️ a token bekerülhet a webszerver access logjába |
| **Agent API v2** `/api/agent/v2/*` | 53–69 | `business_id` → `ActorContext::business()` (`Executor.php:203–207`), írásnál újraellenőrzés (`:83–84`) | ✅ A `business_id` mező **nem kockázatos**: csak a szerver által feloldott `businessIds` halmazból választ, idegen azonosítóra 404 a válasz (`ActorContext.php:28–29`). |
| MCP `/mcp*` | 70–74 | ugyanaz az `Executor` | ✅ |
| **Agent API v1** `/api/agent/v1/{bookings,services,availability}` | 356–359 | ❌ a `tenant_id` **query-paraméterből** jön (`AgentApi/ResourceController.php:52,122,158`), és nincs `Access`-ellenőrzés | ⚠️❌ lásd lent |
| Agent API v1 `/tenants` | 356 | az összes tenantot listázza, az archiváltakat is (`ResourceController.php:31–36`) | ⚠️ |

**v1 részletesen:** az `api_keys` táblában nincs tenant-kötés (`010_create_api_keys.php:16–33`, `created_by` = operátor), vagyis minden v1 kulcs operátor-szintű, cross-tenant olvasási jogot ad. Ez upstream-tervezés, nem hiba: a release notes szerint a v1 legacy, csak olvasható (`docs/agent-api/release-notes.md:20`). Új kulcsot az alkalmazás nem ad ki: az `AgentAuth::generateKey()` (`app/Engine/AgentAuth.php:136`) hívója csak a `scripts/test-upgrade.php`. Ennek ellenére sérti a CLAUDE.md 1. és 2. szabályát. **Döntés kell:** kikapcsoljuk, tenant-hez kötjük, vagy dokumentált kivételként meghagyjuk.

### 3.4 Egyéb észrevételek

- `Booking::find()` (`app/Models/Booking.php:40–56`) és `Customer::find()` (`app/Models/Customer.php:25–28`) csak `id` alapján tölt. A `Booking::find` hívói (`BookingsController.php:195,220,238,443`) utólag összevetik a tenantot, ezért nem kihasználható, de sérti az 1. szabályt. A `Customer::find` és a `Customer::bookingsForCustomer` (`Customer.php:108–120`, tenant-szűrés nélkül) **halott kód**: az `app/` és a `templates/` alatt nincs hívójuk.
- A `templates/admin/layout.php:103–110` sablonban közvetlen SQL fut (tenant-név és -minta a sidebarhoz). Ez nem biztonsági hiba, de nézetben nem szerencsés.
- A `business_applications.id` sima `CHAR(26)`, nem `ascii` charsetű (`028:13`). Konvenció-eltérés.

---

## 4. Foglalási minták és a keverés korlátai

### 4.1 Hol van a korlát

A minta **tenant-attribútum**, és létrehozás után nem módosítható:

| Hely | Mit csinál |
|---|---|
| `003_create_tenants.php:19` | `tenants.booking_pattern` |
| `Business/BusinessService.php:111–112` | módosításnál `immutable` hiba |
| `Business/BusinessService.php:253–254` | létrehozáskor a négy érték egyike |
| `Business/BusinessService.php:301` | alapértelmezés: `timeslot` |
| `Bookings/BookingDraft.php:21–158` | `switch ($tenant['booking_pattern'])` határozza meg a foglalás felépítését, és a tenant mintáját írja a foglalásra (`:23`) |
| `Bookings/BookingCommands.php:130,138` | a foglalás mintája = a tenant mintája |
| `Availability/AvailabilityService.php:258–…` | `switch ($pattern)`, a tenant mintája alapján |
| `Engine/BookingService.php:402–416` | áthelyezésnél a **foglalás** saját `booking_pattern`-je alapján `match`-el (ez már soronkénti) |
| `Catalog/CatalogService.php:565` | katalógus-típus (services/resources/…) csak a hozzá illő tenant-mintán érhető el (`CatalogFields` `patterns`) |
| `Catalog/CatalogFields.php:307–308` | a blocked_date `staff_id` csak timeslot, a `resource_id` csak resource mintán |
| `Settings/SettingsService.php:22,39,175,187` | a booking-beállítások fül csak timeslot/resource mintán |
| Controllerek: `ServiceController.php:112` (`isTimeslot`), `ResourceController`, `EventsController`, `CapacitySlotsController`, `AvailabilityController`, `BlockedDatesController`, `StaffController` | a menüpontok és oldalak a tenant-mintához kötöttek |
| `templates/admin/layout.php:110`, `templates/booking/page.php` (11 hivatkozás), `BookingPageController.php:85` | a UI és a nyilvános oldal mintánként ágazik |

### 4.2 A kalkulátorok és a keveredés

| Kalkulátor | Foglaltság-lekérdezés | Keverésnél |
|---|---|---|
| `TimeSlotCalculator.php:306–321` | `tenant_id` + dátum, staff nélkül az **összes** foglalást nézi, **`booking_pattern`-szűrés nélkül** | ❌ staff nélküli timeslotnál egy kapacitás- vagy esemény-foglalás is blokkolná az idősávot |
| `ResourceCalculator.php:231–235, 320–324` | `resource_id` alapján | ✅ független |
| `CapacityCalculator.php:70–74, 198–202, 309–312` | `booking_pattern='capacity'` és tenant | ✅ független, de a kapacitás **tenant-szintű** (a `capacity_slots`-ban nincs service-kötés, `025:18–35`) |
| `EventCalculator.php:105–108, 121–123, 210–213` | `booking_pattern='event'` és `event_id` | ✅ független |

### 4.3 Mit kellene módosítani a keveréshez (becslés, nem terv)

1. **Adatmodell:** a „minta” a tenantról a katalógus-elemre kerül. A `services` kapjon egy `booking_pattern` (vagy `kind`) mezőt, vagy maradjanak a mintánkénti táblák (resources, events, capacity_slots), és a tenant a `tenants.booking_pattern` helyett egy engedélyezett-minták halmazt tároljon (például `enabled_patterns` JSON). Migráció `up`/`down` párral, a `demo-seed.php` frissítésével és a `db_version` léptetésével.
2. A `BookingDraft::build` (`BookingDraft.php:21–26`) és a `BookingCommands` (`:130,138`) a mintát a kiválasztott katalógus-elemből vegye, ne a tenantból. A bemenetben kötelező a minta vagy a célpont típusa.
3. `AvailabilityService` (`:258`): a minta a kérés paramétere legyen, és ellenőrizni kell, hogy az adott minta engedélyezve van-e a tenanton.
4. `TimeSlotCalculator::getExistingBookings` (`:308–312`): `booking_pattern='timeslot'`-szűrés, vagy tudatos döntés arról, hogy mely minták foglalják ugyanazt az erőforrást (például a staff erőforrás-foglalásnál is dolgozik-e).
5. A `CatalogService` és a `CatalogFields` `patterns`-ellenőrzései (`CatalogService.php:565`, `CatalogFields.php:307–308`), a `SettingsService` minta-feltételei, valamint az összes admin controller `isTimeslot`-szerű kapuja.
6. UI: admin sidebar (`layout.php:110`), nyilvános foglalóoldal (`templates/booking/page.php`), embed (`EmbedController`), e-mail sablonok mintánkénti ágai (`BookingNotifications`, `CalendarLinks`).
7. Agent API v2: az operáció-sémák (`business_*` és `availability_search`) mintafüggő mezői, valamint a parity ledger (`docs/agent-api/parity-ledger.md`) frissítése.
8. Tesztek: a meglévő mintánkénti flow-tesztek (`tests/Integration/*BookingFlowTest.php`, `AvailabilityAcceptanceTest.php`, `BookingConcurrencyTest.php`) mellé vegyes tenant-tesztek kellenek.

Méret: **nagy (L/XL)**. Ez a CLAUDE.md 7. szabálya szerinti üzletilogika-változtatás, csak kifejezett kérésre végezhető el.

---

## 5. Meglévő funkciók

> A teljes eredeti terv nem található a repóban (`docs/` alatt nincs sprint- vagy termékterv). Az összevetés a feladatleírásban felsorolt témákhoz és a CLAUDE.md-ben „külön feladatként” jelölt pontokhoz készült.

| Funkció | Állapot | Bizonyíték | Hiány |
|---|---|---|---|
| Operátor-dashboard | **van** | `DashboardController.php:25–31`, `DashboardService::operator` `:65` | — |
| Tenant-dashboard | **van** | `DashboardController.php:40`, `DashboardService::business` `:16`, `templates/admin/dashboard-business.php` | munkatársi nézet hiányzik |
| Naptár (nap/hét/hónap) | **van** | `routes.php:294–296`, `CalendarController.php:37,95,158`, `BookingCalendar` | drag-and-drop és munkatársankénti szűrés nincs (bizonytalan, a sablonokat nem néztem végig) |
| CRM (ügyfelek) | **részben** | lista/részletek/export: `routes.php:231–233`, `CustomerDirectory.php:14,57,78,117`; a `customers.notes` és `profile_data` mező létezik (`019:18–19`) | **nincs ügyfélszerkesztés** (a parity ledger C11 szándékosan rögzíti: „there is deliberately no customer-edit operation because the UI has none”), nincs címke, szegmens vagy jegyzet-UI |
| E-mail értesítések | **van** | `Mailer.php` (confirmation, reminder, cancellation, reschedule, staff_notification, approval_*), `022:16–17`, tenant-szintű sablon-felülírás | a „staff_notification” a tenant értesítési címére megy (`Mailer.php:1184,1247`; `tenants.notification_email` `003:48`), **nem az egyes munkatársaknak** |
| Emlékeztetők | **van** | `ReminderJob.php:9–…`, `tenants.send_reminders` és `reminder_hours_before` (`003:51–52`) | — |
| Webhookok | **van** | `WebhookService`, `routes.php:135–142` | — |
| SMS / push | **hiányzik** | nincs `sms` vagy `twilio` találat az `app/` alatt | — |
| Cron | **van** | `CronController.php:28–37` → `JobCoordinator::dispatch` (`JobCoordinator.php:110`), jobok: retention, reminders, deliveries, oauth_cleanup (`:19–22`, `:251–…`); admin „futtatás most” (`routes.php:152`) | a token GET-ben utazik (3.3) |
| i18n infrastruktúra | **van** | `Locale.php` (`__()`, plural, tenant-felülírások), `config/locales.php` 12 locale-lal (`:25–212`; en, nl, de, fr, es, id, it, ja, pt, pl, tr, ar) | — |
| Fordítások | **részben** | csak `lang/en/` (14 fájl) | **`hu` hiányzik** a `config/locales.php`-ból és a `lang/`-ból; a fallback `en` (`Locale.php:41`). A regiszter 11 nyelve fordítási fájl nélkül szintén csak angolul jelenik meg. |
| Új tenant időzónája `Europe/Budapest` | **hiányzik** | `BusinessService.php:294` (`default_timezone` vagy `'UTC'`), `SystemSettings.php:57` (`'UTC'`), `003:18` | CLAUDE.md 5. szabály |
| Migráció-visszagörgetés | **hiányzik** | a `Migrator` csak előre fut (`Migrator.php:27–…`, nincs `down`) | CLAUDE.md 3. szabály |
| Munkatárs-belépés | **hiányzik** | lásd 8. pont | — |

---

## 6. Függőségek licencei

A forrás a `composer.lock` és a `package-lock.json`. A projekt licence `AGPL-3.0-only` (`composer.json:5`, `package.json:4`).

### 6.1 Composer, éles (21 csomag)

| Licenc | Csomagok | AGPL-3.0 kompatibilis? |
|---|---|---|
| MIT | defuse/php-encryption, league/event, league/oauth2-server, league/uri(-interfaces), nyholm/psr7, paragonie/random_compat, psr/* (6), rlanvin/php-rrule, robinvdvleuten/ulid | ✅ |
| BSD-3-Clause | lcobucci/jwt, nikic/fast-route | ✅ |
| Apache-2.0 | opis/json-schema, opis/string, opis/uri | ✅ (az Apache-2.0 a GPLv3/AGPLv3-mal egyirányúan kompatibilis) |
| LGPL-2.1-only | phpmailer/phpmailer v6.12.0 | ✅ (az LGPL-2.1 a 3. szakasza révén (L)GPL-re emelhető; könyvtárként használva rendben van) |

### 6.2 Composer, dev (27 csomag)

Mind MIT vagy BSD-3-Clause (phpunit, sebastian/*, phar-io/* stb.). ✅ Nem kerül a terjesztett futó kódba, bár a commitolt `vendor/` tartalmazhatja: a dev-csomagok jelenlétét a `vendor/`-ben nem ellenőriztem.

### 6.3 npm

| Licenc | Darab | Típus | Kompatibilis? |
|---|---|---|---|
| MIT | 4 | **prod**: alpinejs, @alpinejs/csp, @vue/reactivity, @vue/shared | ✅ |
| ISC | 1 | **prod**: lucide | ✅ |
| MIT | 145 | dev | ✅ |
| MPL-2.0 | 12 | dev: lightningcss (+ platform-binárisok) | ✅ (csak build-eszköz, nem kerül a `public/assets`-be) |
| ISC, Apache-2.0, BSD-2/3, MIT-0, CC0-1.0, BlueOak-1.0.0 | 15 | dev | ✅ |
| CC-BY-4.0 | 1 | dev: caniuse-lite (adat) | ✅ (build-időben használt adat) |

**Eredmény:** nincs AGPL-lel összeférhetetlen függőség. A PHPStan a `tools/phpstan/` alatt külön van telepítve (MIT); ezt a lock fájlt nem vizsgáltam.

---

## 7. PHPStan baseline: a két gyanús pont

### 7.1 `$parts`, `AvailabilityService.php:274` (baseline: `phpstan-baseline.neon:39–43`, `count: 4`)

```php
// :238–243
if ($month !== null
    && (!is_string($month) || !preg_match('/^(20\d{2})-(0[1-9]|1[012])$/D', $month, $parts))) {
    throw new OperationException('invalid_month', 422);
}
```

A `$parts` négy használata (`:274`, `:275`, és kétszer a `:303`-ban) mind `if ($month !== null)` ágban van (`:271`, `:302`). Ha `$month !== null`, akkor vagy a `preg_match` lefutott és sikeres volt (vagyis a `$parts` 3 elemű), vagy kivétel dobódott. **Nem valódi hiba**, a PHPStan nem követi a rövidzáras feltételt. Javasolt (nem sürgős) javítás: `$parts = [];` a `:238` elé, vagy a hónap-parszolás kiemelése egy függvénybe. Ezután a baseline-bejegyzés törölhető.

### 7.2 `$actor`, `BookingApiController.php:315` (baseline: `phpstan-baseline.neon:177–181`)

A `try` blokkban (`:288–311`) az `$actor` a `:300`-ban kap értéket. Előtte csak az `Ulid::generate()` (`:289`) és egy `preg_match` (`:294`) fut, és egyik sem dob `OperationException`-t (`app/Engine/Ulid.php`-ben nincs `throw`). A `catch (OperationException)` ág (`:312–316`) tehát csak akkor futhat, ha az `$actor` már definiált, mert az `OperationException`-t csak a `BookingCommands::create` (`:308`) dobhatja. Más kivételt a `catch (\Throwable)` (`:319`) kezel, ami nem használja az `$actor`-t. **Ma nem valódi hiba, de törékeny:** ha valaki egy `OperationException`-t dobó hívást tesz a `:300` elé, `Undefined variable` lesz belőle. Javasolt: az `$actor` létrehozását a `try` elé kell tenni.

---

## 8. Staff szerepkör: munkatársi belépés

### 8.1 Jelenlegi állapot

- A `staff` rekord (`006_create_staff.php:12–29`) erőforrás-adat: van neve és e-mail címe, de nincs jelszava, szerepköre vagy `business_users`-kapcsolata.
- Belépni csak az `operators` és a `business_users` táblából lehet (`Auth.php:137–229`, a business_users ág `:172–177`).
- A `business_users.role` csak `owner` vagy `manager` lehet (`011:22`). A `PrincipalResolver` minden más értékre 401-et ad (`PrincipalResolver.php:84–88`).
- A `business_users.email` globálisan egyedi (`011:29`), a `staff.email` csak tenanton belül (`006:27`).
- Az `ActorContext::isStaff()` neve foglalt, és mást jelent (2.1).

### 8.2 Mi kellene hozzá (tervezési vázlat)

1. **Identitás:** két út van.
   (a) Új `business_users.role = 'staff'` és egy `business_users.staff_id` (FK → `staff.id`, `tenant_id`-egyezéssel). A meglévő login, jelszó-visszaállítás, OTP és magic link változatlanul működik (`routes.php:105–119`).
   (b) Login-mezők a `staff` táblán. **Az (a) javasolt**, mert az egész auth-réteg a `business_users`-re épül.
2. **Szerepkör a kódban:** `PrincipalResolver.php:84–88` (új `business_staff` szerepkör), `ActorContext::isStaff()` átnevezése (például `isBusinessMember()`), majd minden hívó átvizsgálása (`Access.php:32`, `BusinessAccess.php:89`, `AuthorizationPolicy.php:26–30`, `BookingCommands.php:413–442`, `CatalogService.php:594`). A `BookingCommands.php:425–436` az aktív `business_users` rekordot ellenőrzi, ezt is bővíteni kell.
3. **Adatszűrés:** a munkatárs csak a saját (`staff_id`) foglalásait és naptárát lássa. A `BookingQueries::tenant/browserPage`, a `BookingCalendar::load`, a `DashboardService::business`, valamint az admin `CalendarController` és `BookingsController` nézetei kapjanak `staff_id`-szűrést. Ügyféladatot csak a saját foglalásaihoz tartozó vevőkről lásson (`CustomerDirectory`).
4. **Útvonal-hozzáférés:** az `AuthMiddleware` most csak két operátor-prefixet tilt le (`AuthMiddleware.php:33–36`), a manager/owner különbséget a controllerek kezelik. Munkatársnál fehérlista-alapú engedélyezés kell (naptár, saját foglalások, saját profil, esetleg saját nyitvatartás és távollét).
5. **Scope-ok:** a `SessionActor` minden regisztrált scope-ot megad (`SessionActor.php:23–26`), a szűkítést a szerepkör végzi. Az Agent API-n (`ConnectionPresets`) kell egy munkatársi preset, vagy ki kell zárni a munkatársakat a kapcsolat-létrehozásból.
6. **UI:** meghívás a staff-szerkesztőből („belépés engedélyezése”), sidebar a szerepkör szerint (`templates/admin/layout.php`), i18n kulcsok (hu + en).
7. **Migráció:** `business_users.role` kibővítése és `staff_id` oszlop, `up`/`down` párral, `demo-seed.php` és `db_version`, valamint a parity ledger frissítése.
8. **Tesztek:** a `ManagerAccessRestrictionTest`-hez hasonló `StaffAccessRestrictionTest`, cross-staff és cross-tenant izoláció.

Méret: **közepes–nagy (M/L)**.

---

## 9. Javasolt módosított sprintterv

> Az eredeti sprintterv nincs a repóban. Az alábbi a tényleges kódállapotra és a CLAUDE.md-ben külön feladatként jelölt pontokra épül; a sorrend a kockázat és a függőségek szerint alakult. Méretek: S < 1 nap, M 1–3 nap, L 3–7 nap, XL > 1 hét (durva becslés).

| Sprint | Tartalom | Méret | Függ |
|---|---|---|---|
| **S0 (kész)** | Docker fejlesztői környezet, seed, lint/PHPStan CI (`e5f8b22`) | — | — |
| **S1: Biztonsági kiegészítések** | (1) döntés és megvalósítás az Agent API v1-ről (3.3); (2) session-újraellenőrzés: `Auth::check()` vagy `AuthMiddleware` olvassa újra az `is_active`/`role`/`tenant_id` mezőt, vagy deaktiváláskor a session érvénytelenítése (2.2, 3.1); (3) `Booking::find($id, $tenantId)` szignatúra, a halott `Customer::find`/`bookingsForCustomer` eltávolítása (3.4); (4) a cron token header-be vagy POST-ba (opcionális); (5) a két PHPStan baseline-pont kódjavítása és a baseline szűkítése (7.); (6) cross-tenant route-teszt minden `/admin/tenants/{tenant_id}/…` útvonalra | M | — |
| **S2: Migráció `down` támogatás** | `Migrator` bővítése visszafelé kompatibilisen (CLAUDE.md 3. szabály), rollback parancs a `scripts/migrate.php`-ba és `make` target | M | — |
| **S3: Magyar nyelv és helyi alapértelmezések** | `hu` a `config/locales.php`-ba, `lang/hu/*` (14 fájl), alapértelmezett és fallback locale `hu` (`Locale.php:41`, `APP_LOCALE`); új tenant időzónája `Europe/Budapest` (`BusinessService.php:294`, `SystemSettings.php:57`), HUF pénznem-alapértelmezés (ha kell), az `audit-i18n.py` zöld | L | S2 (ha a default-változás migrációt igényel) |
| **S4: Munkatársi belépés** | 8.2 szerint | M/L | S1, S2, S3 (új szövegek hu-ban) |
| **S5: CRM bővítés** | ügyfél szerkesztése (név, telefon, jegyzet), címkék; új `CustomerOperations` írási művelet, parity ledger frissítése | M | S3 |
| **S6: Értesítések bővítése** | munkatársanként küldött staff-értesítés (most a tenant-címre megy), opcionálisan SMS-csatorna (új függőség → licencellenőrzés) | M | S4 |
| **S7: Minták keverése (ha jóváhagyott)** | 4.3 szerint | XL | S2, S4 |

---

## Nyitott kérdések

1. **Agent API v1:** kikapcsoljuk, tenant-hez kötjük, vagy dokumentált kivételként meghagyjuk? Vannak-e éles v1 kulcsok? (3.3)
2. **Session-érvényesség:** elfogadható-e, hogy egy deaktivált business user a session lejártáig (8 óra, „remember me” esetén tovább) látja a katalógus-nézeteket? Ha nem, melyik megoldást választjuk: kérésenkénti DB-újraolvasás vagy session-verziószám? (2.2, 3.1)
3. **Minták keverése:** kell-e egyáltalán? Ha igen, melyik modell: minta katalógus-elemenként, vagy engedélyezett-minták halmaza a tenanton? Foglalhatja-e ugyanaz a munkatárs egyszerre egy idősávos és egy esemény-foglalás idejét? (4.3)
4. **Munkatárs-identitás:** `business_users.role='staff'` és `staff_id` (javasolt), vagy login a `staff` táblán? Mit láthat egy munkatárs az ügyfelekből? (8.2)
5. **Eredeti sprintterv:** hol van, és mennyire térhet el tőle a 9. pont?
6. **`hu` bevezetése:** a 11 nem fordított locale bent maradjon a `config/locales.php`-ban, vagy csak `hu` és `en` legyen elérhető?
7. **Pénznem és dátumformátum:** HUF, `Y. m. d.` és 24 órás formátum legyen az új tenantok alapértelmezése?
8. **Hiányzó FK-k:** pótoljuk a `bookings.service_id/staff_id/resource_id/event_id` és a webhook/media táblák FK-it, vagy maradjon az upstream szerinti állapot (az upstream-merge ütközéseit is figyelembe véve)?
9. **Tesztfuttatás:** ez az audit statikus. A 3.1-ben „bizonytalan”-nak jelölt viselkedést (deaktivált user és a katalógus-nézetek) egy célzott integrációs teszttel kell eldönteni. Futtathatom legközelebb Dockerben?
