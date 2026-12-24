# Lab 9 — uwierzytelnianie, sesja i wylogowanie

## Status

Lab 9 jest zaimplementowany na branchu `feature/lab9-auth` (na bazie Lab 7/8). Konta są zapisywane w PostgreSQL, hasła są hashowane, a strony wymagające zalogowania są chronione po stronie serwera. Role są zapisywane w bazie i pokazywane w interfejsie, ale pełna autoryzacja rolami (panel korepetytora/admina) należy do kolejnego etapu.

## Zakres

- rejestracja ucznia lub korepetytora,
- logowanie e-mailem i hasłem,
- sesja zalogowanego użytkownika,
- ochrona `/dashboard`, `/booking` i `/booking/success`,
- powrót do zapamiętanego adresu po logowaniu,
- wylogowanie przez `POST /logout`,
- CSRF na wszystkich formularzach zmieniających stan,
- rezerwacje przypisane do konta (`bookings.user_id`).

## Schemat bazy

Tabela `users`:

```sql
CREATE TABLE users (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'student'
        CHECK (role IN ('student', 'tutor', 'admin')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX users_email_unique ON users (LOWER(email));
```

Tabela `bookings` ma dodane:

```sql
user_id BIGINT REFERENCES users(id) ON DELETE SET NULL
```

oraz indeks `idx_bookings_user`. Stare rezerwacje demo mają `user_id = 1` (Zosia). Dzięki `ON DELETE SET NULL` usunięcie konta nie usuwa historii rezerwacji.

## Konta demo

Hasło dla wszystkich: `MaturaKorki123!`

| Rola | E-mail |
|---|---|
| Uczeń | `student@maturakorki.pl` |
| Korepetytor | `tutor@maturakorki.pl` |
| Admin | `admin@maturakorki.pl` |

Hash w `database/002_seed.sql` został wygenerowany przez `password_hash(..., PASSWORD_DEFAULT)` i sprawdzony przez `password_verify()`.

## Przepływ

### Rejestracja

`GET /register` → formularz → `POST /register`:

1. CSRF (`Session::verifyCsrf`),
2. normalizacja i walidacja (`AuthValidator`),
3. sprawdzenie duplikatu e-maila (`UserRepository::emailExists`),
4. `password_hash($password, PASSWORD_DEFAULT)`,
5. `UserRepository::create()` (unikalny indeks jest ostatnią linią obrony),
6. PRG → `/login?registered=1&mail=sent` (Lab 13 dodaje wynik wysyłki e-maila).

Po sukcesie użytkownik nie jest automatycznie logowany; loguje się swoim hasłem. Duplikat e-maila wraca na `/register` z komunikatem przy polu.

### Logowanie

`GET /login` → formularz → `POST /login`:

1. CSRF,
2. walidacja pól,
3. `findByEmail()` + `password_verify()`,
4. przy błędzie zawsze ten sam komunikat: „Nieprawidłowy e-mail lub hasło.”,
5. `Auth::login()` — `session_regenerate_id(true)` i zapis podstawowych danych,
6. przekierowanie na zapamiętany URL albo `/dashboard`.

Dla nieistniejącego konta używany jest dummy hash, żeby czas odpowiedzi nie ujawniał istnienia adresu.

### Ochrona stron

`AppController::requireLogin()` sprawdza sesję i zapisuje bieżący URL w `intended_url`. Gość jest przekierowywany na `/login`; po poprawnym logowaniu wraca do zapamiętanego adresu (tylko ścieżki lokalne zaczynające się od `/`, bez `//`).

Chronione są:

- `GET /dashboard`,
- `GET /booking`,
- `POST /booking`,
- `GET /booking/success`.

Panel ucznia używa `BookingRepository::findByUser()`, więc nie pokazuje rezerwacji innych osób. `success()` dodatkowo sprawdza, że rezerwacja należy do zalogowanego użytkownika.

### Wylogowanie

`POST /logout` z tokenem CSRF:

