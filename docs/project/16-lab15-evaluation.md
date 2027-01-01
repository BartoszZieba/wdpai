# Lab 15 — ewaluacja projektu (36 kryteriów)

Data audytu: **2026-12-28**; aktualizacja po `feature/lab15-final`: **2027-01-01**
Repo: `https://github.com/BartoszZieba/wdpai`
Gałąź audytowana: `main` po merge'u PR #21 (`080a42e`), następnie branch `feature/lab15-final` (testy, CRON, upload, zrzuty, README; bez publicznego deploy)
Wymagania: `docs/project/requirements-lab15.txt` (Lab 15, 36 kryteriów)

## 1. Wynik

| Stan | Punkty | Procent | Ocena |
|---|---:|---:|---:|
| `main` po merge'u Lab 13 i Lab 14 (przed poprawkami Lab 15) | **29,5 / 36** | **81,9%** | **4,5** |
| Po wejściu `feature/lab15-polish` (Fetch POST + raport WCAG) | **30,5 / 36** | **84,7%** | **4,5** |
| Po wejściu `feature/lab15-translations` (tłumaczenia PL/EN) | **31,5 / 36** | **87,5%** | **4,5** |
| Po wejściu `feature/lab15-final` (testy, CRON, upload, screeny, README; bez publicznego deploy) | **35,0 / 36** | **97,2%** | **5,0** |

Warunek konieczny — backend obiektowy — jest spełniony: klasy, enkapsulacja, typy, repozytoria, encje, walidatory, serwis SMTP, DI w `public/index.php`.

Aktualny stan (po poprawkach Lab 15, tłumaczeniach oraz finalnym branchu `feature/lab15-final`) to **35,0 / 36 pkt**. Do maksimum brakuje **1,0 pkt** związanego wyłącznie z publicznym wdrożeniem: publiczny URL (kryterium 36, 0,5) i link do wdrożenia w README (kryterium 1, 0,5). Publiczny deploy został świadomie pominięty decyzją użytkownika (m06739).

## 2. Tabela 36 kryteriów

Legenda: ✅ = 1 pkt, 🟡 = 0,5 pkt, ❌ = 0 pkt.

