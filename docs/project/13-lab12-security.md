# Lab 12 — Bezpieczeństwo aplikacji (Security Bingo)

Status: zaimplementowany na branchu `feature/lab12-security` (na bazie Lab 11).
Źródło wymagań: `LABORATORIUM 12 | Bezpieczeństwo aplikacji: Security Bingo, CSRF, XSS, SQL Injection i bezpieczne sesje.` oraz PDF `Security bingo` (`https://adrianwii.pl/files/6ac78d302196a922936703.pdf`).

## Co zostało zrobione

| Obszar | Zmiana |
|---|---|
| Nagłówki HTTP | `Request::sendSecurityHeaders()`: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy`, HSTS na HTTPS |
| Sesja | `HttpOnly`, `SameSite` (domyślnie `Lax`, konfigurowalne), `Secure` na HTTPS / za zaufanym proxy, `session.use_strict_mode`, `use_only_cookies`, `use_trans_sid=0` |
| CSRF | Token w formularzach logowania/rejestracji/rezerwacji/wylogowania i w API (`X-CSRF-Token`), weryfikacja `hash_equals` |
| Rate limiting | `login_attempts`: maks. 3 nieudane próby w 15 minut dla e-maila lub IP → HTTP 429 i zablokowany formularz |
| Audyt | Nieudane i udane próby logowania trafiają do `login_attempts` i logów aplikacji; hasła nigdy nie są zapisywane w logach ani w tabeli prób |
| Walidacja | Format e-maila po stronie serwera, długości pól, hasło 8–72 bajty, wielka i mała litera, cyfra, znak specjalny |
| Rejestracja | Brak ujawniania istnienia konta: duplikat e-maila kończy się tym samym przekierowaniem `/login?registered=1&mail=sent` i komunikatem warunkowym |
| HTTPS | `APP_FORCE_HTTPS=1` wymusza 308 na HTTPS; `TRUST_PROXY=1` obsługuje `X-Forwarded-Proto`/`X-Forwarded-For` za reverse proxy |
| Produkcja | `docker/php/security.ini`: `display_errors=Off`, `display_startup_errors=Off`, `log_errors=On`, `expose_php=Off`, `zend.exception_ignore_args=On` |
| Baza | Tabela `login_attempts` w `database/001_schema.sql` i migracji `database/004_lab12_security.sql` |

Nowe pliki: `src/Support/Request.php`, `src/Repository/LoginAttemptRepository.php`, `database/004_lab12_security.sql`, `docker/php/security.ini`.

## Aktualizacja Lab 15 — bezpieczny upload avatara

Upload avatara zrealizowano w Lab 15 (`POST /profile/avatar`, `src/services/AvatarService.php`, `src/controllers/ProfileController.php`). Backend sprawdza rozmiar (max 2 MB), rzeczywisty MIME przez `finfo` (JPEG/PNG/WebP), typ i wymiary przez `getimagesize` (max 4096×4096), nadaje losową nazwę `bin2hex(random_bytes(16))` i zapisuje plik w `public/uploads/avatars/`; w bazie (kolumna `users.avatar_path`) jest wyłącznie względny URL. Formularz na `/dashboard` wymaga sesji i CSRF. Stary plik jest usuwany tylko po udanym zapisie i tylko w katalogu uploadów. Testy: `tests/Unit/AvatarServiceTest.php` oraz test HTTP opisany w `19-lab15-final.md`.

## Security Bingo 5×5

Legenda: ✅ = spełnione; ✅* = spełnione z uzasadnioną zmianą implementacji (opis pod tabelą).

| | A | B | C | D | E |
|---|---|---|---|---|---|
| **1** | ✅ A1. Prepared statements / brak konkatenacji SQL (`UserRepository.php:26`, `BookingRepository.php`, `TutorRepository.php`); test SQLi odrzucony | ✅ B1. Generyczny komunikat logowania „Nieprawidłowy e-mail lub hasło.”; rejestracja bez enumeracji | ✅ C1. `filter_var(..., FILTER_VALIDATE_EMAIL)` (`AuthValidator.php:34,86`) | ✅* D1. Jedna instancja `UserRepository` na request w `public/index.php` (DI zamiast globalnego singletonu) | ✅* E1. `Request::enforceHttps()` + HSTS + `Secure` cookie; produkcja ustawia `APP_FORCE_HTTPS=1` |
| **2** | ✅ A2. `GET` tylko renderuje, dane przyjmują wyłącznie `POST` (`public/index.php`) | ✅ B2. CSRF w formularzu logowania (`Session::csrfToken/verifyCsrf`) | ✅ C2. CSRF w formularzu rejestracji | ✅ D2. Limity długości: imię 3–80, e-mail 254, hasło 8–72 bajty, notatka 300 (`AuthValidator.php`) | ✅ E2. `password_hash()` / `password_verify()` (`SecurityController.php:192`) |
| **3** | ✅ A3. Hasła nie są logowane; log zawiera tylko e-mail i IP (`SecurityController.php:96-99`) | ✅ B3. `session_regenerate_id(true)` po logowaniu (`Auth.php:20-23`) | ✅ C3. `HttpOnly` (`Session.php:29,36`; `security.ini`) | ✅ D3. `Secure` na HTTPS lub za zaufanym proxy (`Session.php:25`) | ✅ E3. `SameSite=Lax` (lub `Strict`/`None`) z `SESSION_SAMESITE` (`Session.php:32-37`) |
| **4** | ✅ A4. Limit 3 nieudanych prób / 15 min na e-mail lub IP → 429; komunikat i zablokowany formularz (`LoginAttemptRepository.php`, `SecurityController.php:79-106`) | ✅ B4. Złożoność hasła: 8–72 bajty, wielka/mała litera, cyfra, znak specjalny (`AuthValidator.php:113`) | ✅ C4. Unikalny indeks `users_email_unique` + obsługa duplikatu bez ujawniania (`database/001_schema.sql:15`, `SecurityController.php:201`) | ✅ D4. Escaping `AppController::e()` w widokach + CSP; test rejestracji z nazwą `<script>alert(1)</script>` pokazał wyłącznie `&lt;script&gt;` | ✅ E4. `display_errors=Off`, wyjątki przechwytywane w `public/index.php`, użytkownik dostaje widok 500 bez stack trace |
| **5** | ✅ A5. Kody: 400/401/403/404/409/422/429/500 zależnie od przypadku; szczegóły poniżej | ✅ B5. Hasło nie jest przekazywane do widoków ani zapisywane w sesji (`Auth::login` zapisuje tylko id, imię, e-mail, rolę, inicjały) | ✅ C5. Zapytania wybierają jawne kolumny; `UserRepository::all()` nie zwraca `password_hash` | ✅ D5. `POST /logout` + CSRF; `Auth::logout()` czyści sesję, usuwa cookie i wywołuje `session_destroy()` | ✅ E5. Nieudane i udane próby w `login_attempts` + `error_log`; brak haseł; test pokazał 3 wiersze nieudanych prób |

### D1 — dlaczego DI zamiast singletonu

`UserRepository` nie jest globalnym singletonem, ponieważ w projekcie zależności są składane w jednym miejscu (`public/index.php`) i wstrzykiwane do kontrolerów. W obrębie jednego żądania istnieje dokładnie jedna instancja repozytorium, ale nie ma globalnego stanu i trudnych do testowania zależności statycznych. To świadomy odpowiednik wymogu „UserRepository zarządzany jako singleton” zgodny z dobrą praktyką DI.

### E1 — HTTPS lokalnie i produkcyjnie

Lokalny Docker działa na `http://localhost:8080`, więc domyślnie `APP_FORCE_HTTPS=0`. Na produkcji należy ustawić `APP_FORCE_HTTPS=1`; wtedy każde żądanie HTTP dostaje przekierowanie 308 na HTTPS, HSTS jest wysyłany, a cookie sesji ma flagę `Secure`. Za reverse proxy należy dodatkowo ustawić `TRUST_PROXY=1` i przekazywać `X-Forwarded-Proto: https`.

