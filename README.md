# MaturaKorki — korepetycje z matematyki do matury

Projekt zaliczeniowy z przedmiotu **Projektowanie Aplikacji Internetowych (WDPAI)**.

Aplikacja internetowa dla maturzystów, którzy szukają korepetytora z matematyki. Pozwala filtrować profile po poziomie i dziale, sprawdzić opinie, zarezerwować termin i zarządzać lekcjami w panelu ucznia.

> Etap Lab 15: dane korepetytorów, terminów, opinii, rezerwacji i kont są w PostgreSQL. Aplikacja korzysta z PDO, encji i repozytoriów, ma działające logowanie, rejestrację, sesję, CSRF i wylogowanie oraz zabezpieczenia z Security Bingo: prepared statements, escaping, CSP, rate limiting logowania, bezpieczne cookies i bezpieczny upload avatara. Po utworzeniu konta wysyłana jest personalizowana wiadomość powitalna przez lokalny SMTP Mailpit, a usługa CRON wysyła przypomnienia o lekcjach w ciągu 24 godzin. Administrator zarządza kontami przez chronione API JSON i panel Fetch API. Projekt zawiera testy PHPUnit, tłumaczenia PL/EN oraz konfigurację produkcyjną Caddy/nginx/PHP-FPM/PostgreSQL. Publiczny deploy nie jest częścią tego etapu.

## Funkcje

| Obszar | Co robi |
|---|---|
| Strona główna | Landing z wyszukiwarką i polecanymi korepetytorami (`/`) |
| Wyniki | Lista profili + filtry poziomu i działu (`/tutors`) |
| Profil | Profil korepetytora, opinie i terminy (`/tutors/{id}`) |
| Rezerwacja | Formularz POST: termin, dane, notatka, zgoda; walidacja, CSRF i zapis w transakcji (`/booking`) |
| Potwierdzenie | Numer zgłoszenia i status „Oczekuje na akceptację” (`/booking/success`) |
| Panel ucznia | Najbliższe lekcje, historia i opinie z bazy (`/dashboard`) |
| Konta | Rejestracja, logowanie i wylogowanie; hasła jako `password_hash`, sesja, CSRF i ochrona stron |
| E-mail powitalny | Po rejestracji `MailService` wysyła wiadomość przez SMTP `mailpit:1025`; błąd poczty nie cofa konta |
| CRON — przypomnienia | Usługa `cron` i `bin/send-reminders.php`: przypomnienie 24 h przed lekcją, idempotentny claim i log |
| Upload avatara | `POST /profile/avatar`: walidacja MIME/rozmiaru/wymiarów, losowa nazwa, zapis w `public/uploads/avatars/`, URL w `users.avatar_path` |
| Testy jednostkowe | PHPUnit 11: `phpunit.xml`, `tests/Unit` i `tests/Feature` (walidacja, routing, tłumaczenia, avatary, repozytorium przypomnień) |
| Bezpieczeństwo | Security Bingo: prepared statements, escaping, CSP, rate limiting (3 próby / 15 min), bezpieczne cookies, HTTPS w produkcji |
| Walidacja JS | Komunikaty przy polach, podsumowanie błędów, licznik notatki i podgląd terminu (`public/js/forms.js`) |
| Panel administratora | Lista kont, tworzenie konta, blokowanie/odblokowanie i usuwanie przez Fetch API (`/admin/users`) |
| API JSON | Chronione endpointy `GET /api/users`, `POST /api/users`, `PATCH /api/users/{id}/block`, `DELETE /api/users/{id}` |
| Dostępność | Raport WCAG: Lighthouse 100/100 i axe-core 0 naruszeń; szczegóły w `docs/project/17-wcag-audit.md` |
| Motyw | Przełącznik light/dark w nagłówku, zapamiętywany w `localStorage` |
| Tłumaczenia | PL/EN: `Translator`, katalogi `lang/pl.php` i `lang/en.php`, przełącznik w nagłówku, tłumaczenie walidacji i JS (`window.MK`) |
| Nawigacja mobilna | Hamburger, panel pełnoekranowy, obsługa `Escape` i fokusu |
| Druk | Osobny widok `@media print` bez nawigacji i formularzy |
| Obsługa błędów | 404 dla nieznanych adresów, 500 dla wyjątków aplikacji |