| # | Kryterium | Stan | Pkt | Dowód / czego brakuje |
|---:|---|:---:|---:|---|
| 1 | Dokumentacja w README.md | 🟡 | 0,5 | README opisuje problem, funkcje, stos, wymagania, szybki start, routing, konta demo, architekturę przepływu, ERD, konfigurację, Security Bingo, e-mail, CRON, upload avatara, testy i deploy. Dodano zrzuty 5 web + 5 mobile (`docs/project/screenshots/`) oraz polecenia PHPUnit/CRON. Brakuje wyłącznie publicznego linku do wdrożenia. |
| 2 | Docker | ✅ | 1 | `docker-compose.yaml`: nginx, PHP-FPM, PostgreSQL, Mailpit, pgAdmin; nazwy usług, wolumen `pg-data`, healthcheck, porty i `.env.example`. Test na czystym klonie: po naprawie `container_name` (usuń globalną nazwę pgAdmina) `docker compose up -d --build` uruchamia stack, baza ma 8 tabel i dane demo. |
| 3 | Architektura aplikacji | ✅ | 1 | MVC: `public/index.php` → `App\Routing` → kontroler → `AppController::render()` → widok → `layout.html.php`; repozytoria i serwis są wstrzykiwane w fabryce kontrolerów. README zawiera opis przepływu i struktury. |
| 4 | Routing | ✅ | 1 | `src/Routing.php`: GET/POST/PATCH/DELETE, trasa statyczna, `{id}` z regexem `\d+`, query (`/tutors?level=&topic=`, `/dashboard?tab=`), kontrolowany 404. Test: `/tutors/abc` → 404. |
| 5 | Obiektowy backend | ✅ | 1 | `src/Models/*` (readonly), `Repository/*`, `Validation/*`, `Support/*`, `services/MailService.php`; kontrolery przyjmują zależności przez konstruktor, brak logiki SQL w widokach. |
| 6 | Diagram ERD w Mermaid | ✅ | 1 | Dodany bezpośrednio w README (`## Diagram ERD`); 8 tabel, PK, FK, atrybuty i relacje zgodne z `database/001_schema.sql`. |
| 7 | Git | ✅ | 1 | Małe commity z prefiksami, branche, PR-y i merge commity (historia od Lab 1). PR-y #1–#21 są zmergowane; `main` zawiera Lab 13, Lab 14, poprawki Lab 15 i tłumaczenia (`080a42e`). Branch `feature/lab15-final` jest przygotowany do PR i merge'u. |
| 8 | Realizacja tematu | ✅ | 1 | Spójny przepływ MaturaKorki: wyszukiwanie → profil → rezerwacja → panel ucznia → admin; dane z bazy, nie statyczne makiety. |
| 9 | HTML | ✅ | 1 | Semantyczne znaczniki, wspólne partiale (`header`, `nav`, `footer`, `tutor-card`), formularze z etykietami, typami pól i komunikatami błędów. |
| 10 | PostgreSQL | ✅ | 1 | PDO (`src/Database.php`), konfiguracja z env, prepared statements, jawne mapowanie w repozytoriach; test połączenia i danych na czystym klonie. |
| 11 | Złożoność bazy danych | ✅ | 1 | 8 tabel, PK/FK, `CHECK`, `UNIQUE`, indeksy, normalizacja tematów przez `tutor_topics`; typy kolumn dobrane do danych. |
| 12 | Eksport bazy do `.sql` | ✅ | 1 | `database/001_schema.sql` + `002_seed.sql` + migracje 003/004/005; import na pustej bazie działa (8 tabel, 3 konta, 6 korepetytorów, 4 rezerwacje; `scheduled_at` i `avatar_path` w schemacie). |
| 13 | PHP | ✅ | 1 | PHP 8.3, `declare(strict_types=1)`, typy parametrów/zwrotów, obsługa wyjątków w `public/index.php`, brak warningów w testach HTTP. |
| 14 | JavaScript | ✅ | 1 | `forms.js`, `users.js`, `nav.js`, `themes.js`, `theme-init.js`: walidacja klienta, zdarzenia, manipulacja DOM, funkcje i osobne pliki. |
| 15 | Fetch API (AJAX) | ✅ | 1 | `public/js/users.js`: GET `/api/users`, **POST `/api/users`**, PATCH `/api/users/{id}/block`, DELETE `/api/users/{id}`; JSON, statusy 201/204/422, ładowanie, błąd i aktualizacja UI. Formularz „Dodaj konto” w `/admin/users` tworzy konto przez Fetch POST; test curl/Playwright potwierdził 201, 422 i dopisanie wiersza. |
| 16 | Design | ✅ | 1 | Spójne tokeny i komponenty w `public/css/tokens.css`, `style.css`, `users.css`; typografia, paleta, odstępy, brak przypadkowych stylów inline. |
| 17 | Responsywność | ✅ | 1 | Co najmniej 5 widoków (home, tutors, tutor, booking, dashboard, panel admina, auth) przetestowanych na 320/360/390/768/1280/1440; brak poziomego scrolla na 360/390, menu mobilne, siatki i media queries. |
| 18 | Tryb dark/light mode | ✅ | 1 | `data-theme` na `<html>`, `localStorage` (`maturakorki-theme`), `prefers-color-scheme`, przełącznik; `public/js/theme-init.js` jest ładowany blokująco w `<head>` przed stylami i ustawia motyw przed pierwszym renderowaniem (CSP `script-src 'self'`). |
| 19 | Zgodność z WCAG | ✅ | 1 | Raport `docs/project/17-wcag-audit.md` (2026-12-28): Lighthouse 100/100 dla `/`, `/tutors`, `/tutors/1`, `/login`, `/register`, `/booking`; axe-core 0 naruszeń dla 7 widoków, w tym `/admin/users`; zrzuty w `docs/project/wcag/`. Naprawiono: kolejność nagłówków na `/tutors`, `aside` w `main`, link `back-to-top` poza landmarkiem. |
| 20 | Logowanie | ✅ | 1 | `SecurityController`: dane z tabeli `users`, `password_verify()`, generyczny błąd, `session_regenerate_id(true)`, przekierowanie na zapamiętany URL; rate limiting 3/15 min. |
| 21 | Sesja użytkownika | ✅ | 1 | Stan w sesji, regeneracja ID, cookie `HttpOnly`, `SameSite`, `Secure` na HTTPS; dane użytkownika odtwarzane z bazy, nie z pól klienta. |
| 22 | Uprawnienia użytkowników | ✅ | 1 | Serwerowe sprawdzanie sesji i roli dla `/dashboard`, `/booking`, `/booking/success`, `/admin/users` i `/api/users`; testy 403 dla ucznia i braku sesji. |
| 23 | Role użytkowników | ✅ | 1 | `student`, `tutor`, `admin` w bazie; osobne konta demo; admin ma panel i API, uczeń rezerwuje i widzi swoje lekcje. |
| 24 | Wylogowywanie | ✅ | 1 | `POST /logout` z CSRF, `Session::destroy()`, czyszczenie cookie; ponowne wejście na chronioną trasę → 303 na login. |
| 25 | Widoki, wyzwalacze, funkcje lub transakcje | ✅ | 1 | `set_updated_at()` + trigger `tutors_set_updated_at` w `001_schema.sql`; `BookingRepository::save()` w transakcji z `SELECT ... FOR UPDATE`; użycie ma realny scenariusz i jest w eksporcie. |
| 26 | Akcje na referencjach | ✅ | 1 | JOIN-y w `TutorRepository`/`BookingRepository`; FK z `ON DELETE CASCADE` (sloty/opinie/tematy), `RESTRICT` (tutor), `SET NULL` (user); uzasadnienie w README/ERD i `08-lab7-8-database.md`. |
| 27 | Bezpieczeństwo — Security Bingo | ✅ | 1 | README ma pełną tabelę dowodów: hashowanie, prepared statements, walidacja, escaping, CSRF, CSP, rate limiting, bezpieczne cookies, logi bez haseł, kody 4xx. Dodano **bezpieczny upload avatara**: `finfo`, limit 2 MB, `getimagesize`, whitelist JPEG/PNG/WebP, losowa nazwa, CSRF, katalog `public/uploads/avatars/`, URL w bazie (`src/services/AvatarService.php`, `tests/Unit/AvatarServiceTest.php`). |
| 28 | Brak replikacji kodu | ✅ | 1 | Wspólne partiale, `AppController::e()`, repozytoria, walidatory, `MailService`, jeden layout i wspólne klasy CSS. |
| 29 | Czystość i przejrzystość kodu | ✅ | 1 | `strict_types`, opisowe nazwy, krótkie metody, podział na warstwy, brak debugowania; historia commitów pokazuje porządki. |
| 30 | Tłumaczenia | ✅ | 1 | `lang/pl.php` i `lang/en.php` (te same klucze), `App\Support\Translator` (`t()`, `plural()`, `data()`, `jsMessages()`), `/language` z walidacją przekierowania, przełącznik `PL/EN` w nagłówku, `public/js/i18n.js` (`window.MK`). Przetłumaczone widoki, walidatory, komunikaty API, maile i JS; `/i18n-config.js` zewnętrzny z powodu CSP. Testy PL/EN i szczegóły: `18-lab15-translations.md`. |
| 31 | Testy jednostkowe | ✅ | 1 | PHPUnit 11 (`phpunit.xml`, `tests/Unit` i `tests/Feature`): 27 testów, 73 asercje, wynik `OK`. Przypadki poprawne i błędne dla `Booking`, `BookingValidator`, `Routing`, `Translator`, `AvatarService` i repozytorium przypomnień. Polecenie w README: `docker compose exec -T php composer install --no-interaction --prefer-dist` (jednorazowo po świeżym klonie), potem `docker compose exec -T php vendor/bin/phpunit`. Test czystego klonu potwierdzony. |
| 32 | CRON | ✅ | 1 | Usługa `cron` w `docker-compose.yaml` (co 300 s, czeka na wygenerowany `vendor/autoload.php`) + `bin/send-reminders.php`: przypomnienia 24 h przed lekcją, `claimReminder()`/`releaseReminder()` (idempotencja), logi, mail przez Mailpit, test integracyjny `BookingReminderRepositoryTest`; opis w README i `19-lab15-final.md`. |
| 33 | PHP Mailer | ✅ | 1 | `MailService` wysyła SMTP przez `fsockopen()` do Mailpita, dane z env, obsługa błędów nie blokuje rejestracji; test potwierdził wiadomość w Mailpicie i `mail=failed` przy awarii. |
| 34 | Upload zdjęcia | ✅ | 1 | `POST /profile/avatar`, `$_FILES`, `finfo` (JPEG/PNG/WebP), limit 2 MB, `getimagesize` (max 4096×4096), losowa nazwa `random_bytes(16)`, `public/uploads/avatars/`, `users.avatar_path` z URL-em, CSRF + sesja; test HTTP i `AvatarServiceTest`. |
| 35 | Zmienne w `.env` lub Key Vault | ✅ | 1 | `.env.example` i `.env.production.example`, `.env` w `.gitignore`, brak sekretów w historii; produkcja korzysta z env (Caddy/Compose). |
| 36 | Deploy | 🟡 | 0,5 | `compose.production.yaml` + `Caddyfile` + HTTPS przetestowane lokalnie (`https://localhost`, 200/308, Secure cookie); brak publicznego VPS, domeny i linku w README. |

