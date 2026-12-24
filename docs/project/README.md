# Projekt — dokumentacja

| Plik | Zawartość |
|---|---|
| `00-plan.md` | plan całego projektu, mapowanie 36 kryteriów Lab 15, fazy, routing, DB |
| `01-design-audit.md` | audyt finalnego eksportu Figma: wymiary, PDF, fonty, błędy P0/P1 |
| `02-panele-s6-s7.md` | różnice i zakres panelu korepetytora (S6) i admina (S7) |
| `03-lab3-css.md` | Lab 3: tokeny, layout, RWD, hover/focus, testy |
| `04-theme-toggle.md` | Lab 5: light/dark, `localStorage`, system preference |
| `05-lecture-css.md` | zmiany z wykładów CSS: layout, nawigacja, pozycjonowanie, druk |
| `06-lab6-php-forms.md` | Lab 6: POST, walidacja, CSRF, PRG, błędy, potwierdzenie |
| `07-auth-ui.md` | formularze logowania/rejestracji przed bazą; routing, walidacja, CSRF |
| `08-lab7-8-database.md` | Lab 7/8: PostgreSQL, PDO, encje, repozytoria, CRUD, transakcja, testy |
| `09-porownanie-z-projektem-prowadzacego.md` | porównanie z projektem prowadzącego: różnice, plusy/minusy, uzasadnienia decyzji |
| `10-lab9-auth.md` | Lab 9: rejestracja, logowanie, sesja, CSRF, ochrona stron, wylogowanie |
| `11-lab10-javascript.md` | Lab 10: DOM, zdarzenia, walidacja formularzy, licznik, podgląd terminu |
| `12-lab11-fetch.md` | Lab 11: Fetch API, endpointy JSON, panel administratora, blokowanie/usuwanie kont, CSRF |
| `13-lab12-security.md` | Lab 12: Security Bingo, rate limiting, CSP, bezpieczne sesje, HTTPS, testy bezpieczeństwa |
| `14-lab13-mail.md` | Lab 13: Mailpit, MailService, e-mail powitalny, obsługa awarii SMTP |
| `requirements-lab15.txt` | kopia treści Lab 15 — 36 kryteriów oceny |

## Kolejność czytania

1. `00-plan.md` — co i dlaczego robimy.
2. `01-design-audit.md` — co poprawić w Figmie przed kodowaniem.
3. `02-panele-s6-s7.md` — zakres paneli poza 10 frame’ami.

## Status

- plan: gotowy,
- audyt designu: gotowy,
- decyzje: Source Serif 4 + Inter, 1280/390, Azure, testy po stabilizacji,
- Lab 1–6, motyw i wykłady CSS: w `main`,
- Lab 7/8 (PostgreSQL, PDO, encje, repozytoria, CRUD): gotowe na branchu `feature/lab7-8-database`,
- Lab 9 (konta, sesja, CSRF, ochrona stron, wylogowanie): gotowe na branchu `feature/lab9-auth`,
- Lab 10 (walidacja JS, DOM, zdarzenia): gotowe na branchu `feature/lab10-javascript`,
- Lab 11 (Fetch API, panel administratora, API użytkowników): gotowe na branchu `feature/lab11-fetch`,
- Lab 12 (Security Bingo, CSRF, XSS, SQLi, rate limiting, bezpieczne sesje, HTTPS): gotowe i zmergowane,
- Lab 13 (Mailpit, e-mail powitalny, obsługa awarii SMTP): gotowe na branchu `feature/lab13-mail`,
- następny krok: upload, CRON, tłumaczenia, testy, WCAG, deploy (Lab 14 + plan P6).
