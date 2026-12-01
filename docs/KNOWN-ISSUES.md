# Ismert hibák

Nem javított, ismert hibák és tesztbukások. A javításuk külön ágon történik; amíg nyitottak, itt szerepelnek.

## KI-1 — `RescheduleEndpointTest::test_successful_reschedule_creates_chain_and_preserves_data` időnként bukik (flaky)

- **Összefoglaló:** a teszt nem determinisztikus; a CI-n és helyben is időnként bukik, ugyanazon a kódon.
- **Tünet:** `tests/Integration/RescheduleEndpointTest.php:386`. Az operátori áthelyezés (`POST /admin/bookings/{id}/reschedule`) után a válasz az eredeti foglalásra irányít vissza, nem az újra, vagyis az áthelyezés nem jött létre:
  `Redirect should point to the new booking, not the original`
- **Bizonyítékok:**
  - Ugyanazon a commiton (`6e02804`) a `disposable-database (8.3, 8.0)` job a push-futásban bukott (run `46636654316`, 11:27 UTC), a PR-futásban átment (run `46636853987`, 11:29 UTC).
  - Helyben 12:05 UTC-kor a teszt és az egész `RescheduleEndpointTest` osztály zöld volt.
  - A teszt-sorrend fix, tehát nem sorrend-függés okozza.
  - Korábbi észlelés: 2026-12-01, a `feature/security-hardening` teljes helyi futása (1999 tesztből 1 bukás), és egyedül futtatva a `develop` `ab71e3b` commitján is.
- **Nem ehhez tartozik:** a naplóban látható `Booking reschedule failed ... PDOException ... pattern=capacity` sor a `BookingConcurrencyTest::testDatabaseFailureAfterOriginalLockRollsBackEntireMove` szándékosan kiváltott hibája; minden futásban megjelenik.
- **Hipotézis (nem bizonyított):** egy korábbi teszt a közös tesztvállalkozáson `01TEST` előtagú, a „most”-hoz viszonyított időpontú foglalást hagy hátra, amit a `setUp` takarítása nem töröl, és ez bizonyos percekben lefedi a 11:00-os célidőpontot.
- **Kezelés:** a CI-n *Re-run failed jobs*. Ha gyakran bukik, kivizsgáljuk: a hátrahagyott foglalás megkeresése naplózással, és a `setUp` takarítás szigorítása.