## Kody HTTP

| Sytuacja | Kod |
|---|---|
| Niepoprawne dane formularza (walidacja) | 422 |
| Błędne dane logowania (e-mail lub hasło) | 401 + komunikat generyczny |
| Zablokowane konto | 403 + „Konto jest zablokowane.” |
| Limit nieudanych logowań | 429 + „Zbyt wiele nieudanych prób logowania…” |
| Brak/zły CSRF, brak uprawnień, gość w panelu | 403 |
| Nieznany adres / zasób | 404 |
| Nieobsłużony wyjątek aplikacji | 500 + widok `server-error` |
| Sukces logowania/rejestracji/wylogowania/rezerwacji | 303 (PRG) |

## Rate limiting logowania

- Tabela `login_attempts` przechowuje: `email`, `ip_address`, `success`, `attempted_at`; nie ma kolumny na hasło.
- Po trzech nieudanych próbach w oknie 15 minut dla danego e-maila **lub** IP kolejne próby dostają 429.
- `GET /login` przy aktywnym limicie pokazuje komunikat i blokuje pola formularza (`data-locked="true"`, `disabled`).
- Po udanym logowaniu historia nieudanych prób **nie jest usuwana** — pozostaje w tabeli audytu. Limit liczy próby z ostatnich 15 minut.
- Reset ręczny: `DELETE FROM login_attempts;` (np. po testach).

