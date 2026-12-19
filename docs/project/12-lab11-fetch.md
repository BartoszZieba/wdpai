# Lab 11 — Fetch API, JSON i panel administratora

## Status

Lab 11 jest zaimplementowany na branchu `feature/lab11-fetch` (na bazie Lab 10). Lab 12 na branchu `feature/lab12-security` zmienił m.in. status logowania zablokowanego konta z 422 na 403 i dodał rate limiting. Panel `/admin/users` pobiera dane asynchronicznie przez Fetch API, a operacje blokowania i usuwania kont wykonują żądania `PATCH` i `DELETE` do chronionego API JSON.

## Endpointy

| Metoda | Ścieżka | Sukces | Wymagania |
|---|---|---|---|
| GET | `/api/users` | 200 `{"data":[...]}` | zalogowany admin |
| PATCH | `/api/users/{id}/block` | 200 `{"data":{"id":7,"isBlocked":true}}` | admin + `X-CSRF-Token` + JSON `{"isBlocked": bool}` |
| DELETE | `/api/users/{id}` | 204 bez treści | admin + `X-CSRF-Token` |

Odpowiedź listy zawiera wyłącznie `id`, `name`, `email`, `role` i `isBlocked` (boolean). `password_hash` nigdy nie jest zwracany.

Kody błędów:

| Kod | Kiedy |
|---|---|
| 400 | brak treści lub niepoprawny JSON / JSON nie jest obiektem |
| 403 | brak sesji, rola inna niż `admin`, brak lub błędny token CSRF |
| 404 | konto o podanym ID nie istnieje (także ponowne `DELETE`) |
| 422 | `isBlocked` nie jest booleanem, próba blokady/usunięcia własnego konta |

## Baza i model

- `database/001_schema.sql` — kolumna `users.is_blocked BOOLEAN NOT NULL DEFAULT FALSE`.
- `database/003_lab11_users_block.sql` — `ALTER TABLE ... ADD COLUMN IF NOT EXISTS` dla istniejących baz; na świeżym wolumenie init wykonuje 001, 002 i 003.
- `src/Models/User.php` — `isBlocked` (domyślnie `false`) i `isAdmin()`.
- `src/Repository/UserRepository.php`:
  - `findByEmail()` i `find()` pobierają `is_blocked`,
  - `findAllForAdmin(): array` — bezpieczna lista dla panelu,
  - `setBlocked(int $id, bool $isBlocked): bool` — `UPDATE ... WHERE id`, `rowCount() === 1`,
  - `delete(int $id): bool` — `DELETE ... WHERE id`, `rowCount() === 1`.
- Wszystkie zapytania używają prepared statements, a `is_blocked` jest rzutowane na `bool`.

## Backend

- `src/Routing.php` — dodane `patch()` i `delete()`.
- `src/controllers/AppController.php` — `json(array $payload, int $status = 200): never` i `noContent(): never`.
- `src/controllers/UserApiController.php` — `index()`, `block(int $id)`, `delete(int $id)`; niezależnie sprawdza rolę admina i CSRF (`X-CSRF-Token`), blokuje operacje na własnym koncie, waliduje typ `isBlocked`.
- `src/controllers/AdminController.php` — `users()` renderuje panel tylko dla admina; gość lub inna rola dostaje 403 i widok `forbidden`.
- `src/Support/Auth.php` — `isAdmin()`.
- `src/controllers/SecurityController.php` — zablokowane konto nie może się zalogować („Konto jest zablokowane.”); admin po logowaniu trafia na `/admin/users`.
- `src/Validation/AuthValidator.php` — rola spoza `student`/`tutor` (np. `role=admin` z POST-a) jest ignorowana i zastępowana `student`; rejestracja nie pozwala podnieść uprawnień.
- `public/index.php` — fabryka DI dla `AdminController` i `UserApiController` oraz trasy `/admin/users` i `/api/users*`.

## Frontend

- `public/views/admin-users.html.php` — szkielet panelu z `data-users-panel`, `data-endpoint`, `data-csrf-token`, statusem i kontenerem listy.
- `public/views/forbidden.html.php` — widok 403.
- `public/views/layout.html.php` — opcjonalne `$stylesheets` i `$scripts` (ładowane z `defer`).
- `public/views/partials/header.html.php` i `nav.html.php` — link „Użytkownicy” i konto admina prowadzące do panelu; aktywna pozycja nawigacji.
- `public/js/users.js`:
  - `fetch` z obsługą `response.ok`, 204, JSON-em błędu i błędem sieci,
  - budowanie wierszy przez `document.createElement` i `textContent` (bez wstrzykiwania HTML z API),
  - statusy „Aktywne” / „Zablokowane”, ikony inline SVG,
  - blokowanie/odblokowanie `PATCH`, usuwanie `DELETE` z `X-CSRF-Token`,
  - potwierdzenie przed usunięciem, blokada przycisków w trakcie żądania, przywracanie fokusu,
  - odświeżanie listy i stany ładowania/błędu/pustej listy.
- `public/css/users.css` — layout panelu, karty kont, badge, akcje, RWD i druk.

## Testy

Środowisko: Docker (`http://localhost:8080`), Chromium (Playwright), baza po `down -v` i ponownym `up`.

### API — 35/35 sprawdzeń

- gość: `GET /api/users` → 403 JSON, `GET /admin/users` → 403 HTML,
- uczeń: panel i API → 403,
- admin: panel 200, lista 3 kont, brak `password*` w JSON, `isBlocked` jako boolean,
- brak CSRF przy `PATCH` i `DELETE` → 403, wiersz pozostaje,
- blokada konta → 200; lista pokazuje `isBlocked: true`; logowanie zablokowane → 403 z „Konto jest zablokowane.” (status poprawiony w Lab 12),
- odblokowanie → 200; logowanie ucznia działa,
- zły JSON → 400, `isBlocked: "true"` → 422, nieistniejące ID → 404,
- blokada/usunięcie własnego konta admina → 422,
- rejestracja z `role=admin` → konto `student`, potem `DELETE` → 204, ponowne `DELETE` → 404.

### UI — Chromium

- logowanie admina → `/admin/users`, lista 3 kont,
- blokada/odblokowanie Zosi: zmiana `data-blocked`, statusu, ikony i etykiety przycisku,
- symulowany błąd API 403: komunikat „Nieprawidłowy token CSRF.”, wiersz pozostaje,
- usuwanie konta testowego z potwierdzeniem: wiersz znika, status „Konto … zostało usunięte.”,
- 390 px: brak poziomego scrolla,
- konsola: brak błędów poza celowo symulowanym 403.

Zrzuty robocze poza repozytorium: `lab11-admin-1280.png`, `lab11-admin-390.png`.

## Odtworzenie bazy

Po zmianie schematu istniejący wolumen trzeba odtworzyć:

```bash
docker compose down -v
docker compose up -d --build
```

Konta demo bez zmian (hasło `MaturaKorki123!`): `student@maturakorki.pl`, `tutor@maturakorki.pl`, `admin@maturakorki.pl`.

## Ograniczenia

- Brak paginacji i wyszukiwania w panelu — lista kont jest niewielka.
- Brak paneli korepetytora; Lab 11 obejmuje panel admina i API użytkowników.
- Rejestracja nadal pozwala wybrać rolę `student` lub `tutor` (funkcja projektu); dowolna inna rola, w tym `admin`, jest ignorowana.
- Testy są skryptami manualnymi; automatyczny PHPUnit/Playwright jest planowany w Lab 14.