1. weryfikacja CSRF,
2. `$_SESSION = []`,
3. usunięcie cookie sesji,
4. `session_destroy()`,
5. przekierowanie na `/login?logged_out=1`.

Brak `GET /logout` — wylogowanie zmienia stan, więc nie powinno być linkiem możliwym do wywołania przypadkowym żądaniem.

## Pliki

- `src/Models/User.php` — readonly encja użytkownika,
- `src/Repository/UserRepository.php` — `findByEmail`, `find`, `emailExists`, `create`,
- `src/Exceptions/EmailAlreadyExistsException.php`,
- `src/Support/Auth.php` — sesja, `login`, `user`, `check`, `id`, `rememberIntended`, `pullIntended`, `logout`,
- `src/controllers/SecurityController.php` — logowanie, rejestracja, wylogowanie,
- `src/controllers/AppController.php` — automatyczny `currentUser`/`csrfToken` i `requireLogin`,
- `src/controllers/BookingController.php` — dane właściciela z sesji i weryfikacja własności,
- `src/controllers/DashboardController.php` — rezerwacje tylko zalogowanego użytkownika,
- `src/Models/Booking.php`, `src/Repository/BookingRepository.php` — `user_id`,
- `public/index.php` — `UserRepository`, trasa `POST /logout`,
- `public/views/partials/header.html.php` — avatar, imię, formularz wylogowania,
- `public/views/partials/nav.html.php` — „Moje lekcje” tylko po zalogowaniu,
- `public/views/booking.html.php` — dane konta zamiast edytowalnych pól,
- `database/001_schema.sql`, `database/002_seed.sql`.

## Bezpieczeństwo

- `password_hash()` / `password_verify()`, nigdy plaintext,
- przygotowane zapytania PDO,
- `LOWER(email)` + unikalny indeks,
- `session_regenerate_id(true)` po logowaniu,
- cookie sesji: `HttpOnly`, `SameSite=Lax`; `Secure` jest ustawiane automatycznie na HTTPS (Lab 12),
- CSRF z `hash_equals` na POST,
- escaping przez `AppController::e()` w widokach,
- generyczny błąd logowania,
- brak danych właściciela rezerwacji w polach formularza — są brane z sesji,
- `intended_url` ograniczony do lokalnych ścieżek.

## Testy wykonane

Na czystej bazie (`docker compose down -v && docker compose up -d --build`):

| Test | Wynik |
|---|---|
| `users` istnieje, 3 konta demo | OK |
| `bookings.user_id` wypełnione dla 4 rekordów demo | OK |
| rejestracja nowego konta | `303 /login?registered=1&mail=sent` |
| logowanie poprawnych danych | `303 /dashboard` |
| logowanie złego hasła | `401`, komunikat generyczny (Lab 12) |
| CSRF zły token | `403` |
| `GET /dashboard` jako gość | `303 /login` |
| `GET /booking` jako gość | `303 /login`, po logowaniu powrót do `/booking?tutor=2` |
| rezerwacja jako zalogowany uczeń | zapis `user_id`, `303 /booking/success` |
| panel ucznia | tylko rezerwacje właściciela |
| `POST /logout` bez CSRF | `403` |
| `POST /logout` z CSRF | `303 /login?logged_out=1`, sesja wyczyszczona |
| zmiana ID sesji po logowaniu | potwierdzona (`Set-Cookie` z nowym ID) |

`php -l` przeszedł dla wszystkich plików PHP.

## Ograniczenia / następne kroki

- Role `student/tutor/admin` są zapisane, ale nie ma jeszcze paneli ani reguł typu „tylko admin może…”; to Lab 10+.
- Brak resetu hasła i weryfikacji e-mail.
- Rate limiting logowania (3 próby / 15 min) dodano w Lab 12.
- `Secure` cookie jest ustawiane automatycznie na HTTPS; lokalnie jest HTTP (Lab 12).
- Testy są ręczne (curl/HTTP); automatyczne testy dopiero w Lab 14.