## Zrzuty ekranu

Zrzuty pochodzą z działającej aplikacji (Docker Compose, dane demo, motyw jasny) i zostały wykonane 2026-01-01. Desktop: `1440×900`, mobile: `390×844` (pełna strona). Więcej plików: `docs/project/screenshots/`.

| Desktop | Mobile |
|---|---|
| <img src="docs/project/screenshots/desktop-01-home.png" alt="Strona główna — desktop" width="520"> | <img src="docs/project/screenshots/mobile-01-home.png" alt="Strona główna — mobile" width="190"> |
| <img src="docs/project/screenshots/desktop-02-tutors.png" alt="Lista korepetytorów — desktop" width="520"> | <img src="docs/project/screenshots/mobile-02-tutors.png" alt="Lista korepetytorów — mobile" width="190"> |
| <img src="docs/project/screenshots/desktop-03-tutor-profile.png" alt="Profil korepetytora — desktop" width="520"> | <img src="docs/project/screenshots/mobile-03-tutor-profile.png" alt="Profil korepetytora — mobile" width="190"> |
| <img src="docs/project/screenshots/desktop-04-booking.png" alt="Rezerwacja — desktop" width="520"> | <img src="docs/project/screenshots/mobile-04-booking.png" alt="Rezerwacja — mobile" width="190"> |
| <img src="docs/project/screenshots/desktop-05-dashboard.png" alt="Panel ucznia — desktop" width="520"> | <img src="docs/project/screenshots/mobile-05-dashboard.png" alt="Panel ucznia — mobile" width="190"> |

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 (PHP-FPM), autorski routing MVC |
| Serwer HTTP | nginx (FastCGI) |
| Baza danych | PostgreSQL 16, PDO, SQL (schemat + dane demo w `database/`) |
| Konteneryzacja | Docker Compose (dev i `compose.production.yaml`) |
| Produkcja | Caddy 2 (HTTPS + reverse proxy), nginx, PHP-FPM, PostgreSQL |
| Autoloading | Composer (PSR-4) |
| Stylowanie | CSS: custom properties, Flexbox, Grid, mobile-first; motyw light/dark |
| Tłumaczenia | PHP `App\Support\Translator`, katalogi `lang/pl.php` i `lang/en.php`, `public/js/i18n.js` |
| Narzędzia | Mailpit, pgAdmin, Ollama (profil `ai`) |

## Wymagania i szybki start

- Git
- Docker Desktop

```bash
git clone https://github.com/BartoszZieba/wdpai.git
cd wdpai
cp .env.example .env
docker compose up --build -d
```

Aplikacja: http://localhost:8080

Baza inicjalizuje się automatycznie przy pierwszym uruchomieniu wolumenu (`database/001_schema.sql`, `database/002_seed.sql`, `database/003_lab11_users_block.sql`, `database/004_lab12_security.sql`, `database/005_lab15_final.sql`). Aby odtworzyć bazę od zera:

```bash
docker compose down -v
docker compose up -d --build
```

> `vendor/` nie jest zapisywany w repozytorium. Autoloader generuje się automatycznie przy starcie kontenera `php`; ręcznie uruchom `docker compose exec php composer dump-autoload` tylko po zmianie `composer.json`.
>
> Ollama ma profil `ai`, więc domyślne `docker compose up` nie pobiera jej ani nie uruchamia.

### Produkcja (Lab 14)

Osobny plik `compose.production.yaml` uruchamia Caddy (publiczne 80/443 + automatyczny HTTPS), nginx, PHP-FPM i PostgreSQL bez publikowania portu bazy. Kod jest montowany tylko do odczytu, a `vendor/` trafia do nazwanego wolumenu. Konfiguracja: `.env.production.example` (skopiuj do `.env` na serwerze i ustaw `DOMAIN`, `POSTGRES_PASSWORD`).

```bash
# lokalny test produkcyjnego TLS (Caddy użyje lokalnego CA):
cp .env.production.example .env.production
# ustaw DOMAIN=localhost w .env.production
docker compose -f compose.production.yaml --env-file .env.production -p wdpai-prod up -d --build
curl -kI https://localhost/
docker compose -f compose.production.yaml --env-file .env.production -p wdpai-prod down -v
```

