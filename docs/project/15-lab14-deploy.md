# Lab 14 — Deploy produkcyjny (Caddy + nginx + PHP-FPM + PostgreSQL)

## Cel

Przygotowanie i sprawdzenie środowiska produkcyjnego, w którym ta sama aplikacja działa za reverse proxy Caddy z automatycznym HTTPS. Zgodnie z materiałem Lab 14 zakup VPS nie jest obowiązkowy: konfigurację produkcyjną można uruchomić lokalnie i opisać kroki wdrożenia bez ponoszenia kosztów.

**Stan:** konfiguracja produkcyjna jest gotowa i przetestowana lokalnie na `https://localhost` (Caddy użył lokalnego CA). Nie mamy jeszcze publicznego VPS ani domeny, więc w README nie ma publicznego URL-a. Materiał Lab 14 obejmuje wyłącznie wdrożenie; testy jednostkowe, końcowy audyt WCAG, tłumaczenia i eksport bazy są osobnymi punktami planu P6.

## Architektura

```text
Internet → Caddy :443 (HTTPS, automatyczny certyfikat)
              → nginx :80 (tylko wewnątrz sieci Dockera)
              → PHP-FPM :9000
              → PostgreSQL :5432 (tylko wewnątrz sieci, bez publikacji portu)
```

| Warstwa | Kontener | Port na hoście | Rola |
|---|---|---|---|
| proxy | `caddy:2-alpine` | 80, 443 (+ UDP 443 dla HTTP/3) | TLS, przekierowanie HTTP→HTTPS, reverse proxy |
| server | `nginx:stable-alpine` | brak (wewnętrzny 80) | Statyka, `try_files`, FastCGI do `php:9000` |
| php | `php:8.3-fpm-alpine` | brak | Aplikacja MVC, Composer autoload |
| db | `postgres:16-alpine` | brak | Dane aplikacji, wolumen `pg-data` |

## Pliki

| Plik | Rola |
|---|---|
| `compose.production.yaml` | Osobna konfiguracja produkcyjna; nie zmienia `docker-compose.yaml` |
| `Caddyfile` | `{$DOMAIN}` → `reverse_proxy server:80`, kompresja zstd/gzip |
| `.env.production.example` | Bezpieczny szablon konfiguracji produkcji |
| `.gitignore` | `.env`, `.env.production` i `*.log` poza repozytorium |
| `docker/nginx/nginx.conf` | Bez zmian — działa za Caddy |
| `docker/php/Dockerfile` | Bez zmian — zawiera `pdo_pgsql`, `security.ini` i opcache |

### Różnice względem instrukcji

- Dodano usługę `db` (PostgreSQL) zamiast pomijania bazy: nasza aplikacja wymaga bazy od Lab 7/8. Port bazy **nie jest publikowany**; dane są w wolumenie `pg-data`, a schemat i seed inicjalizują się z `./database`.
- Kod w `server` i `php` jest montowany tylko do odczytu (`.:/app:ro`).
- `vendor/` jest w osobnym nazwanym wolumenie `vendor-data`; kontener `php` uruchamia `composer dump-autoload`, więc świeży klon działa bez commitowania `vendor/`.
- `APP_FORCE_HTTPS=1` i `TRUST_PROXY=1` są domyślne w produkcji; aplikacja ufa `X-Forwarded-*` tylko za Caddy.
- W produkcji nie uruchamiamy pgAdmina, Ollamy ani Mailpita. `MailService` obsługuje tylko lokalny SMTP bez AUTH/TLS; przy braku SMTP rejestracja nadal działa i zwraca `mail=failed`.

## Konfiguracja

Skopiuj szablon i uzupełnij wartości:

```bash
cp .env.production.example .env
```

Najważniejsze zmienne:

| Zmienna | Produkcja | Uwagi |
|---|---|---|
| `DOMAIN` | `app.twoja-domena.pl` | Dla testu lokalnego ustaw `localhost` |
| `POSTGRES_PASSWORD` | długie, losowe hasło | Wymagane przez compose (`:?`) |
| `POSTGRES_DB` / `POSTGRES_USER` | `wdpai` / `wdpai_user` | Mogą zostać domyślne |
| `PROXY_HTTP_PORT` / `PROXY_HTTPS_PORT` | `80` / `443` | Opcjonalne; do testu lokalnego można nadpisać |
| `APP_FORCE_HTTPS` | `1` | Wymusza HTTPS i HSTS |
| `TRUST_PROXY` | `1` | Tylko za Caddy/innym zaufanym proxy |
| `MAIL_*` | prawdziwy SMTP lub puste | Bez SMTP e-mail powitalny kończy się bezpiecznym `mail=failed` |

Plik `.env` jest ignorowany. Nigdy nie commitujemy sekretów ani nie publikujemy portu PostgreSQL.

## Wdrożenie na VPS (skrót materiału)

1. **Serwer:** minimum 2 GB RAM, Ubuntu 24.04 LTS, publiczny IPv4; w firewallu dostawcy otwórz TCP 22, 80, 443.
2. **SSH:** dodaj klucz publiczny, zaloguj się jako `root`, utwórz użytkownika `deploy` i sprawdź logowanie w drugim terminalu:

   ```bash
   adduser deploy
   usermod -aG sudo deploy
   mkdir -p /home/deploy/.ssh
   cp ~/.ssh/authorized_keys /home/deploy/.ssh/authorized_keys
   chown -R deploy:deploy /home/deploy/.ssh
   chmod 700 /home/deploy/.ssh
   chmod 600 /home/deploy/.ssh/authorized_keys
   ```

3. **UFW:** najpierw zezwól na SSH, potem 80/443:

   ```bash
   sudo apt update
   sudo apt install -y ufw
   sudo ufw allow OpenSSH
   sudo ufw allow 80/tcp
   sudo ufw allow 443/tcp
   sudo ufw enable
   sudo ufw status verbose
   ```

4. **Docker Engine + Compose** z oficjalnego repozytorium Ubuntu:

   ```bash
   sudo apt update
   sudo apt install -y ca-certificates curl git
   sudo install -m 0755 -d /etc/apt/keyrings
   sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
   sudo chmod a+r /etc/apt/keyrings/docker.asc
   . /etc/os-release
   echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $VERSION_CODENAME stable" | sudo tee /etc/apt/sources.list.d/docker.list > /dev/null
   sudo apt update
   sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
   sudo systemctl enable --now docker
   sudo docker run --rm hello-world
   ```

   Opcjonalnie `sudo usermod -aG docker deploy`, wylogowanie i ponowne logowanie. Członek grupy `docker` ma uprawnienia zbliżone do roota.

5. **DNS:** rekord `A` domeny/subdomeny na publiczny IPv4 VPS-a (oraz `AAAA`, jeśli jest IPv6). Sprawdź `dig +short app.twoja-domena.pl`.
6. **Kod:** sklonuj repozytorium do `/srv/apps/app`, skopiuj `.env.production.example` do `.env`, ustaw `DOMAIN` i hasło bazy. Sprawdź `git status --short` oraz `git check-ignore .env`.
7. **Uruchomienie:**

   ```bash
   docker compose -f compose.production.yaml config
   docker compose -f compose.production.yaml build
   docker compose -f compose.production.yaml up -d
   docker compose -f compose.production.yaml ps
   docker compose -f compose.production.yaml logs -f --tail=100
   ```

8. **Weryfikacja:** `curl -I https://app.twoja-domena.pl` z komputera; na VPS `docker compose -f compose.production.yaml ps`, logi `proxy`, `server`, `php` oraz `docker compose -f compose.production.yaml exec php php -m`.

Caddy sam pobierze i odnowi certyfikat Let's Encrypt, gdy domena wskazuje na VPS i porty 80/443 są dostępne. Dla `localhost` Caddy używa lokalnego CA — wtedy testujemy z `curl -k`.

## Test lokalny (wykonany)

Zamiast VPS-a uruchomiliśmy produkcyjny compose lokalnie w osobnym projekcie `wdpai-prod`, na porcie 80/443, z `DOMAIN=localhost`. Testowy plik `.env.production` pozostał poza Gitem i został usunięty razem z wolumenami po testach.

