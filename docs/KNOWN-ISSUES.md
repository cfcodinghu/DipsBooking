# Ismert hibák

Nem javított, ismert hibák és tesztbukások. A javításuk külön ágon történik; amíg nyitottak, itt szerepelnek.

## KI-1 — `RescheduleEndpointTest::test_successful_reschedule_creates_chain_and_preserves_data` bukik

- **Észlelve:** 2026-12-01, a `feature/security-hardening` ág teljes helyi futásán (1999 tesztből 1 bukás).
- **A `develop`-on is bukik:** igen. Ugyanez a teszt egyedül futtatva a `develop` `ab71e3b` commitján ugyanígy bukik, tehát nem a `feature/security-hardening` változtatásai okozzák.
- **Tünet:** `tests/Integration/RescheduleEndpointTest.php:386`. Az operátori áthelyezés (`POST /admin/bookings/{id}/reschedule`) után a válasz az eredeti foglalásra irányít vissza, nem az újra, vagyis maga az áthelyezés nem jött létre:
  `Redirect should point to the new booking, not the original`
- **Gyanú:** napszak-függő. Hajnalban átment, délelőtt bukott. A teszt a dátumokat a futás idejéből számolja.
- **Állapot:** nincs kivizsgálva. A GitHub Actions CI eredménye alapján döntünk a javításról, amely külön ágon készül.