Na VPS: `cp .env.production.example .env`, uzupełnij domenę i hasło, a następnie `docker compose -f compose.production.yaml up -d --build`. Pełna instrukcja (VPS, SSH, UFW, DNS, aktualizacje, testy lokalne): `docs/project/15-lab14-deploy.md`. Publiczny URL nie jest jeszcze dostępny — konfiguracja została przetestowana lokalnie.

## Diagram ERD

```mermaid
erDiagram
    USERS ||--o{ BOOKINGS : "składa"
    TUTORS ||--o{ BOOKINGS : "otrzymuje"
    TUTORS ||--o{ TUTOR_SLOTS : "udostępnia"
    TUTORS ||--o{ TUTOR_REVIEWS : "ma"
    TUTORS ||--o{ TUTOR_TOPICS : "uczy"
    TOPICS ||--o{ TUTOR_TOPICS : "dotyczy"

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password_hash
        varchar role "student | tutor | admin"
        varchar avatar_path
        boolean is_blocked
        timestamptz created_at
    }

    LOGIN_ATTEMPTS {
        bigint id PK
        varchar email
        varchar ip_address
        boolean success
        timestamptz attempted_at
    }

    TUTORS {
        bigint id PK
        varchar name
        varchar headline
        varchar level
        integer price
        numeric rating
        varchar status
        timestamptz created_at
        timestamptz updated_at
    }

    TOPICS {
        bigint id PK
        varchar name UK
    }

    TUTOR_TOPICS {
        bigint tutor_id PK, FK
        bigint topic_id PK, FK
        integer sort_order
    }

    TUTOR_SLOTS {
        bigint id PK
        bigint tutor_id FK
        varchar label
        integer sort_order
        boolean is_available
    }

    TUTOR_REVIEWS {
        bigint id PK
        bigint tutor_id FK
        varchar author
        numeric rating
        text comment
        boolean is_visible
    }

    BOOKINGS {
        varchar id PK
        bigint user_id FK "nullable, ON DELETE SET NULL"
        bigint tutor_id FK
        varchar topic
        integer price
        varchar slot
        varchar student_name
        varchar email
        text note
        varchar status
        timestamptz scheduled_at "termin lekcji wyliczony ze slotu"
        timestamptz reminder_sent_at "claim przypomnienia CRON"
        timestamptz created_at
    }
```

Relacje wynikają z kluczy obcych w `database/001_schema.sql`: usunięcie użytkownika zostawia rezerwację z `user_id = NULL`, usunięcie korepetytora jest blokowane przez rezerwacje (`RESTRICT`), a jego sloty, opinie i przypisania tematów są usuwane kaskadowo. `login_attempts` jest niezależną tabelą audytową (powiązanie z e-mailem logiczne, bez FK).

## Routing

| Metoda | Ścieżka | Kontroler |
|---|---|---|
| GET | `/` | `DefaultController::index` |
| GET | `/tutors` | `TutorController::index` |
| GET | `/tutors/{id}` | `TutorController::show` |
| GET | `/booking` | `BookingController::index` |
| POST | `/booking` | `BookingController::store` |
| GET | `/booking/success` | `BookingController::success` |
| GET | `/dashboard` | `DashboardController::index` |
| GET | `/login` | `SecurityController::login` |
| POST | `/login` | `SecurityController::loginSubmit` |
| GET | `/register` | `SecurityController::register` |
| POST | `/register` | `SecurityController::registerSubmit` |
| POST | `/logout` | `SecurityController::logout` |
| POST | `/profile/avatar` | `ProfileController::uploadAvatar` (upload avatara, sesja + CSRF) |
| GET | `/language` | `LanguageController::index` (zmiana języka PL/EN + bezpieczny redirect) |
| GET | `/i18n-config.js` | `LanguageController::config` (konfiguracja tłumaczeń dla JS, zgodna z CSP) |
| GET | `/admin/users` | `AdminController::users` (tylko admin) |
| GET | `/api/users` | `UserApiController::index` (JSON, tylko admin) |
| POST | `/api/users` | `UserApiController::store` (JSON + CSRF, tylko admin) |
| PATCH | `/api/users/{id}/block` | `UserApiController::block` (JSON + CSRF, tylko admin) |
| DELETE | `/api/users/{id}` | `UserApiController::delete` (204 + CSRF, tylko admin) |
| — | nieznany adres | `DefaultController::notFound` + HTTP 404 |

