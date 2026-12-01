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

## KI-2 — `PublicContinuationTest::testTamperedContinuationIsRejected` időnként bukott (hibás teszt, javítva)

- **Állapot:** javítva a `feature/hardening-small` ágon. A kódban nincs hiba; a teszt hamisítása volt néha hatástalan.
- **Tünet:** a branding PR CI-jén egyszer: `Failed asserting that exception of type "App\Agent\OperationException" is thrown`; újrafuttatva zöld.
- **Ok:** a teszt a tokent úgy „hamisította”, hogy az első karakterét `'A'`-ra cserélte. A token `base64url(nonce ‖ secretbox)`, az első karakter a véletlen 24 bájtos nonce első 6 bitje, így 1/64 eséllyel már eleve `'A'` volt: a „hamisított” token azonos volt az eredetivel, és helyesen elfogadódott.
- **Bizonyíték:** a valódi osztályokkal 20 000 kiadott tokenből 329-nél (1,6% ≈ 1/64) volt a csere no-op, és pontosan ezek mentek át; 288 valódi bit-flip (a dekódolt token minden bájtja, 0x01 és 0x80) közül egy sem. 30 egymást követő célzott PHPUnit-futtatás (mindegyik eldobható MySQL-lel) a 4 GB-os fejlesztőgépen memóriahiány miatt megszakadt, ezért arról nincs eredmény; a 30 futásnál a buktatás várható esélye 1 − (63/64)³⁰ ≈ 38%, így ez a bizonyítékot nem erősítené. A javított tesztet a CI futtatja.
- **A tesztelt védelem:** `App\Agent\PayloadCipher` — libsodium `crypto_secretbox` (XSalsa20-Poly1305, hitelesített titkosítás); a `PublicContinuation::resolve()` ezután a `purpose`, a `business_id` (kötés a vállalkozáshoz) és az `expires` mezőt ellenőrzi. Bármely bájt módosítása a MAC-ellenőrzésen bukik.
- **Javítás:** a teszt a dekódolt bájtokban billent egy bitet (nonce eleje és vége, MAC, ciphertext, utolsó bájt — data provider), és előtte állítja, hogy a hamisított token különbözik az eredetitől. Ellentétes teszt: `testUntamperedContinuationStaysValidAfterReencoding` (a dekódolás/újrakódolás veszteségmentes, az eredeti token érvényes marad).
