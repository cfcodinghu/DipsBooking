# Döntések

A projekt kötelező érvényű döntései. Az indoklás és a háttér a `docs/AUDIT.md` megfelelő pontjában van. Új döntés új sorszámot kap; meglévő döntést csak új bejegyzéssel lehet felülírni, és a régi bejegyzést „felülírva: Dn” jelöléssel meg kell hagyni.

| # | Dátum | Döntés | Audit | Megvalósítás |
|---|---|---|---|---|
| D1 | 2026-12-01 | Agent API v1: alapból kikapcsolva | 3.3 | `feature/security-hardening` |
| D2 | 2026-12-01 | Deaktivált felhasználó: kérésenkénti DB-ellenőrzés | 2.2, 3.1 | `feature/security-hardening` |
| D3 | 2026-12-01 | Foglalási minták keverése: nem MVP | 4. | dokumentált korlát |
| D4 | 2026-12-01 | Munkatársi belépés: `staff` szerepkör a `business_users`-ben | 8. | P2.2 |
| D5 | 2026-12-01 | Nyelvlista: csak `hu` és `en` | 5. | P4 |
| D6 | 2026-12-01 | Ágmodell: `main` ← `develop` ← `feature/*`, upstream a `develop`-ba | — | `feature/lean-workflow` |
| D7 | 2026-12-01 | Munkamód: helyben csak lint és PHPStan, a CI az egyetlen kapu | — | `feature/lean-workflow` |

---

## D1 — Agent API v1: alapból kikapcsolva, tenant-hez kötött kulcs

- A `/api/agent/v1/*` útvonalak (a `/schema` is) csak `AGENT_API_V1_ENABLED=true` esetén léteznek. Alapértelmezés szerint a router nem regisztrálja őket, a válasz 404.
- Bekapcsolt állapotban is csak a kulcshoz tartozó tenant érhető el. A kötés az `api_keys.tenant_id` oszlop (043-as migráció).
  - Idegen vagy hiányzó `tenant_id` lekérdezésre a válasz 404, adat nélkül. Az ellenőrzés az `ActorContext::business()` kapun megy át, ugyanúgy, mint az Agent API v2-nél.
  - Tenant-kötés nélküli (régi, `tenant_id IS NULL`) kulcs semmilyen tenant adatát nem olvashatja (fail closed). A `/tenants` válasza ilyenkor üres lista.
  - A `/tenants` csak a kötött tenantot adja vissza.
- Új v1 kulcsot továbbra sem ad ki az alkalmazás; az `AgentAuth::generateKey()` opcionális `tenantId` paramétert kapott.
- **Kiegészítés (2026-12-01): a kulcs–tenant kötéshez nem építünk felületet.** A kötés csak SQL-lel (`UPDATE api_keys SET tenant_id = ? WHERE id = ?`) vagy az `AgentAuth::generateKey(..., tenantId: ...)` hívással történhet. Indoklás: a v1 legacy, alapból kikapcsolt (`AGENT_API_V1_ENABLED` hiányában vagy bármely `true`-tól eltérő értéknél a router nem is regisztrálja az útvonalait), az új integrációk az Agent API v2-t használják. Kötés nélküli kulcs bekapcsolt állapotban sem olvas semmit.
- Az Agent API v2 és az MCP nem változott.

## D2 — Deaktivált vagy eltávolított felhasználó: kérésenkénti ellenőrzés

- Business user minden admin kérésénél az `AuthMiddleware` az adatbázisból ellenőrzi, hogy a felhasználó aktív-e, és tagja-e még a session szerinti tenantnak (a tenant nem archivált). Az ellenőrzés a meglévő rétegen megy át: `Access::sessionMember()` → `PrincipalResolver` → `ActorContext::business()`.
- Ha nem: a session auth-kulcsai törlődnek, a válasz átirányítás a belépéshez (JSON kérésnél 401).
- A session szerepköre (`auth_role`) ugyanebből az olvasásból frissül, így egy lefokozott tulajdonos a következő kérésnél már menedzserként látja a felületet.
- Operátorokra nem vonatkozik (nincs `is_active` mezőjük).
- **Kiegészítés (2026-12-01): a session-szerepkör minden kérésnél az adatbázisból frissül, és ez így marad.** Ez túlmegy az eredeti döntés szövegén (aktív-e, van-e tagsága). Indoklás: a `RevokedMemberSessionTest` a javítás előtti kódon kimutatta, hogy a menedzserré lefokozott tulajdonos a session lejártáig megnyitotta a tulajdonosi `/settings`, `/services` és `/staff` oldalakat, mert ezek a session-ben tárolt szerepkörből döntenek (`Auth::canManageTenant()`). A frissítés ugyanabból az olvasásból jön, amely a tagságot ellenőrzi, plusz lekérdezés nélkül.