## Rezerwacja (Lab 6)

Formularz `POST /booking` jest dostępny tylko dla zalogowanego użytkownika i walidowany po stronie serwera:

- dane osoby rezerwującej: pobierane z sesji, nie z pól formularza,
- termin: musi pochodzić z listy slotów korepetytora,
- notatka: maks. 300 znaków,
- zgoda: wymagana,
- CSRF: token z sesji sprawdzany przez `hash_equals`.

Po sukcesie aplikacja robi przekierowanie `303` na `/booking/success` (wzorzec Post/Redirect/Get). Błędy i wpisane wartości są przenoszone przez sesję (flash), a nowa rezerwacja pojawia się w `/dashboard`.

> Rezerwacja jest zapisywana w PostgreSQL przez `BookingRepository::save()` w transakcji. Wybrany termin jest blokowany przez `SELECT ... FOR UPDATE`; drugie równoległe żądanie na ten sam slot kończy się błędem „Ten termin został właśnie zajęty”.

## Konta (Lab 9)

Rejestracja tworzy konto w tabeli `users`, zapisuje hasło przez `password_hash()` i po sukcesie przenosi na `/login?registered=1&mail=sent`. Rejestracja nie ujawnia, czy e-mail już istnieje — duplikat kończy się tym samym przekierowaniem i komunikatem warunkowym (bez ponownej wysyłki). Logowanie sprawdza `password_verify()`, a po sukcesie wywołuje `session_regenerate_id(true)`; nieudane logowanie pokazuje generyczny komunikat „Nieprawidłowy e-mail lub hasło.”. Po 3 nieudanych próbach w 15 minutach (dla e-maila lub IP) logowanie zwraca HTTP 429 i blokuje formularz. Formularze mają CSRF, walidację serwerową i przekierowania PRG. Wylogowanie to `POST /logout` z tokenem CSRF — czyści sesję, cookie i wywołuje `session_destroy()`.

Strony `/dashboard`, `/booking` i `/booking/success` są chronione po stronie serwera. Panel ucznia pokazuje wyłącznie rezerwacje zalogowanego użytkownika; dane właściciela rezerwacji są brane z sesji, a nie z pól formularza. Po wejściu na chroniony adres jako gość aplikacja zapamiętuje docelowy URL i wraca do niego po logowaniu.

Konta demo (hasło `MaturaKorki123!`):

| Rola | E-mail |
|---|---|
| Uczeń | `student@maturakorki.pl` |
| Korepetytor | `tutor@maturakorki.pl` |
| Admin | `admin@maturakorki.pl` |

Szczegóły: `docs/project/10-lab9-auth.md`. Historyczny opis samych formularzy: `docs/project/07-auth-ui.md`.

## E-mail powitalny (Lab 13)

Po zapisaniu nowego konta `SecurityController` wywołuje `App\Service\MailService`, który łączy się z Mailpitem (`mailpit:1025`) przez `fsockopen()` i prowadzi jawną rozmowę SMTP (`EHLO`, `MAIL FROM`, `RCPT TO`, `DATA`, `QUIT`). Wiadomość ma kodowane UTF-8 nagłówki `From` i `Subject`, treść `text/plain; charset=UTF-8`, personalizowane imię oraz zabezpieczenie kropek (dot-stuffing).

Konto zapisujemy przed wysyłką. Gdy Mailpit jest niedostępny, rejestracja kończy się powodzeniem, przekierowanie zawiera `mail=failed`, a techniczny błąd trafia do logu PHP — użytkownik widzi tylko krótki komunikat. Panel Mailpita: http://localhost:8025. Szczegóły i testy: `docs/project/14-lab13-mail.md`.

## Struktura projektu

