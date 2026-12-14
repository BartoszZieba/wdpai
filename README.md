# MaturaKorki — korepetycje z matematyki do matury

Projekt zaliczeniowy z przedmiotu **Projektowanie Aplikacji Internetowych (WDPAI)**.

Aplikacja internetowa dla maturzystów, którzy szukają korepetytora z matematyki. Pozwala filtrować profile po poziomie i dziale, sprawdzić opinie, zarezerwować termin i zarządzać lekcjami w panelu ucznia.

> Etap Lab 11: dane korepetytorów, terminów, opinii, rezerwacji i kont są w PostgreSQL. Aplikacja korzysta z PDO, encji i repozytoriów, ma działające logowanie, rejestrację, sesję, CSRF i wylogowanie. Formularze mają walidację po stronie klienta, a administrator zarządza kontami przez chronione API JSON i panel Fetch API.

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
| Walidacja JS | Komunikaty przy polach, podsumowanie błędów, licznik notatki i podgląd terminu (`public/js/forms.js`) |
| Panel administratora | Lista kont, blokowanie/odblokowanie i usuwanie przez Fetch API (`/admin/users`) |
| API JSON | Chronione endpointy `GET /api/users`, `PATCH /api/users/{id}/block`, `DELETE /api/users/{id}` |
| Motyw | Przełącznik light/dark w nagłówku, zapamiętywany w `localStorage` |
| Nawigacja mobilna | Hamburger, panel pełnoekranowy, obsługa `Escape` i fokusu |
| Druk | Osobny widok `@media print` bez nawigacji i formularzy |
| Obsługa błędów | 404 dla nieznanych adresów, 500 dla wyjątków aplikacji |

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 (PHP-FPM), autorski routing MVC |
| Serwer HTTP | nginx (FastCGI) |
| Baza danych | PostgreSQL 16, PDO, SQL (schemat + dane demo w `database/`) |
| Konteneryzacja | Docker Compose |
| Autoloading | Composer (PSR-4) |
| Stylowanie | CSS: custom properties, Flexbox, Grid, mobile-first; motyw light/dark |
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

Baza inicjalizuje się automatycznie przy pierwszym uruchomieniu wolumenu (`database/001_schema.sql`, `database/002_seed.sql`, `database/003_lab11_users_block.sql`). Aby odtworzyć bazę od zera:

```bash
docker compose down -v
docker compose up -d --build
```

> `vendor/` nie jest zapisywany w repozytorium. Autoloader generuje się automatycznie przy starcie kontenera `php`; ręcznie uruchom `docker compose exec php composer dump-autoload` tylko po zmianie `composer.json`.
>
> Ollama ma profil `ai`, więc domyślne `docker compose up` nie pobiera jej ani nie uruchamia.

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
| GET | `/admin/users` | `AdminController::users` (tylko admin) |
| GET | `/api/users` | `UserApiController::index` (JSON, tylko admin) |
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

Rejestracja tworzy konto w tabeli `users`, zapisuje hasło przez `password_hash()` i po sukcesie przenosi na `/login?registered=1`. Logowanie sprawdza `password_verify()`, a po sukcesie wywołuje `session_regenerate_id(true)`; nieudane logowanie zawsze pokazuje ten sam komunikat „Nieprawidłowy e-mail lub hasło.”. Formularze mają CSRF, walidację serwerową i przekierowania PRG. Wylogowanie to `POST /logout` z tokenem CSRF — czyści sesję i cookie.

Strony `/dashboard`, `/booking` i `/booking/success` są chronione po stronie serwera. Panel ucznia pokazuje wyłącznie rezerwacje zalogowanego użytkownika; dane właściciela rezerwacji są brane z sesji, a nie z pól formularza. Po wejściu na chroniony adres jako gość aplikacja zapamiętuje docelowy URL i wraca do niego po logowaniu.

Konta demo (hasło `MaturaKorki123!`):

| Rola | E-mail |
|---|---|
| Uczeń | `student@maturakorki.pl` |
| Korepetytor | `tutor@maturakorki.pl` |
| Admin | `admin@maturakorki.pl` |

Szczegóły: `docs/project/10-lab9-auth.md`. Historyczny opis samych formularzy: `docs/project/07-auth-ui.md`.

## Struktura projektu

