# Raport dostępności WCAG — MaturaKorki

Data audytu: **2026-12-28**  
Zakres: widoki publiczne i panel administratora działającej aplikacji (`http://localhost:8080`).  
Narzędzia:

- **Lighthouse 13.9.1** (kategoria `accessibility`, Chrome headless, profil mobilny),
- **axe-core 4.11.0** uruchomiony przez Playwright na wszystkich stronach, w tym na zalogowanym `/admin/users`,
- ręczna kontrola klawiatury, fokusa, formularzy i komunikatów dynamicznych.

## 1. Wynik końcowy

| Widok | Lighthouse accessibility | axe-core (po naprawach) |
|---|---:|---|
| `/` — strona główna | **100 / 100** | 0 naruszeń |
| `/tutors` — lista korepetytorów | **100 / 100** | 0 naruszeń |
| `/tutors/1` — profil korepetytora | **100 / 100** | 0 naruszeń |
| `/login` — logowanie | **100 / 100** | 0 naruszeń |
| `/register` — rejestracja | **100 / 100** | 0 naruszeń |
| `/booking` — rezerwacja | **100 / 100** | 0 naruszeń |
| `/admin/users` — panel administratora | nie uruchamiano Lighthouse z sesją | 0 naruszeń |

Wszystkie automatycznie sprawdzane kryteria dostępności w Lighthouse przeszły z wynikiem 100/100. axe-core nie zgłasza naruszeń po poprawkach opisanych w sekcji 2.

## 2. Znalezione problemy i naprawy

1. **Niewłaściwa kolejność nagłówków na `/tutors`** — po `h1` pojawiało się `h3` z karty korepetytora (Lighthouse `heading-order`, wynik 98). Dodano ukryty nagłówek `h2` „Lista korepetytorów” przed siatką kart. Po poprawce wynik Lighthouse = 100.
2. **`aside` wewnątrz `main` na stronie głównej** — axe zgłaszał `landmark-complementary-is-top-level`. Kartę przykładowego profilu zmieniono z `<aside>` na `<div role="group" aria-label="Przykładowy profil korepetytora">`; wygląd pozostał bez zmian.
3. **Przycisk „Wróć na górę” poza landmarkiem** — axe zgłaszał `region`. Link `back-to-top` został objęty landmarkiem `<nav aria-label="Powrót na górę strony">` w `public/views/layout.html.php`.

Po tych zmianach axe-core zwraca 0 naruszeń dla wszystkich siedmiu stron, a Lighthouse dla sześciu stron publicznych zwraca 100/100.

## 3. Checklista ręczna

- **Struktura strony:** `header`, `nav`, `main`, `footer`, nagłówki `h1`–`h3` w kolejności, brak pominiętych poziomów.
- **Formularze:** każde pole ma etykietę `<label>`, wymagane atrybuty i komunikaty błędów; błędy serwera są pokazywane w `role="status"` / `role="alert"`, a błędne pola dostają `aria-invalid="true"`.
- **Klawiatura:** linki i przyciski są osiągalne przez Tab, widoczny jest pierścień `:focus-visible` (3 px, kolor `--color-focus`), menu mobilne zamyka się klawiszem `Escape`, panel admina obsługuje formularz i akcje przyciskami.
- **Kontrast:** automatyczne sprawdzenie Lighthouse dla palety jasnej nie zgłasza błędów kontrastu; paleta ciemna została sprawdzona wizualnie i nie korzysta z akcentu jako jedynego nośnika informacji.
- **Responsywność:** test na 320/360/390/768/1024/1280/1440 px bez poziomego scrolla; panel administratora ma formularz tworzenia konta w jednej kolumnie na telefonie.
- **Ruch:** reguła `@media (prefers-reduced-motion: reduce)` wyłącza animacje i przejścia.
- **Dynamiczne komunikaty:** lista użytkowników, status operacji Fetch, walidacja formularza i potwierdzenia używają `aria-live="polite"`.
- **Fetch POST:** formularz „Dodaj konto” w `/admin/users` tworzy konto przez `POST /api/users`; błędne dane zwracają 422 i pokazują komunikat przy polu, poprawny request zwraca 201 i dopisuje wiersz do listy.

## 4. Zrzuty ekranu

Zrzuty z działającej aplikacji (2026-12-28) znajdują się w `docs/project/wcag/`:

- `home-desktop.png`
- `home-mobile.png`
- `tutors-desktop.png`
- `tutor-desktop.png`
- `register-mobile.png`
- `admin-users.png`
- `admin-users-validation.png` — stan błędu walidacji formularza POST

## 5. Użyte polecenia

```bash
npx lighthouse@13.9.1 http://localhost:8080/ \
  --only-categories=accessibility \
  --chrome-path="C:/Program Files/Google/Chrome/Application/chrome.exe" \
  --chrome-flags="--headless=new --no-sandbox --disable-gpu" \
  --output=json --output=html --output-path=./home-lighthouse
```

Analogicznie uruchomiono Lighthouse dla `/tutors`, `/tutors/1`, `/login`, `/register` i `/booking`.  
axe-core uruchomiono przez Playwright z `bypassCSP: true` (CSP aplikacji blokuje wstrzykiwanie skryptu inline; nie zmieniano CSP produkcyjnego).

## 6. Ograniczenia

- Nie wykonywano testu z czytnikiem ekranu (NVDA/VoiceOver) ani pełnego audytu eksperckiego WCAG 2.2 AA — raport obejmuje automatyczne narzędzia i checklistę ręczną.
- Lighthouse nie był uruchamiany na `/admin/users` z uwagi na wymóg zalogowanej sesji; ta strona została sprawdzona przez axe-core i test funkcjonalny Playwright.
- Testy dotyczą środowiska lokalnego `http://localhost:8080`; środowisko produkcyjne z HTTPS należy sprawdzić po publikacji domeny.
