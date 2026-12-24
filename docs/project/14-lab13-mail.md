# Lab 13 — Mailpit i e-mail powitalny

## Cel

Po poprawnym utworzeniu konta aplikacja wysyła spersonalizowaną wiadomość powitalną przez lokalny serwer SMTP Mailpit. Wiadomość nie opuszcza środowiska Docker i jest widoczna w panelu `http://localhost:8025`.

**Zakres materiałów Lab 13:** strona przedmiotu zawiera wyłącznie tutorial „Mailpit: e-mail powitalny po rejestracji”. Pozostałe tematy z opisu laboratorium (upload plików, CRON, streaming wideo, mapy) nie mają materiałów ani zadań — zostają w planie rozwoju (Lab 14 / P6). Konfiguracja `.env` była już gotowa z wcześniejszych laboratoriów.

## Przepływ

```text
POST /register
  → SecurityController::registerSubmit()
  → walidacja + CSRF + password_hash()
  → UserRepository::create()            # konto zapisane w PostgreSQL
  → MailService::sendWelcomeEmail()     # SMTP mailpit:1025
  → Mailpit → http://localhost:8025
  → 303 /login?registered=1&mail=sent|failed
```

Konto jest zapisywane **przed** próbą wysłania poczty. Awaria SMTP nie cofa rejestracji i nie zwraca użytkownikowi szczegółów technicznych.

## Pliki

| Plik | Rola |
|---|---|
| `src/services/MailService.php` | Klient SMTP (`fsockopen`), budowa wiadomości, kodowanie nagłówków, dot-stuffing, obsługa kodów SMTP |
| `src/controllers/SecurityController.php` | Wywołanie `sendWelcomeEmail()` po utworzeniu konta i bezpieczny komunikat na stronie logowania |
| `public/index.php` | Utworzenie `MailService` w punkcie składania zależności i wstrzyknięcie do `SecurityController` |
| `docker-compose.yaml` | Zmienne `MAIL_*` w kontenerze `php`; Mailpit w sieci `pg-network` |
| `.env.example` | Domyślne parametry poczty |
| `composer.json` | Mapowanie PSR-4 `App\Service\` → `src/services/` |

## Konfiguracja

```dotenv
MAILPIT_PORT=8025
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_FROM=noreply@maturakorki.local
MAIL_FROM_NAME=MaturaKorki
MAIL_TIMEOUT=10
```

- Wewnątrz Dockera PHP łączy się z `mailpit:1025`; `localhost:8025` to panel WWW dostępny z przeglądarki na hoście.
- `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM`, `MAIL_FROM_NAME` i `MAIL_TIMEOUT` można nadpisać w `.env`.
- Mailpit jest narzędziem deweloperskim. W produkcji należy użyć prawdziwego serwera SMTP i kolejki zadań.

## MailService

- Nie używamy zewnętrznej biblioteki — zgodnie z materiałem labu cała rozmowa SMTP jest jawna: `EHLO`, `MAIL FROM`, `RCPT TO`, `DATA`, `QUIT`.
- Każda odpowiedź serwera jest sprawdzana (`220`, `250`, `251`, `354`, `221`). Odpowiedź wieloliniowa jest czytana do końca.
- Nagłówki `From` i `Subject` są kodowane UTF-8 (base64), dzięki czemu polskie znaki są poprawne.
- Treść ma `Content-Type: text/plain; charset=UTF-8` i jest personalizowana imieniem użytkownika.
- Kropki na początku linii są poprzedzane dodatkową kropką (dot-stuffing), żeby nie zakończyć danych przedwcześnie.
- Połączenie i odczyt mają limit czasu; błąd połączenia rzuca `RuntimeException`, który kontroler loguje przez `error_log()`.

## Rejestracja i komunikaty

- Po utworzeniu konta: `303 /login?registered=1&mail=sent`.
- Gdy wysyłka się nie powiedzie: `303 /login?registered=1&mail=failed`; konto nadal istnieje.
- Strona logowania pokazuje tylko zamknięty komunikat na podstawie parametru `mail=sent|failed`. Nie wyświetla odpowiedzi SMTP ani nazwy hosta.
- Duplikat e-maila nie wysyła kolejnej wiadomości, ale dostaje to samo przekierowanie `mail=sent`, żeby rejestracja nadal nie ujawniała istnienia konta.

## Testy

Przeprowadzone w Dockerze na bazie demo (potem usunięto konta testowe i wiadomości z Mailpita):

| Scenariusz | Wynik |
|---|---|
| Rejestracja nowego konta `lab13.test@example.test` | `303 Location: /login?registered=1&mail=sent`; 1 wiadomość w Mailpicie |
| Nagłówki i treść | `From: MaturaKorki <noreply@maturakorki.local>`, temat `Witaj w MaturaKorki, Lab Test!`, polskie znaki w temacie i treści, `Content-Type: text/plain; charset=UTF-8` |
| Rejestracja duplikatu | `303 /login?registered=1&mail=sent`, liczba wiadomości nadal 1 |
| Mailpit zatrzymany (`docker compose stop mailpit`) | `303 /login?registered=1&mail=failed`; konto istnieje w bazie; log PHP zawiera `MaturaKorki welcome mail failed ... Połączenie SMTP nie powiodło się`; strona logowania nie ujawnia szczegółów SMTP |
| Restart Mailpita | `docker compose start mailpit`, panel `http://localhost:8025` zwraca 200 |
| Składnia PHP | `php -l` dla `MailService.php`, `SecurityController.php`, `public/index.php` — bez błędów |
| Autoloader | `composer dump-autoload` generuje mapowanie `App\Service\` |

## Jak pokazać prowadzącemu

1. `docker compose up -d --build`.
2. Otwórz `http://localhost:8025` — pusta skrzynka.
3. Zarejestruj nowe konto przez `http://localhost:8080/register`.
4. Otwórz Mailpit — sprawdź odbiorcę, nadawcę, temat, polskie znaki i źródło wiadomości (`From`, `To`, `Subject`, `Content-Type`).
5. Zatrzymaj Mailpit: `docker compose stop mailpit`.
6. Zarejestruj kolejne konto — sprawdź komunikat o koncie utworzonym bez wysłanej wiadomości oraz log: `docker compose logs php`.
7. Uruchom Mailpit z powrotem: `docker compose start mailpit`.

Kod serwisu jest oddzielony od kontrolera, a konfiguracja obiektów odbywa się w `public/index.php`.