```
.
├── composer.json          # autoloading PSR-4
├── docker-compose.yaml
├── database/              # schemat, seed i migracja 003 (init PostgreSQL)
├── docker/                # obrazy nginx, PHP, PostgreSQL
├── public/                # jedyny publiczny katalog (front controller)
│   ├── css/tokens.css     # zmienne: kolory, typografia, odstępy, promienie
│   ├── css/style.css      # komponenty, widoki, RWD, druk, motyw ciemny
│   ├── css/users.css      # panel administratora i lista użytkowników
│   ├── js/themes.js       # przełącznik light/dark + localStorage
│   ├── js/forms.js        # walidacja formularzy, licznik, wybrany termin
│   ├── js/users.js        # Fetch API: lista, blokowanie, usuwanie kont
│   ├── js/nav.js          # mobilne menu (hamburger, Escape, fokus)
│   ├── favicon.svg
│   ├── index.php
│   └── views/             # layout.html.php + szablony + partials/ + auth/
└── src/
    ├── Routing.php        # router (regex, parametry ścieżki)
    ├── controllers/       # AppController + kontrolery widoków + SecurityController + AdminController + UserApiController
    ├── Database.php       # połączenie PDO z PostgreSQL
    ├── Models/            # Tutor, Booking, User — encje readonly
    ├── Repository/        # TutorRepository, BookingRepository, UserRepository
    ├── Exceptions/        # SlotUnavailableException, EmailAlreadyExistsException
    ├── Validation/        # BookingValidator, AuthValidator — reguły formularzy
    └── Support/           # Session (CSRF, flash), Auth (sesja użytkownika)
```

Przepływ żądania: `public/index.php` → `App\Routing` → kontroler → `AppController::render()` → widok → `layout.html.php`. Zależności (PDO i repozytoria) są składane w `public/index.php` i przekazywane kontrolerom przez fabrykę w routerze.

Dane korepetytorów, terminów, opinii, rezerwacji i kont pochodzą z PostgreSQL. Schemat, seed i migracja: `database/001_schema.sql`, `database/002_seed.sql` i `database/003_lab11_users_block.sql`; szczegóły: `docs/project/08-lab7-8-database.md`, `docs/project/10-lab9-auth.md` i `docs/project/12-lab11-fetch.md`.

## Konfiguracja

Wszystkie sekrety i parametry środowiska trzymamy w `.env` (ignorowanym przez Git). Wzór: `.env.example`.

| Zmienna | Opis |
|---|---|
| `APP_PORT` | port aplikacji (domyślnie 8080) |
| `POSTGRES_*` | dane bazy PostgreSQL (kontener `db`) |
| `DB_*` | wewnętrzne dane połączenia PHP → PostgreSQL; ustawiane w `docker-compose.yaml` |
| `PGADMIN_*` | dane logowania pgAdmin |
| `MAILPIT_PORT` | port panelu Mailpit |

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

## Panel administratora i API (Lab 11)

Panel `/admin/users` jest dostępny tylko dla administratora i pobiera dane asynchronicznie przez Fetch API. Endpointy zwracają wyłącznie JSON, nigdy `password_hash`:

| Metoda | Endpoint | Sukces | Zasady |
|---|---|---|---|
| GET | `/api/users` | 200 `{"data":[...]}` | tylko admin |
| PATCH | `/api/users/{id}/block` | 200 `{"data":{"id","isBlocked"}}` | admin + `X-CSRF-Token`; body `{"isBlocked": true\|false}` |
| DELETE | `/api/users/{id}` | 204 bez treści | admin + `X-CSRF-Token` |

Błędy: 400 zły JSON, 403 brak sesji/roli/CSRF, 404 brak konta, 422 niepoprawne `isBlocked` lub próba zablokowania/usunięcia własnego konta. Zablokowane konto nie może się zalogować („Konto jest zablokowane.”). Publiczna rejestracja ignoruje rolę spoza whitelisty `student`/`tutor` (np. `role=admin` tworzy konto ucznia).

Testy: 35/35 sprawdzeń HTTP API (uprawnienia, CSRF, blokowanie, odblokowanie, walidacja, usuwanie, 204/404/422) oraz test UI w Chromium (blokada/odblokowanie, błąd API, usuwanie z potwierdzeniem, 390 px bez poziomego scrolla). Szczegóły: `docs/project/12-lab11-fetch.md`; Lab 10: `docs/project/11-lab10-javascript.md`.

Widoki są renderowane serwerowo w PHP; stylowanie znajduje się w `public/css/tokens.css`, `public/css/style.css` i `public/css/users.css`, motyw obsługuje `public/js/themes.js`, menu `public/js/nav.js`, walidację `public/js/forms.js`, a panel admina `public/js/users.js`.

## Motyw light/dark

Domyślnie strona korzysta z ustawienia systemowego (`prefers-color-scheme`). Kliknięcie przycisku w nagłówku zapisuje wybór w `localStorage` pod kluczem `maturakorki-theme`; kolejne wejścia go respektują. Motyw jest ustawiany jeszcze w `<head>`, przed renderowaniem body, żeby uniknąć mignięcia jasnej strony.

## Autorzy

- Bartosz Zięba — [@BartoszZieba](https://github.com/BartoszZieba)
