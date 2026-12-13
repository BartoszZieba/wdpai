# Lab 10 — JavaScript: DOM, zdarzenia i walidacja formularzy

## Status

Lab 10 jest zaimplementowany na branchu `feature/lab10-javascript` (na bazie Lab 9). Walidacja po stronie klienta jest **progresywnym ulepszeniem**: formularze nadal działają bez JavaScriptu, a serwer pozostaje źródłem prawdy. Nie ma tu jeszcze Fetch API — to zakres Lab 11.

## Zakres

- walidacja logowania, rejestracji i rezerwacji w przeglądarce,
- komunikaty przy polach + podsumowanie błędów formularza,
- obsługa `aria-invalid`, `aria-describedby` i przenoszenia fokusu,
- dynamiczny licznik znaków notatki,
- podgląd wybranego terminu i wiersz terminu w podsumowaniu rezerwacji,
- brak zależności zewnętrznych — czysty JavaScript.

## Pliki

| Plik | Rola |
|---|---|
| `public/js/forms.js` | walidacja formularzy, podsumowanie błędów, licznik, wybrany termin |
| `public/views/layout.html.php` | ładowanie `forms.js` z `defer` |
| `public/views/auth/login.html.php` | `data-validate="login"` |
| `public/views/auth/register.html.php` | `data-validate="register"` |
| `public/views/booking.html.php` | `data-validate="booking"`, status terminu, licznik, podsumowanie |
| `public/css/style.css` | `[hidden]`, licznik, stany błędów i fokusu |

## Formularze i reguły

### Logowanie

- e-mail: wymagany, poprawny format,
- hasło: wymagane.

### Rejestracja

- imię i nazwisko: 3–80 znaków,
- e-mail: wymagany, poprawny format,
- hasło: minimum 8 znaków,
- powtórzenie hasła: musi być identyczne,
- rola: wymagany wybór (`student` / `tutor`),
- zgoda na regulamin: wymagana.

### Rezerwacja

- termin: wymagany,
- notatka: maksymalnie 300 znaków (licznik `0/300`),
- zgoda: wymagana.

## Zachowanie

1. Pole jest walidowane po opuszczeniu (`blur`) i podczas poprawiania (`input`/`change`).
2. Przy wysłaniu formularz sprawdza wszystkie pola; jeśli są błędy, `preventDefault()` zatrzymuje request.
3. Błędy trafiają do pól oraz do podsumowania `.form-alert` z `role="alert"`.
4. Fokus przechodzi na podsumowanie, żeby czytnik ekranu od razu odczytał problem.
5. Po poprawieniu pola jego błąd znika; stare błędy serwerowe są ukrywane.
6. Wybrany slot aktualizuje status `role="status"` i wiersz „Termin” w podsumowaniu.
7. Licznik notatki pokazuje pozostały limit i jest powiązany z polem przez `aria-describedby`.

## Testy manualne

Środowisko: Chromium (Playwright), viewport 390×844, `http://localhost:8080`.

| Scenariusz | Wynik |
|---|---|
| Puste logowanie | podsumowanie „Sprawdź formularz”, błędy e-mail/hasło, fokus na podsumowaniu |
| Błędny e-mail | komunikat przy polu, brak requestu |
| Poprawne logowanie demo | przekierowanie na `/dashboard` |
| Rejestracja: krótkie imię, różne hasła, brak zgody | trzy błędy w podsumowaniu i przy polach |
| Rezerwacja bez terminu/zgody | błędy, brak requestu |
| Wybór terminu | status „Wybrany termin: …” i wiersz w podsumowaniu |
| Notatka 24 znaki | licznik `24/300` |
| Szerokość 390 px | brak poziomego przewijania |
| Konsola przeglądarki | brak błędów JavaScript |

Zrzuty: `lab10-login-390.png`, `lab10-register-390.png`, `lab10-booking-390.png` (poza repozytorium, materiał roboczy).

## Ograniczenia

- Walidacja klienta nie zastępuje walidacji serwera — można ją ominąć.
- Brak Fetch/AJAX; formularze nadal wykonują klasyczny POST i PRG.
- Testy są manualne; automatyzacja PHPUnit/playwright jest w późniejszym etapie.