**Suma:** 34 × 1 pkt + 2 × 0,5 pkt = **35,0 / 36** (97,2%, 5,0).

**Historia punktacji:** 29,0 / 36 (4,0) przed merge'em Lab 13/14 → 29,5 / 36 (4,5) po merge'u #19 → 30,5 / 36 (4,5) po dodaniu Fetch POST i raportu WCAG → 31,5 / 36 (4,5) po tłumaczeniach PL/EN → 35,0 / 36 (5,0) po testach, CRON, uploadzie, screenach i README (bez publicznego deploy).

## 3. Test na czystym klonie (dowód do kryterium 2)

Wykonano 2026-12-28 na branchu `feature/lab14-deploy`:

```bash
git clone --branch feature/lab14-deploy --single-branch https://github.com/BartoszZieba/wdpai.git repo-lab15-clean
cd repo-lab15-clean
cp .env.example .env
docker compose up -d --build
```

Pierwsza próba wykryła błąd przenośności: usługa `pgadmin-wdpai` miała globalne `container_name: ${PGADMIN_CONTAINER_NAME:-pg-admin}`, więc kolidowała z istniejącym kontenerem `pg-admin` z innego projektu. Usunięto `container_name` (Compose nadaje teraz nazwę zależną od projektu) i powtórzono test.