```
.
├── composer.json          # autoloading PSR-4
├── docker-compose.yaml
├── compose.production.yaml  # produkcja: Caddy + nginx + PHP-FPM + PostgreSQL
├── Caddyfile                # automatyczny HTTPS i reverse_proxy
├── .env.production.example  # szablon konfiguracji produkcji
├── bin/send-reminders.php  # CRON: przypomnienia o lekcjach (24 h)
├── database/              # schemat, seed i migracje 003/004/005 (init PostgreSQL)
├── lang/                  # katalogi tłumaczeń: pl.php, en.php
├── docker/                # obrazy nginx, PHP, PostgreSQL
├── public/                # jedyny publiczny katalog (front controller)
│   ├── css/tokens.css     # zmienne: kolory, typografia, odstępy, promienie
│   ├── css/style.css      # komponenty, widoki, RWD, druk, motyw ciemny
│   ├── css/users.css      # panel administratora i lista użytkowników
│   ├── js/theme-init.js   # ustawia motyw w <head> przed pierwszym renderowaniem
│   ├── js/themes.js       # przełącznik light/dark + localStorage
│   ├── js/i18n.js         # window.MK: tłumaczenia JS (t(), data())
│   ├── js/forms.js        # walidacja formularzy, licznik, wybrany termin
│   ├── js/users.js        # Fetch API: lista, blokowanie, usuwanie kont
│   ├── js/nav.js          # mobilne menu (hamburger, Escape, fokus)
│   ├── favicon.svg
│   ├── uploads/avatars/   # avatary użytkowników (pliki ignorowane przez Git)
│   ├── index.php
│   └── views/             # layout.html.php + szablony + partials/ (m.in. language-switch) + auth/
└── src/
    ├── Routing.php        # router (regex, parametry ścieżki)
    ├── controllers/       # AppController + kontrolery widoków + SecurityController + AdminController + UserApiController
    ├── Database.php       # połączenie PDO z PostgreSQL
    ├── Models/            # Tutor, Booking, User — encje readonly
    ├── Repository/        # TutorRepository, BookingRepository, UserRepository, LoginAttemptRepository
    ├── Exceptions/        # SlotUnavailableException, EmailAlreadyExistsException, AvatarUploadException
    ├── Validation/        # BookingValidator, AuthValidator — reguły formularzy
    ├── services/          # MailService (SMTP) i AvatarService (bezpieczny upload)
    └── Support/           # Session (CSRF, flash), Auth (sesja użytkownika), Request (HTTPS, nagłówki, IP), Translator (PL/EN)
```

Przepływ żądania: `public/index.php` → `App\Routing` → kontroler → `AppController::render()` → widok → `layout.html.php`. Zależności (PDO i repozytoria) są składane w `public/index.php` i przekazywane kontrolerom przez fabrykę w routerze.

Dane korepetytorów, terminów, opinii, rezerwacji i kont pochodzą z PostgreSQL. Schemat, seed i migracje: `database/001_schema.sql`, `database/002_seed.sql`, `database/003_lab11_users_block.sql`, `database/004_lab12_security.sql` i `database/005_lab15_final.sql`; szczegóły: `docs/project/08-lab7-8-database.md`, `docs/project/10-lab9-auth.md`, `docs/project/12-lab11-fetch.md`, `docs/project/13-lab12-security.md`, `docs/project/14-lab13-mail.md`, `docs/project/15-lab14-deploy.md` i `docs/project/19-lab15-final.md`.

## Konfiguracja

Wszystkie sekrety i parametry środowiska trzymamy w `.env` (ignorowanym przez Git). Wzór: `.env.example`.

