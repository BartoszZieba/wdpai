# Lab 15 — tłumaczenia PL/EN

Data: **2026-12-28**
Gałąź: `feature/lab15-translations` (Stacked na `main` po PR #20, `06cd88b`)
Kryterium Lab 15: **30 — tłumaczenia** (1 pkt)

## 1. Cel

Dodać pełne tłumaczenie interfejsu na język angielski i przełącznik PL/EN, obejmujący również:

- walidację po stronie serwera i komunikaty błędów formularzy,
- dynamiczną walidację JavaScript,
- komunikaty panelu administratora i odpowiedzi API,
- e-maile wysyłane przez `MailService`,
- dane słownikowe z bazy (poziomy, działy, bio, opinie, terminy).

Polski pozostał językiem domyślnym i fallbackiem.

## 2. Architektura

### PHP

- `src/Support/Translator.php` — statyczny translator:
  - `LOCALES = ['pl', 'en']`, domyślny `pl`,
  - `init(?string $locale = null)` — czyta locale z sesji,
  - `setLocale(string $locale)` — waliduje język i zapisuje do `$_SESSION['locale']`,
  - `t(string $key, array $params = [])` — płaskie klucze i interpolacja `{param}`,
  - `plural(string $key, int $count, array $params = [])` — polskie formy `one/few/many` i angielskie `one/many`,
  - `data(string $value)` — mapa `_data` dla wartości z bazy, bez zmiany wartości formularzy,
  - `jsMessages()` — zwraca `_js` i `_data` dla frontendu.
- `lang/pl.php` i `lang/en.php` — katalogi tekstów (widoki, walidatory, kontrolery, maile, JS, `_data`).
- `public/index.php` — `Translator::init()` przed routingiem.
- `src/controllers/LanguageController.php`:
  - `GET /language?lang=pl|en&redirect=...` — zmiana języka i bezpieczne przekierowanie,
  - `GET /i18n-config.js` — zewnętrzny config JS (`window.MaturaKorki = {...};`).
- `AppController` — `t()`, `d()`, `plural()`, `jsMessages()`.
- `BookingController`, `DashboardController`, `TutorController`, `AdminController`, `SecurityController`, `UserApiController`, `DefaultController` — korzystają z `Translator`; tytuły stron również.
- `AuthValidator`, `BookingValidator`, `User`, `Booking`, `Tutor`, `UserRepository`, `BookingRepository`, `TutorRepository` — komunikaty i wartości słownikowe przez translator.
- `MailService` — temat i treść e-maila powitalnego zależne od `Translator::locale()`.

### JavaScript

- `public/js/i18n.js` — tworzy `window.MK` z `locale`, `t(key, params)` i `data(value)`.
- `public/views/layout.html.php` ładuje `/i18n-config.js` przed `i18n.js` (oba `defer`).
- `forms.js`, `users.js`, `nav.js`, `themes.js` — korzystają z `MK.t()` / `MK.data()`.
- `public/views/partials/language-switch.html.php` — linki `PL / EN` w nagłówku, z `hreflang`, `lang`, `title` i `aria-current`.

### CSP

Początkowa wersja umieszczała `window.MaturaKorki = {...}` w skrypcie inline w `layout.html.php`. CSP `script-src 'self'` blokowało ten skrypt, więc w przeglądarce `window.MaturaKorki` był pusty, a JS pokazywał surowe klucze (`users.loaded.few`, `users.role.student`).

Rozwiązanie: config jest generowany przez trasę `/i18n-config.js` z nagłówkami:

- `Content-Type: application/javascript; charset=UTF-8`
- `Cache-Control: no-store, private`

CSP pozostało bez zmian (`script-src 'self'`).

## 3. Bezpieczeństwo

- `lang` jest walidowany do whitelisty `pl` / `en`.
- `redirect` w `/language` akceptuje wyłącznie lokalną ścieżkę: odrzuca `//evil.com`, `https://...`, backslash, znaki nowej linii i pętle `/language...`.
- JSON w `/i18n-config.js` jest kodowany z `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`; nie można zamknąć skryptu przez dane z tłumaczeń.
- Locale jest przechowywane w sesji; brak nowych ciasteczek i brak parametru `lang` w każdym URL.
- Tłumaczenia nie zmieniają nazw pól formularzy, ID ani wartości zapisywanych do bazy.

## 4. Testy

### PHP / HTTP

- `php -l` dla wszystkich zmienionych plików PHP w kontenerze `php` — brak błędów.
- `node --check` dla `forms.js`, `users.js`, `nav.js`, `themes.js`, `i18n.js` — OK.
- PL i EN: `/`, `/tutors`, `/tutors?level=Rozszerzenie`, `/tutors/1`, `/booking?tutor=1`, `/dashboard`, `/dashboard?tab=history`, `/dashboard?tab=reviews`, `/login`, `/register`, `/admin/users` — 200/303, poprawny `<html lang>`, przetłumaczone tytuły i treści.
- `/register` w EN z błędnymi danymi → 303 + komunikaty EN; błędne logowanie → 401 `Invalid email or password`; `POST /api/users` z błędnymi danymi → 422 z angielskimi `errors`.
- `/language` poprawnie przełącza język i odrzuca niebezpieczne przekierowania:
  - `//evil.com` → `/`,
  - `https://evil.com` → `/`,
  - `/\evil.com` → `/`,
  - `/language...` → `/`.
- Brak polskich literałów UI w `public/views` i `public/js` (poza komentarzami); klucze `t()` / `MK.t()` mają odpowiedniki w obu katalogach.
- `lang/pl.php` i `lang/en.php` mają te same klucze; `_data` w `lang/en.php` mapuje polskie wartości słownikowe z bazy (w `pl.php` wartości są zwracane bez zmian).

### Przeglądarka (Chromium / CDP)

- EN `/register`: puste wysłanie → „Check the form” + angielskie komunikaty pól; PL → „Sprawdź formularz”.
- EN walidacja hasła: `The password must be at least 8 characters.`; PL: odpowiednik z `lang/pl.php`.
- EN `/admin/users` po naprawie CSP: `Loaded 3 accounts.`, role `Student, Tutor, Administrator`; brak błędów JS w konsoli.
- Przełącznik języka działa w obu kierunkach; locale utrzymuje się po nawigacji w sesji.
- Responsywność po dodaniu przełącznika: 360/390/768/1280 px — `scrollWidth === innerWidth`; nagłówek ~113 px na mobile i ~72 px na desktopie; przełącznik ~54 px (mobile) / ~70 px (desktop).

## 5. Ograniczenia

- Locale jest zapamiętywane w sesji, nie w osobnym profilu użytkownika w bazie.
- Treści wpisane przez użytkowników (np. notatka do rezerwacji, własne opinie) nie są tłumaczone; tłumaczone są dane słownikowe i seedowane.
- Brak automatycznych testów PHPUnit dla tłumaczeń; testy wykonano skryptami HTTP i CDP.
- Tłumaczenia dodały 1 pkt do audytu Lab 15: **31,5 / 36 (87,5%, 4,5)** w momencie wdrożenia. Po finalnym branchu `feature/lab15-final` (testy, CRON, upload, screeny) wynik to **35,0 / 36 (97,2%, 5,0)** bez publicznego deploy — patrz `19-lab15-final.md`.

## 6. Pliki

```text
lang/pl.php
lang/en.php
src/Support/Translator.php
src/controllers/LanguageController.php
public/js/i18n.js
public/views/partials/language-switch.html.php
```

Zmodyfikowane: `public/index.php`, `public/views/layout.html.php`, wszystkie widoki w `public/views/`, `public/js/*.js`, `public/css/style.css`, kontrolery, walidatory, modele, repozytoria, `MailService`, dokumentacja.