Po poprawce:

- `db`, `mailpit`, `pgadmin-wdpai`, `php`, `server` — uruchomione, `db` healthy,
- `GET /` → 200, `GET /tutors` → 200, `GET /tutors/1` → 200, `GET /tutors/abc` → 404, `GET /dashboard` → 303,
- PostgreSQL: `users=3`, `tutors=6`, `bookings=4`, łącznie 8 tabel,
- PHP 8.3.38, rozszerzenia `pdo_pgsql`, `pgsql`,
- `vendor/autoload.php` wygenerowany automatycznie w kontenerze `php`.

Stack testowy został usunięty, a lokalny stack deweloperski przywrócony.

## 4. Co zrobić, żeby podnieść ocenę

### Zrobione w Lab 15 polish

- ✅ merge Lab 13/14 do `main` — kryterium 7: 0,5 → 1 pkt,
- ✅ raport WCAG — kryterium 19: 0,5 → 1 pkt,
- ✅ Fetch POST — kryterium 15: 0,5 → 1 pkt,
- ✅ tłumaczenia PL/EN — kryterium 30: 0 → 1 pkt (`feature/lab15-translations`, `18-lab15-translations.md`).

### Zrobione w Lab 15 final (bez publicznego deploy)

- ✅ PHPUnit — kryterium 31: 0 → 1 pkt (`phpunit.xml`, `tests/`, 27 testów / 73 asercje),
- ✅ CRON — kryterium 32: 0 → 1 pkt (`cron` w Compose, `bin/send-reminders.php`, `005_lab15_final.sql`),
- ✅ upload avatara — kryterium 34: 0 → 1 pkt (`AvatarService`, `ProfileController`, `POST /profile/avatar`),
- ✅ bezpieczny upload w Security Bingo — kryterium 27: 0,5 → 1 pkt,
- ✅ zrzuty 5 web + 5 mobile i polecenia testów w README (kryterium 1 nadal 0,5 tylko z powodu braku publicznego linku).
- ❌ publiczny deploy — kryterium 36: 0,5 pkt; świadomie pominięty (m06739).