| Zmienna | Opis |
|---|---|
| `APP_PORT` | port aplikacji (domyślnie 8080) |
| `DOMAIN` | domena produkcyjna używana przez Caddy (`.env.production`) |
| `PROXY_HTTP_PORT` / `PROXY_HTTPS_PORT` | opcjonalne porty hosta dla Caddy w produkcji (domyślnie 80/443) |
| `POSTGRES_*` | dane bazy PostgreSQL (kontener `db`) |
| `DB_*` | wewnętrzne dane połączenia PHP → PostgreSQL; ustawiane w `docker-compose.yaml` |
| `PGADMIN_*` | dane logowania pgAdmin |
| `MAILPIT_PORT` | port panelu Mailpit |
| `MAIL_HOST` | host SMTP w sieci Dockera (domyślnie `mailpit`) |
| `MAIL_PORT` | port SMTP (domyślnie `1025`; panel to `8025`) |
| `MAIL_FROM` | adres nadawcy wiadomości |
| `MAIL_FROM_NAME` | nazwa nadawcy w nagłówku `From` |
| `MAIL_TIMEOUT` | timeout połączenia SMTP w sekundach (domyślnie `10`) |
| `APP_FORCE_HTTPS` | `1` wymusza HTTPS w produkcji (domyślnie `0` lokalnie) |
| `TRUST_PROXY` | `1` tylko za zaufanym reverse proxy (`X-Forwarded-Proto`, `X-Forwarded-For`) |
| `SESSION_SAMESITE` | `Lax` (domyślnie), `Strict` lub `None` (None wymaga HTTPS) |

## Adresy usług

| Usługa | Adres |
|---|---|
| Aplikacja | http://localhost:8080 |
| Mailpit | http://localhost:8025 |
| pgAdmin | http://localhost:5050 |
| PostgreSQL | localhost:5433 |
| Ollama | http://localhost:11434 |

## Zasady developmentu

- Każda funkcja na osobnym branchu (`feature/...`, `fix/...`, `chore/...`).
- Małe, logiczne commity z prefiksem (`feat:`, `fix:`, `docs:`, `refactor:`, `chore:`).
- Zmiany trafiają do `main` przez Pull Request i **Create a merge commit** (bez squashowania).
- Sekrety wyłącznie w `.env`; do repozytorium trafia tylko `.env.example`.

## Bezpieczeństwo i Security Bingo (Lab 12)

Szczegóły, dowody i testy: `docs/project/13-lab12-security.md`. Kod: `src/Support/Request.php`, `src/Support/Session.php`, `src/Validation/AuthValidator.php`, `src/Repository/LoginAttemptRepository.php`, `src/controllers/SecurityController.php`, `docker/php/security.ini`.

| | A | B | C | D | E |
|---|---|---|---|---|---|
| **1** | ✅ Prepared statements / brak konkatenacji SQL | ✅ Generyczny komunikat logowania | ✅ Walidacja formatu e-maila po stronie serwera | ✅* Jedna instancja `UserRepository` na request (DI zamiast globalnego singletonu) | ✅* `Request::enforceHttps()` + HSTS + `Secure` cookie; produkcja: `APP_FORCE_HTTPS=1` |
| **2** | ✅ `GET` renderuje, dane tylko `POST` | ✅ CSRF w logowaniu | ✅ CSRF w rejestracji | ✅ Limity długości pól (imię 3–80, e-mail 254, hasło 8–72 B, notatka 300) | ✅ `password_hash()` / `password_verify()` |
| **3** | ✅ Hasła nigdy w logach ani w tabeli prób | ✅ `session_regenerate_id(true)` po logowaniu | ✅ Cookie `HttpOnly` | ✅ Cookie `Secure` na HTTPS / za proxy | ✅ Cookie `SameSite=Lax` (konfigurowalne) |
| **4** | ✅ Limit 3 nieudanych prób / 15 min na e-mail lub IP → 429 | ✅ Złożoność hasła: 8–72 B, wielka/mała litera, cyfra, znak specjalny | ✅ Unikalny e-mail + obsługa duplikatu bez ujawniania | ✅ Escaping `e()` + CSP; test XSS pokazał `&lt;script&gt;` | ✅ `display_errors=Off`, wyjątki → widok 500 bez stack trace |
| **5** | ✅ Kody 400/401/403/404/422/429/500 | ✅ Hasło nie trafia do widoków ani sesji | ✅ Jawne kolumny w zapytaniach, bez `password_hash` w API | ✅ `POST /logout` + CSRF niszczy sesję i cookie | ✅ Nieudane i udane próby w `login_attempts` + `error_log`, bez haseł |

Najważniejsze zachowania: po 3 nieudanych próbach logowania formularz jest blokowany na 15 minut (HTTP 429), zablokowane konto dostaje HTTP 403, a duplikat e-maila przy rejestracji nie ujawnia istnienia konta. Lokalnie działa HTTP; w produkcji należy ustawić `APP_FORCE_HTTPS=1` (opcjonalnie `TRUST_PROXY=1` za reverse proxy).

