# Lab 15 — finalne uzupełnienie (bez publicznego deploy)

Data: **2026-01-01** (lokalnie; środowisko Docker Compose)
Branch: `feature/lab15-final` (na bazie `main` po PR #21, `080a42e`)
Zakres: testy PHPUnit, CRON, upload avatara, zrzuty ekranu i dokumentacja. **Publiczny deploy świadomie pominięty** decyzją użytkownika.

## 1. Co zostało dodane

### Testy jednostkowe

- `phpunit.xml` + `tests/bootstrap.php`.
- `tests/Unit/BookingTest.php` — parsowanie terminu `dd.mm HH:MM`, przełom roku, terminy względne, brakujące dane, wypełnianie modelu.
- `tests/Unit/BookingValidatorTest.php` — normalizacja, przypadek poprawny, wszystkie błędy, granica 300 znaków.
- `tests/Unit/RoutingTest.php` — trasa statyczna, `{id}`, method mismatch, 404, walidacja parametru.
- `tests/Unit/TranslatorTest.php` — zgodność kluczy PL/EN, placeholdery, `plural()`, `data()`, `jsMessages()`.
- `tests/Unit/AvatarServiceTest.php` — zapis PNG, losowa nazwa, odrzucenie tekstu, za dużego i pustego pliku, bezpieczne usuwanie.
- `tests/Feature/BookingReminderRepositoryTest.php` — integracja z PostgreSQL: `dueForReminder()`, atomowy `claimReminder()`, `releaseReminder()`, status `cancelled`; test pomija się, gdy baza jest niedostępna.

Polecenie:

```bash
# jednorazowo po świeżym klonie (PHPUnit jest zależnością deweloperską)
docker compose exec -T php composer install --no-interaction --prefer-dist
docker compose exec -T php vendor/bin/phpunit
```

Wynik lokalny i na czystym klonie: **OK (27 tests, 73 assertions)**.

### CRON — przypomnienia o lekcjach

- Migracja `database/005_lab15_final.sql`: `bookings.scheduled_at`, `bookings.reminder_sent_at`, częściowy indeks `idx_bookings_reminder` (dla `reminder_sent_at IS NULL`).
- `Booking::scheduledAtFromSlot()` wylicza termin z etykiety slotu (np. `czw. 29.10 18:00` → `2026-10-29 18:00:00`); nowa rezerwacja zapisuje `scheduled_at`.
- `BookingRepository::dueForReminder()` wybiera `pending`/`accepted` z terminem w najbliższych 24 godzinach i bez wysłanego przypomnienia.
- `BookingRepository::claimReminder()` atomowo ustawia `reminder_sent_at` (warunek `IS NULL`), więc równoległe przebiegi nie wyślą duplikatu. `releaseReminder()` cofa claim po błędzie SMTP.
- `bin/send-reminders.php` wysyła przez `MailService` wiadomość `Przypomnienie: lekcja w MaturaKorki już wkrótce`, loguje wynik na stdout/stderr i zwraca kod 1 przy błędach.
- Usługa `cron` w `docker-compose.yaml` czeka na `vendor/autoload.php` wygenerowany przez usługę `php`, a potem uruchamia skrypt co 300 sekund (`while true; ... sleep 300`); ma te same zmienne DB/SMTP co `php` i zależy od zdrowej bazy oraz Mailpita.

Test ręczny:

```bash
docker compose exec -T php php bin/send-reminders.php
docker compose logs --tail=20 cron
```

Na danych demo (po ustawieniu `BK-DEMO-002` na `NOW() + 20 hours`): pierwszy przebieg wysłał 1 wiadomość do Mailpita, drugi wypisał `[reminders] Brak lekcji do przypomnienia.`, a `reminder_sent_at` został zapisany. Test integracyjny potwierdza claim/release i brak duplikatu.

### Upload avatara

- `src/services/AvatarService.php`: walidacja `$_FILES`, limitu 2 MB, rzeczywistego MIME przez `finfo`, typu obrazu i wymiarów przez `getimagesize` (max 4096×4096), whitelist JPEG/PNG/WebP, losowa nazwa `bin2hex(random_bytes(16))`, zapis do `public/uploads/avatars/`, usuwanie poprzedniego pliku tylko w obrębie katalogu uploadów.
- `src/controllers/ProfileController.php` + trasa `POST /profile/avatar`: wymaga logowania i CSRF, zapisuje ścieżkę w `users.avatar_path`, odświeża sesję (`Auth::refresh()`) i pokazuje komunikat na `/dashboard#avatar`.
- `public/views/dashboard.html.php`: karta „Twój avatar” z formularzem `multipart/form-data`; `header.html.php` pokazuje zdjęcie z `alt=""`, a bez avatara — inicjały.
- Katalog uploadów: `public/uploads/avatars/` (poza kodem aplikacji, w publicznym katalogu serwowanym przez nginx; pliki są ignorowane przez Git).
- Test HTTP: poprawny PNG → 303 → `/dashboard#avatar`, nagłówek pokazuje `/uploads/avatars/<random>.png`, plik odpowiada 200 z `image/png`; niepoprawny plik jest odrzucany przez walidator.

### Zrzuty ekranu i README

- 5 desktop (`1440×900`, full page) + 5 mobile (`390×844`, full page) w `docs/project/screenshots/`:
  `01-home`, `02-tutors`, `03-tutor-profile`, `04-booking`, `05-dashboard`.
- README zawiera sekcję zrzutów, polecenia testów, CRON i uploadu, zaktualizowany ERD i routing.

## 2. Security Bingo — bezpieczny upload

| Wymaganie | Dowód |
|---|---|
| Rozmiar | `AvatarService::MAX_BYTES = 2 * 1024 * 1024`; sprawdzane przed odczytem zawartości |
| Rzeczywisty typ MIME | `finfo_open(FILEINFO_MIME_TYPE)` + whitelist `image/jpeg`, `image/png`, `image/webp` |
| Rozszerzenie / typ obrazu | `getimagesize()` + `IMAGETYPE_*`; nazwa z losowego hexa, bez nazwy klienta |
| Bezpieczna nazwa i katalog | `random_bytes(16)` + zapis w dedykowanym `public/uploads/avatars/` |
| Baza bez zawartości pliku | `users.avatar_path` przechowuje wyłącznie względny URL |
| CSRF i autoryzacja | `POST /profile/avatar` wymaga sesji i tokenu CSRF |
| Stare pliki | usuwane tylko po sukcesie zapisu i tylko gdy ścieżka zaczyna się od `/uploads/avatars/` |

## 3. Punktacja po zmianach (bez publicznego deploy)

- PHPUnit: +1 pkt (kryterium 31)
- CRON: +1 pkt (kryterium 32)
- Upload avatara: +1 pkt (kryterium 34)
- Security Bingo — bezpieczny upload: +0,5 pkt (kryterium 27)
- README — zrzuty i testy: kryterium 1 nadal 0,5 pkt, bo brakuje publicznego linku do wdrożenia
- Deploy: kryterium 36 nadal 0,5 pkt (konfiguracja jest, ale brak publicznego URL)

**Wynik: 35,0 / 36 (97,2%, ocena 5,0)** — brakuje wyłącznie 1,0 pkt związanego z publicznym wdrożeniem. Publiczny deploy nie jest wykonywany zgodnie z ustaleniem.

## 4. Ograniczenia i uwagi

- Skrypt CRON pracuje w pętli co 300 s; w produkcji można go wywoływać z systemowego crona (polecenie jest idempotentne).
- Test `BookingReminderRepositoryTest` wymaga działającej bazy i danych demo; poza Dockerem jest pomijany, a nie błędny.
- Avatary zależą od trwałego wolumenu/katalogu uploadów na produkcji; lokalnie katalog jest w repozytorium roboczym i ignorowany przez Git.
- Publiczny deploy (VPS, DNS, HTTPS, link w README) pozostaje poza zakresem tego brancha.