### P0 — przed demo (obowiązkowe)

1. **Powtórzyć clean-clone na finalnym `main`** po merge'u `feature/lab15-final`; clean-clone na `main` po PR #20 (`06cd88b`) przeszedł: 3 konta, 6 korepetytorów, 4 rezerwacje, `/` 200, `/admin/users` 303/200, `/nie-ma-takiej` 404.
2. ✅ **Dodać do README zrzuty 5 web + 5 mobile** z realnej aplikacji (nie z prototypu) — zrobione na `feature/lab15-final` (`docs/project/screenshots/`).

### P1 — szybkie punkty (0,5 pkt)

3. **Publiczny deploy** — VPS + domena + `compose.production.yaml`; wpisać URL i dane kont demo do README; kryterium 36: 0,5 → 1 pkt.

### P2 — większe braki (po 1 pkt, o ile czas)

4. ✅ **Tłumaczenia PL/EN** — zrobione na `feature/lab15-translations` (kryterium 30); `18-lab15-translations.md`.
5. ✅ **PHPUnit** — testy jednostkowe walidatorów, routingu, repozytorium/transakcji z przypadkami poprawnymi i błędnymi + polecenie w README (kryterium 31).
6. ✅ **CRON** — `bin/send-reminders.php` z logiem, idempotencją i dokumentacją (kryterium 32).
7. ✅ **Upload avatara** — `finfo`, limit, whitelist MIME/rozszerzeń, losowa nazwa, katalog uploadów, ścieżka w `users`; wiersz Security Bingo (kryteria 27 i 34: łącznie +1,5 pkt).

## 5. Scenariusz demo (do przedstawienia prowadzącemu)

1. **Uczeń:** login `student@maturakorki.pl` / `MaturaKorki123!` → `/dashboard` → `/tutors/1` → rezerwacja POST z CSRF → `/booking/success`; pokazać w bazie `bookings` i transakcję/FOR UPDATE.
2. **Admin:** login `admin@maturakorki.pl` → `/admin/users` → formularz „Dodaj konto” (Fetch POST 201), Fetch GET, PATCH blokady, DELETE; pokazać 403 dla ucznia na `/api/users`.
3. **Bezpieczeństwo:** błędne logowanie ×3 → 429; próba wejścia na `/admin/users` jako student → 403; XSS/SQLi w polach → escaping/prepared statements; cookie HttpOnly/SameSite/Secure.
4. **Motyw:** przełącznik light/dark, `localStorage`, brak FOUC (`theme-init.js`).
5. **Mail:** rejestracja → Mailpit `http://localhost:8025`.
6. **Baza:** `set_updated_at` trigger, JOIN-y, FK `ON DELETE`; import `database/*.sql` na pustej bazie.
7. **Deploy:** lokalny test `compose.production.yaml` z `https://localhost`; docelowo publiczny URL.
8. **Lab 15 final:** `docker compose exec -T php vendor/bin/phpunit`, `docker compose exec -T php php bin/send-reminders.php`, upload avatara na `/dashboard`, podgląd Mailpita.

## 6. Ograniczenia audytu

- Nie zaliczono elementów wyłącznie zadeklarowanych w dokumentacji bez działającego kodu lub testu.
- Brak publicznego VPS uniemożliwia przyznanie pełnego punktu za deploy; konfiguracja jest gotowa i przetestowana lokalnie.
- Ocena po merge'u Lab 13/14, poprawkach Lab 15, tłumaczeniach oraz finalnym branchu (testy, CRON, upload, screeny, README) to **35,0/36 (97,2%, 5,0)**; do maksimum brakuje 1,0 pkt związanego wyłącznie z publicznym wdrożeniem, świadomie pominiętym na życzenie użytkownika.
- Testy bezpieczeństwa i API z Lab 7–12 są udokumentowane w `docs/project/`, ale nie są automatycznym zestawem testów w repozytorium (dlatego kryterium 31 = 0).