`* D1` — zamiast globalnego singletonu jest jedna instancja `UserRepository` na żądanie, wstrzykiwana z `public/index.php` (DI). `* E1` — wymuszenie HTTPS jest konfigurowalne przez `APP_FORCE_HTTPS`; lokalny Docker działa po HTTP, produkcja ustawia `1`.

**Bezpieczny upload avatara (kryteria 27 i 34):** `POST /profile/avatar` wymaga zalogowania i CSRF; `AvatarService` sprawdza rozmiar (max 2 MB), rzeczywisty MIME przez `finfo` (JPEG/PNG/WebP), typ i wymiary obrazu przez `getimagesize` (max 4096×4096), nadaje losową nazwę `bin2hex(random_bytes(16))`, zapisuje plik w dedykowanym `public/uploads/avatars/`, a w bazie przechowuje wyłącznie względny URL `users.avatar_path`. Stary plik jest usuwany dopiero po udanym zapisie i tylko w katalogu uploadów. Dowód: `src/services/AvatarService.php`, test HTTP i `tests/Unit/AvatarServiceTest.php`.

## Panel administratora i API (Lab 11)

Panel `/admin/users` jest dostępny tylko dla administratora i pobiera dane asynchronicznie przez Fetch API. Endpointy zwracają wyłącznie JSON, nigdy `password_hash`:

| Metoda | Endpoint | Sukces | Zasady |
|---|---|---|---|
| GET | `/api/users` | 200 `{"data":[...]}` | tylko admin |
| POST | `/api/users` | 201 `{"data":{...}}` | admin + `X-CSRF-Token`; body `{"name","email","role","password","password_confirm"}` |
| PATCH | `/api/users/{id}/block` | 200 `{"data":{"id","isBlocked"}}` | admin + `X-CSRF-Token`; body `{"isBlocked": true\|false}` |
| DELETE | `/api/users/{id}` | 204 bez treści | admin + `X-CSRF-Token` |

Błędy: 400 zły JSON, 403 brak sesji/roli/CSRF, 404 brak konta, 422 niepoprawne dane (np. za słabe hasło, duplikat e-maila, zły `isBlocked`) lub próba zablokowania/usunięcia własnego konta. Zablokowane konto nie może się zalogować („Konto jest zablokowane.”). Publiczna rejestracja ignoruje rolę spoza whitelisty `student`/`tutor` (np. `role=admin` tworzy konto ucznia); formularz administracyjny pozwala utworzyć konto `student` lub `tutor`.

Testy: 35/35 sprawdzeń HTTP API (uprawnienia, CSRF, blokowanie, odblokowanie, walidacja, usuwanie, 204/404/422), testy POST `/api/users` (201, 422 dla duplikatu i błędnych danych) oraz test UI w Chromium (formularz „Dodaj konto” z walidacją, blokada/odblokowanie, błąd API, usuwanie z potwierdzeniem, 390 px bez poziomego scrolla). Szczegóły: `docs/project/12-lab11-fetch.md`; Lab 10: `docs/project/11-lab10-javascript.md`.

Widoki są renderowane serwerowo w PHP; stylowanie znajduje się w `public/css/tokens.css`, `public/css/style.css` i `public/css/users.css`, motyw obsługuje `public/js/themes.js`, menu `public/js/nav.js`, walidację `public/js/forms.js`, a panel admina `public/js/users.js`.

## Dostępność (WCAG)

Raport z audytu dostępności znajduje się w `docs/project/17-wcag-audit.md`. Lighthouse 13.9.1 (kategoria accessibility) uzyskał 100/100 dla `/`, `/tutors`, `/tutors/1`, `/login`, `/register` i `/booking`; axe-core 4.11.0 nie zgłasza naruszeń również na chronionym `/admin/users`. Zrzuty ekranu i opis napraw (kolejność nagłówków, landmarki, formularz Fetch POST) są w raporcie oraz w `docs/project/wcag/`.

## Motyw light/dark