## D3 — Foglalási minták keverése: nem MVP

- Egy tenant pontosan egy foglalási mintát használ (`tenants.booking_pattern`), létrehozás után nem módosítható. Ez dokumentált korlát, nem hiba.
- Ismert következmény: a `TimeSlotCalculator` staff nélküli foglaltság-lekérdezése mintától független; a korlát miatt ez ma nem okoz hibát (AUDIT 4.2).
- A keverés terve az AUDIT 4.3-ban van; csak külön, kifejezett döntéssel kerülhet sorra (CLAUDE.md 7. szabály).

## D4 — Munkatársi belépés: `staff` szerepkör a `business_users` táblában

- A munkatárs a `business_users` táblában kap rekordot `role = 'staff'` értékkel és egy `staff_id` hivatkozással a `staff` táblára (AUDIT 8.2 (a) változat). A login, jelszó-visszaállítás, OTP és magic link változatlanul működik.
- Az `ActorContext::isStaff()` jelenlegi jelentése („operátor, tulajdonos vagy menedzser”) ütközik az új szerepkörrel; az átnevezés a P2.2 része.
- Ütemezés: P2.2.

## D5 — Nyelvlista: csak `hu` és `en`

- A `config/locales.php`-ban csak a `hu` és az `en` marad; a többi 11 fordítás nélküli locale kikerül.
- A `hu` locale-t és a `lang/hu/` fájlokat a P4 hozza létre; addig a lista változatlan.
- **Kiegészítés (2026-12-01, `feature/hu-locale`):** a fordítás nélküli locale-ok nem kerülnek ki a `config/locales.php`-ból, hanem rejtve maradnak: a nyelvválasztók (`Locale::localeOptions()`) csak a lefordított `hu`-t és `en`-t kínálják, egy már használt rejtett locale-t viszont megtartanak. A `hu` az alapértelmezett és fallback locale.

## D6 — Ágmodell

- A `main` a stabil ág. Csak a `develop`-ból kap változást, PR-ral. Az első ilyen PR, a #4 (`6c6ce80`) már bekerült.
- A `develop` a munkaág. Minden `feature/*` ág ebből ered, és PR-ral ide megy vissza.
- Az upstream (`NowSquare/VoxelBooking`) frissítéseit a `develop`-ba hozzuk (`git fetch upstream`, majd merge). Menete: `docs/UPSTREAM-SYNC.md`.
- A `main` már nem az upstream tükre. A GitHub „Sync fork” gombját a `main`-en nem használjuk.

## D7 — Munkamód

- A szabályok a `CLAUDE.md` „Munkafolyamat és tesztelés” szakaszában vannak: helyben csak lint és PHPStan fut, a PHPUnit-ot a GitHub Actions CI futtatja (ez az egyetlen kapu, a „Tenant isolation (required)” job kötelező). Push csak `feature/*` ágra megy, a PR base-e a `develop`.
- Indoklás: a gép 4 GB RAM-os, a teljes helyi PHPUnit-futás 15–60 percig tart, a CI viszont gyors és erős.

## D8 — Gép által olvasott szöveg angolul, a felület magyarul

- Az Agent API (v1 és v2), az MCP szerver és az OAuth protokoll-végpontjai (`/oauth/token`, `/oauth/register`, `/oauth/revoke`, `/.well-known/oauth-*`) minden szövege angol, az alkalmazás locale-jától függetlenül: műveletnevek és -leírások, az OpenAPI/MCP contract, a problem details címei és a JSON-hibaüzenetek.
- A felhasználói felület (admin, foglalási oldal, OAuth hozzájárulási oldal, agent-review oldal, a Kapcsolatok képernyő) és az e-mailek a felhasználó, illetve a vállalkozás nyelvén (alapból `hu`) maradnak.
- Megvalósítás: a globális `MachineLocaleMiddleware` ezeken az útvonalakon `Locale::useMachineLocale()`-lal az `en`-t kényszeríti (`Locale::MACHINE_LOCALE`). Az Outbox a kézbesítést `Locale::preserving()`-be csomagolja, így egy e-mail a vállalkozás nyelvén készül, de a nyelvváltás nem szivárog vissza a kérés válaszába.
- A parity gate és a contract hash-ek nem változnak (a hash nem tartalmazza a címeket és leírásokat), az `agent*.php` magyar fordításai a felületen jelennek meg.