## Testy wykonane

Środowisko: Docker Compose, PHP 8.3, PostgreSQL 16, przeglądarka Chromium (Playwright).

| Test | Wynik |
|---|---|
| `php -l` zmienionych plików PHP; `node --check public/js/forms.js` | OK |
| Nagłówki bezpieczeństwa na `/login` | `nosniff`, `DENY`, `Referrer-Policy`, `Permissions-Policy`, CSP obecne |
| Cookie sesji na lokalnym HTTP | `HttpOnly`, `SameSite=Lax`, bez `Secure` (oczekiwane dla HTTP) |
| `TRUST_PROXY=1 APP_FORCE_HTTPS=1` + `X-Forwarded-Proto: https`, `X-Forwarded-For: 203.0.113.7` | `Secure` cookie, `isSecure=true`, poprawny IP klienta |
| Logowanie bez CSRF | 403, „Sesja wygasła…” |
| Błędne hasło ×3 | 401, 401, 429; czwarta próba 429 |
| `GET /login` po limicie | komunikat o blokadzie, formularz `disabled` |
| Zablokowane konto (poprawne hasło) | 403, „Konto jest zablokowane.” |
| Poprawne logowanie | 303 → `/dashboard`; nowe ID sesji |
| Wylogowanie z CSRF | 303 → `/login?logged_out=1`; `/dashboard` ponownie 303 |
| Rejestracja słabego hasła `Abcdef12` | 303 → `/register` + błąd złożoności |
| Rejestracja poprawnego hasła | 303 → `/login?registered=1&mail=sent`; konto utworzone |
| Rejestracja duplikatu e-maila | 303 → `/login?registered=1&mail=sent`; brak drugiego konta; komunikat warunkowy |
| XSS w imieniu: `<script>alert(1)</script>` | w HTML wyłącznie `&lt;script&gt;`; brak surowego skryptu |
| SQLi w e-mailu: `student@maturakorki.pl' OR '1'='1` | 422 — odrzucone przez walidację formatu e-maila; brak zapytania SQL |
| Hasła w logach i `login_attempts` | 0 trafień; w logach tylko e-mail/IP |
| `display_errors` / `expose_php` | wyłączone (`security.ini`) |
| Playwright: walidacja hasła, motyw, konsola | brak błędów konsoli; komunikaty i przełącznik motywu działają |
| Upload avatara (Lab 15): poprawny PNG, CSRF, podgląd w nagłówku | 303 → `/dashboard#avatar`, plik `/uploads/avatars/<hash>.png` 200 `image/png`, komunikat sukcesu |
| Upload avatara: tekst zamiast obrazu, plik > 2 MB, pusty plik | odrzucone przez `AvatarService` (`AvatarUploadException`) |

Po testach baza jest czysta: 3 konta demo, 4 rezerwacje demo, `login_attempts` puste.

## Reset i dane demo

```bash
docker compose down -v
docker compose up -d --build
```

Konta demo (hasło `MaturaKorki123!`):

| Rola | E-mail |
|---|---|
| Uczeń | `student@maturakorki.pl` |
| Korepetytor | `tutor@maturakorki.pl` |
| Admin | `admin@maturakorki.pl` |

## Ograniczenia

- Brak weryfikacji e-mail, resetu hasła i CAPTCHA; rate limiting działa na e-mail/IP i nie zastępuje WAF.
- Brak HTTPS w lokalnym Dockerze — produkcja wymaga certyfikatu i `APP_FORCE_HTTPS=1`.
- Testy są ręczne (curl/Playwright); automatyczne testy PHPUnit są planowane w Lab 14.
- Upload avatara zaimplementowano w Lab 15 (`19-lab15-final.md`); nadal brak uploadu innych typów plików.