Domyślnie strona korzysta z ustawienia systemowego (`prefers-color-scheme`). Kliknięcie przycisku w nagłówku zapisuje wybór w `localStorage` pod kluczem `maturakorki-theme`; kolejne wejścia go respektują. Blokujący skrypt ``/js/theme-init.js`` jest ładowany w `<head>` przed stylami i ustawia `data-theme` na `<html>` jeszcze przed pierwszym renderowaniem, żeby uniknąć mignięcia jasnej strony (FOUC).

## Tłumaczenia (Lab 15)

Interfejs działa w języku polskim (domyślnym) i angielskim. Przełącznik `PL / EN` znajduje się w nagłówku i wysyła żądanie do `GET /language?lang=pl|en&redirect=...`; wybrany język jest zapisywany w sesji. `App\Support\Translator` udostępnia `t()`, `plural()`, `data()` i `jsMessages()`, a teksty znajdują się w `lang/pl.php` i `lang/en.php`.

Tłumaczone są widoki, walidatory, komunikaty API, e-maile `MailService` oraz komunikaty JavaScript (`public/js/i18n.js` → `window.MK`). Konfiguracja dla przeglądarki jest serwowana jako zewnętrzny plik `/i18n-config.js`, ponieważ CSP `script-src 'self'` blokuje skrypty inline. Szczegóły, bezpieczeństwo przekierowań i wyniki testów: `docs/project/18-lab15-translations.md`.

## Testy

Testy jednostkowe i integracyjne uruchamiamy w kontenerze PHP:

```bash
# najpierw uruchom stack (baza musi działać dla testu repozytorium)
docker compose up -d --build
# jednorazowo po świeżym klonie — instaluje PHPUnit w ignorowanym vendor/
docker compose exec -T php composer install --no-interaction --prefer-dist
docker compose exec -T php vendor/bin/phpunit
```

Do działania aplikacji wystarcza autoloader generowany przy starcie; `composer install` jest potrzebny tylko do uruchomienia testów (PHPUnit jest zależnością deweloperską). Lokalny wynik: **OK (27 tests, 73 assertions)**. Test `tests/Feature/BookingReminderRepositoryTest.php` korzysta z PostgreSQL i danych demo; poza Dockerem jest automatycznie pomijany, jeśli baza jest niedostępna. Zakres: `Booking`, `BookingValidator`, `Routing`, `Translator`, `AvatarService` oraz repozytorium przypomnień (claim/release, cancelled).

## CRON i przypomnienia

Usługa `cron` w `docker-compose.yaml` co 300 s uruchamia skrypt `php /app/bin/send-reminders.php`. Skrypt szuka rezerwacji `pending`/`accepted` z `scheduled_at` w najbliższych 24 godzinach i bez `reminder_sent_at`, atomowo zajmuje ją przez `reminder_sent_at` (idempotencja) i wysyła e-mail przez `MailService` do Mailpita. Błąd SMTP zwalnia claim i zostawia wpis do ponowienia; wynik trafia do logów (`docker compose logs cron`).

```bash
docker compose exec -T php php bin/send-reminders.php
docker compose logs --tail=20 cron
```

## Upload avatara

Po zalogowaniu użytkownik zmienia zdjęcie w karcie „Twój avatar” na `/dashboard` (`multipart/form-data`, pole `avatar`, CSRF). Backend używa `src/services/AvatarService.php`: waliduje rozmiar (max 2 MB), MIME przez `finfo`, typ i wymiary przez `getimagesize` (max 4096×4096), losuje nazwę pliku i zapisuje go w `public/uploads/avatars/`; w `users.avatar_path` trzyma wyłącznie URL. Nagłówek renderuje zdjęcie, a gdy go nie ma — inicjały. Szczegóły i testy: `docs/project/19-lab15-final.md`.

Audyt Lab 15 po tłumaczeniach, testach, CRON i uploadzie: **35,0 / 36 (97,2%, 5,0)** — brakuje wyłącznie 1,0 pkt związanego z publicznym wdrożeniem (publiczny URL i link w README). Publiczny deploy nie jest wykonywany w tym etapie. Pełny opis: `docs/project/19-lab15-final.md`.

## Autorzy

- Bartosz Zięba — [@BartoszZieba](https://github.com/BartoszZieba)