```bash
# lokalny plik .env.production (ignorowany):
DOMAIN=localhost
POSTGRES_DB=wdpai_prod
POSTGRES_USER=wdpai_user
POSTGRES_PASSWORD=prod_test_password
docker compose -f compose.production.yaml --env-file .env.production -p wdpai-prod up -d --build
```

| Test | Wynik |
|---|---|
| `docker compose -f compose.production.yaml --env-file .env.production -p wdpai-prod config --quiet` | `config OK` |
| `... --env-file .env.production.example config --quiet` | `config OK` |
| `docker compose ... ps` | `proxy` 80/443, `db` healthy, `php`/`server` bez portów na hoście |
| `docker port wdpai-prod-db-1` | brak outputu — baza niepublikowana |
| `curl -kI https://localhost/` | `200 OK`, `Strict-Transport-Security`, CSP, `Set-Cookie: ...; secure; HttpOnly; SameSite=Lax` |
| `curl -I http://localhost/` | `308 Permanent Redirect` na `https://localhost/` |
| `GET /`, `/tutors`, `/tutors/1`, `/login`, `/register` | `200` |
| `GET /dashboard` bez sesji | `303 /login` |
| `POST /login` z CSRF (konto demo) | `303 /dashboard`; `GET /dashboard` → `200`, `<h1>Moje lekcje</h1>` |
| Baza po inicjalizacji | `users=3`, `tutors=6`, `bookings=4` |
| Log Caddy | `certificate obtained successfully` (`issuer: local`), HTTP/3 listener na 443 |
| `docker compose ... exec php php -m` | obecne `pdo_pgsql`, `pgsql`, `opcache` |
| `docker compose ... down -v` | stack i wolumeny testowe usunięte; lokalny dev stack pozostał |

Lokalny test produkcyjnego TLS nie jest publicznym wdrożeniem: certyfikat był wystawiony przez lokalny CA Caddy'ego. Po wskazaniu prawdziwej domeny na VPS Caddy użyje ACME i certyfikatu zaufanego publicznie.

## Aktualizacja i kopie

```bash
cd /srv/apps/app
git status
git pull --ff-only
docker compose -f compose.production.yaml config
docker compose -f compose.production.yaml build
docker compose -f compose.production.yaml up -d
docker compose -f compose.production.yaml ps
```

Przed aktualizacją wykonaj backup bazy (`pg_dump`), a migracje uruchamiaj świadomie jako osobny krok. Nie nadpisuj wolumenu `pg-data` przy zwykłej aktualizacji kodu.

## Typowe problemy

| Objaw | Co sprawdzić |
|---|---|
| Timeout / brak strony | DNS, firewall dostawcy, UFW, porty 80/443, `docker compose ps` |
| Brak certyfikatu | Czy domena wskazuje na VPS i czy port 80 jest dostępny |
| `502 Bad Gateway` | Logi `server` i `php`, czy PHP-FPM działa na `php:9000` |
| `404` | Bind mount `.:/app:ro`, root `/app/public`, `try_files` w nginx |
| Brak pamięci przy buildzie | Większy VPS, swap lub build w CI |
| Brak miejsca | `df -h`, `docker system df`, stare obrazy/wolumeny |
| E-mail `mail=failed` | Brak SMTP w produkcji lub brak wsparcia AUTH/TLS w `MailService` — patrz ograniczenia |

## Ograniczenia i następne kroki

- **Brak publicznego URL-a:** konfiguracja jest gotowa, ale nie kupowaliśmy VPS ani domeny. Kryterium 36 (deploy) pozostaje `🟡` do momentu uruchomienia na publicznym serwerze i dopisania URL-a do README.
- **Poczta produkcyjna:** `MailService` obsługuje prosty SMTP bez AUTH/TLS (Lab 13). Do produkcji trzeba dodać wsparcie TLS/AUTH lub zewnętrzny relay; do tego czasu rejestracja działa, a mail kończy się `mail=failed`.
- **Pozostałe elementy Lab 14 z opisu:** testy jednostkowe, końcowy audyt WCAG, tłumaczenia PL/EN i eksport bazy są zaplanowane w `docs/project/00-plan.md` (P6); materiał Lab 14 to wyłącznie deploy.
