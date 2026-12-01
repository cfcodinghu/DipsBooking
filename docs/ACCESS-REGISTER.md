# Hozzáférés-nyilvántartás

Ki, mihez és milyen módon fér hozzá az éles DipsBooking-környezetben. Az első éles ügyfél előtt ki kell tölteni (`docs/LAUNCH-CHECKLIST.md` A14), és minden változáskor frissíteni kell.

**Ebbe a fájlba titok nem kerül:** jelszó, SSH-kulcs, API-kulcs, cron token és a titok-mentés jelszava nem. Csak az szerepel, *hol* van az adott titok (pl. „jelszókezelő, »DipsBooking éles« mappa”).

## Hozzáférések

Minden hozzáférés külön sor. Visszavonáskor a sor marad, a „Visszavonva” oszlop kitöltésével.

| Személy (név, szerep) | Rendszer | Hozzáférés szintje | Mód | Mikortól | Visszavonva | Ki ellenőrzi | Utolsó ellenőrzés |
|---|---|---|---|---|---|---|---|
| | SSH (VPS, `<deploy>` felhasználó) | pl. sudo | kulcsos SSH (jelszavas belépés tiltva, RB 1.2) | | | | |
| | Operátori fiók (`/admin`) | operátor | pl. jelszó + 2FA / belépési kód | | | | |
| | Adatbázis (MySQL) | pl. alkalmazás-felhasználó / root a szerveren | pl. csak `localhost`, SSH-n keresztül | | | | |
| | Tárhely / VPS-szolgáltató fiókja | pl. tulajdonos / technikai | pl. jelszó + 2FA | | | | |
| | Külső mentési tároló | pl. csak írás (szerver) / olvasás (visszaállítás) | pl. API-kulcs, 2FA a konzolon | | | | |
| | DNS-szolgáltató | | pl. jelszó + 2FA | | | | |
| | E-mail szolgáltató (SMTP / Resend) | | pl. jelszó + 2FA, API-kulcs | | | | |
| | GitHub (`cfcodinghu/DipsBooking`) | pl. admin / írás | pl. 2FA | | | | |

## Titkok helye

| Titok | Hol tároljuk | Kinek van hozzáférése | Utolsó csere |
|---|---|---|---|
| `.env` és `storage/keys/` titok-mentése (RB 10) | | | |
| A titok-mentés titkosító jelszava | | | |
| Cron token (RB 9) | | | |
| Adatbázis-jelszó | | | |
| E-mail szolgáltató jelszava / API-kulcsa | | | |

## Ellenőrzés

- **Ki ellenőrzi:** <név, szerep>
- **Gyakoriság:** <pl. negyedévente, és minden belépéskor/távozáskor>
- **Mit:** minden sorhoz tartozó hozzáférés még szükséges-e; a távozott személyek hozzáférése minden rendszerben visszavonva (SSH-kulcs törölve, fiók letiltva, megosztott titkok cserélve); a 2FA mindenhol be van kapcsolva, ahol a „Mód” oszlop előírja.
- **Rögzítés:** az „Utolsó ellenőrzés” oszlop dátuma és az ellenőrző neve.
