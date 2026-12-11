# Porównanie implementacji: MaturaKorki vs projekt prowadzącego

Data: 2026-12-11  
Porównanie dotyczy **aktualnego** projektu prowadzącego (`AdrianWii/wdpai-2027`, commit `cf243cf` z 2026-12-01) oraz naszego brancha `feature/lab7-8-database` (Lab 7/8).

> Uwaga: wcześniejszy snapshot z 24.11.2026 (zip) miał tylko szkielet bez auth. Aktualny HEAD prowadzącego dodał model `Project`, repozytorium użytkowników oraz rejestrację/logowanie. Ten dokument opisuje aktualny stan, a nie stary zip.

## 1. Cel dokumentu

Dokument odpowiada na pytanie: **dlaczego nasza implementacja wygląda inaczej niż projekt prowadzącego**. Nie chodzi o ocenę „kto jest lepszy”, tylko o świadome decyzje projektowe i ich koszty.

Projekt prowadzącego jest materiałem dydaktycznym. Nasz projekt jest rozwinięciem tej samej architektury MVC, ale pod realną domenę MaturaKorki i wymagania Lab 15.

## 2. Skrót decyzji

| Obszar | Prowadzący | My | Główny powód |
|---|---|---|---|
| Połączenie z DB | singleton `Database::getInstance()` | jedno PDO tworzone w `public/index.php` | brak globalnego stanu, testowalność |
| Repozytoria | abstrakcyjne `Repository` + `ProjectRepository`, `UsersRepository` | osobne `TutorRepository`, `BookingRepository`, `UserRepository` | różne odpowiedzialności, jawna kompozycja |
| Encje | `App\Model\Project` (gettery) | `Tutor`, `Booking`, `User` (`readonly`) | niemutowalność, reguły domenowe |
| CRUD | create/read projektów, create/read użytkowników | pełny CRUD tutorów, create/read rezerwacji i użytkowników | wymaganie Lab 8/9 |
| Schemat | `users` + `projects` | `users` + 6 tabel domenowych z FK/CHECK | relacje, integralność |
| Transakcje | brak | rezerwacja w transakcji + `FOR UPDATE` | wyścig o ten sam termin |
| DI | kontroler sam tworzy repozytorium | fabryka kontrolerów w routerze | jawne zależności, testy |
| Auth | pełne logowanie/rejestracja/logout | pełne logowanie/rejestracja/logout + sesja, CSRF i `bookings.user_id` | Lab 9 domknięty; autoryzacja rolami w panelach później |
| Dokumentacja | README/AGENTS częściowo nieaktualne | README + `docs/project/08` + `docs/project/10` | ocena Lab 15 i utrzymanie |

## 3. Różnice szczegółowe

### 3.1. Połączenie z bazą

**Prowadzący**

- `src/Database.php` to singleton: prywatny konstruktor, `getInstance()`, jedno `PDO` na żądanie.
- `Repository` w konstruktorze robi `Database::getInstance()->getConnection()`.
- README sam przyznaje, że singleton jest kompromisem dydaktycznym i że w większym projekcie lepsze byłoby DI.

**My**

- `src/Database.php` ma `connect(): PDO`, ale nie jest singletonem.
- Jedno połączenie powstaje w `public/index.php`.
- Repozytoria dostają `PDO` przez konstruktor.
- `Routing` przyjmuje fabrykę kontrolerów; fabryka wstrzykuje repozytoria.

**Dlaczego**

- Singleton ukrywa zależność i utrudnia testy.
- Kontroler nie powinien wiedzieć, skąd bierze się połączenie.
- Chcemy móc podmienić repozytorium w teście bez globalnego stanu.

**Koszt**

- Więcej kodu w `index.php` i routerze.
- Dla małego CRUD-a to overkill; dla projektu z relacjami i testami — nie.

### 3.2. Abstrakcyjne repozytorium vs osobne repozytoria

**Prowadzący**

- `App\Repository\Repository` trzyma wspólne `PDO` i pozwala opcjonalnie przekazać połączenie.
- `ProjectRepository` i `UsersRepository` dziedziczą po nim.
- To wygodne, gdy wszystkie repozytoria mają ten sam sposób dostępu do bazy.

**My**

- `TutorRepository` i `BookingRepository` są osobnymi klasami.
- Nie mają wspólnej klasy bazowej, bo mają różne zadania:
  - tutor: filtrowanie, CRUD, hydratacja tematów/slotów/opinii,
  - booking: transakcja, blokada slotu, JOIN z tutorami.
- Wspólne `PDO` jest przekazywane, a nie dziedziczone.

**Dlaczego**

- Wspólna klasa bazowa z jednym polem `PDO` nie daje nam realnego współdzielenia logiki.
- Wolimy kompozycję i jawne zależności.
- Gdy pojawi się więcej wspólnych zapytań, można dodać `AbstractRepository`; teraz byłby to pusty boilerplate.

**Koszt**

- Brak jednego miejsca na „wspólne” metody.
- Trzeba pilnować konwencji w obu klasach.

### 3.3. Model: `Project` vs `Tutor`/`Booking`

**Prowadzący**

- Ma `App\Model\Project` z prywatnymi polami i getterami (`name()`, `status()`, `ownerDisplayName()`).
- To już jest krok dalej niż tablice — Lab 8 jest częściowo zrobione.
- `UsersRepository` nadal zwraca tablice dla auth.

**My**

- `App\Models\Tutor` i `App\Models\Booking` to `final readonly` klasy z typami.
- `Tutor` ma `topics`, `slots`, `reviews`, `reviewsLabel()`.
- `Booking` ma `statusLabel()`, `canCancel()`, `canReview()`, `slotDate()`, `slotTime()`.

**Dlaczego**

- `readonly` chroni dane z bazy przed przypadkową modyfikacją.
- Reguły „kiedy można anulować” nie powinny być rozsiane po widokach.
- Model prowadzącego jest poprawny, ale bardziej „getterowy”; nasz wkłada w encję trochę logiki domenowej.

**Koszt**

- Więcej metod i mapowania.
- Trzeba utrzymywać encje przy zmianach schematu.

### 3.4. CRUD

**Prowadzący**

- `ProjectRepository`: `findAllWithOwner()`, `insert()`, `findByIdWithOwner()`.
- `UsersRepository`: `findAll()`, `findByEmail()`, `create()`.
- Brakuje `update` i `delete` projektów, więc pełny CRUD z Lab 8 nie jest domknięty.

**My**

- `TutorRepository`: `findAll`, `find`, `save`, `update`, `delete`, `topics`.
- `BookingRepository`: `save`, `find`, `findAll`, `latest`.
- Test `save → find → update → delete` przeszedł na bazie.

**Dlaczego**

- Lab 8 wprost wymaga CRUD i mapowania.
- Panel administracyjny w przyszłości będzie potrzebował edycji profili.
- Rezerwacje nie muszą mieć pełnego CRUD, ale zapis i odczyt są potrzebne do demo.

**Koszt**

- Więcej metod i testów.
- `TutorRepository::save/update` nie zapisuje relacji `topics/slots/reviews` — to świadome ograniczenie opisane w `08-lab7-8-database.md`.

### 3.5. Mapowanie wierszy

**Prowadzący**

- `ProjectRepository::mapProject()` ręcznie tworzy `Project` z `DateTimeImmutable`.
- To dobre podejście: nie używa `FETCH_CLASS`, więc konstruktor i typy są kontrolowane.

**My**

- `PDO::FETCH_ASSOC` + `mapRow()`.
- `TutorRepository::hydrate()` dociąga tematy, sloty i opinie osobnymi zapytaniami.
- `BookingRepository::mapRow()` robi JOIN z `tutors`, żeby encja miała `tutorName`.

**Dlaczego**

- Też świadomie nie używamy `FETCH_CLASS`, bo omija konstruktor i utrudnia `readonly`.
- Ręczne mapowanie jest rozwlekłe, ale jawne.
- Nasze encje mają więcej relacji, więc hydratacja jest bardziej rozbudowana.

**Koszt**

- Dużo kodu mapującego.
- Przy większej liczbie encji warto rozważyć hydrator; przy dwóch nie.

### 3.6. Schemat bazy

**Prowadzący**

- `users`: `id`, `username`, `email`, `password_hash`, `full_name`, `created_at`.
- `projects`: FK do `users`, `status` z `CHECK ('planned','active','completed')`, indeks na `user_id`.
- Dwie tabele, prosty schemat, brak transakcji.

**My**

- 6 tabel: `tutors`, `topics`, `tutor_topics`, `tutor_slots`, `tutor_reviews`, `bookings`.
- FK, `CHECK` na poziom/status/cenę/ocenę, unikalny slot, indeksy, trigger `updated_at`.
- Seed: 6 tutorów, 9 działów, 18 slotów, 11 opinii, 4 rezerwacje w różnych statusach.

**Dlaczego**

- Nasza domena ma relacje, których nie da się sensownie pokazać na `users`+`projects`.
- `CHECK` łapie błędne statusy w bazie, a nie tylko w PHP.
- Unikalny slot i `FOR UPDATE` są potrzebne, żeby dwie osoby nie zarezerwowały tego samego terminu.
- 4 statusy rezerwacji dają materiał do demo Lab 7.

**Koszt**

- Więcej tabel, JOIN-ów i seedu.
- Brak systemu migracji — na razie init SQL.

### 3.7. Transakcje i współbieżność

**Prowadzący**

- Brak transakcji przy `insert()` projektu.
- W prostym projekcie nie widać problemu, bo nie ma rezerwacji slotów.

**My**

- `BookingRepository::save()`:
  1. `beginTransaction()`,
  2. `SELECT ... FROM tutor_slots WHERE is_available = TRUE FOR UPDATE`,
  3. `UPDATE tutor_slots SET is_available = FALSE`,
  4. `INSERT INTO bookings`,
  5. `commit()`; wyjątek → `rollBack()`.

**Dlaczego**

- Rezerwacja to klasyczny wyścig: dwie osoby mogą kliknąć ten sam slot.
- Bez blokady obie rezerwacje mogłyby się zapisać.
- Test pokazał, że drugie wywołanie kończy się `SlotUnavailableException`, a liczba rezerwacji się nie zmienia.

**Koszt**

- Trzeba obsłużyć wyjątek i pokazać komunikat.
- Dłuższe trzymanie transakcji; przy tej skali bez znaczenia.

### 3.8. Routing i kontrolery

**Prowadzący**

- Router robi `new $controllerClass()`.
- Kontroler sam tworzy `new ProjectRepository()` / `new UsersRepository()`.
- Mniej plików i krótszy przepływ.

**My**

- Router przyjmuje fabrykę kontrolerów.
- `public/index.php` jawnie składa PDO, repozytoria i kontrolery.
- Kontrolery dostają zależności przez konstruktor.

**Dlaczego**

- Kontroler nie ukrywa, skąd bierze bazę.
- Łatwiej podmienić repozytorium w teście.
- Cała konfiguracja aplikacji jest w jednym miejscu.

**Koszt**

- Router i `index.php` są bardziej rozbudowane.
- Dla małego projektu trzeba się przyzwyczaić do fabryki.

### 3.9. Bezpieczeństwo i auth

**Prowadzący**

- Ma realne logowanie i rejestrację:
  - `password_hash()` / `password_verify()`,
  - CSRF,
  - `session_regenerate_id(true)`,
  - `logout`,
  - walidację e-maila, długości hasła i potwierdzenia.
- `AppController` ma `requireLogin()`, choć nie każda trasa jest nim objęta.
- Brakuje m.in. rate limitingu, resetu hasła i pełnego podziału ról.

**My**

- Mamy realne logowanie i rejestrację: `password_hash()` / `password_verify()`, CSRF, `session_regenerate_id(true)`, `POST /logout`.
- Tabela `users` ma unikalny indeks na `LOWER(email)`; rezerwacje mają `user_id` i są filtrowane po właścicielu.
- Chronione są `/dashboard`, `/booking` i `/booking/success`; gość wraca do zapamiętanego URL po logowaniu.
- Role `student/tutor/admin` są w bazie i UI, ale jeszcze nie sterują panelami.

**Dlaczego**

- Lab 9 został domknięty po porównaniu z prowadzącym; nie zostawiliśmy formularza, który tylko udaje logowanie.
- Bezpieczeństwo formularzy było już w Lab 6, więc auth dołożyliśmy jako spójny, testowany przepływ, a nie `var_dump`.
- Dane właściciela rezerwacji są brane z sesji, nie z pól formularza — to ogranicza podmianę e-maila.

**Koszt**

- Pełna autoryzacja rolami (panel korepetytora/admina) pozostaje do Lab 10+.
- Brak resetu hasła, weryfikacji e-mail i rate limitingu.

### 3.10. Widoki i dane

**Prowadzący**

- `Project` jest encją, więc widoki używają `$project->name()`.
- `UsersRepository` zwraca tablice, więc część widoków nadal używa tablic.

**My**

- Widoki dostają encje `Tutor` i `Booking`.
- HTML nie zna nazw kolumn.
- Formatowanie statusu i daty jest w jednym miejscu.

**Dlaczego**

- Spójny typ danych w całej warstwie widoku.
- Łatwiej zmienić bazę bez zmian w HTML.

**Koszt**

- Trzeba utrzymywać encje i mapowanie.
- Więcej plików niż „kontroler + widok”.

### 3.11. Konfiguracja i Docker

**Prowadzący**

- `.env`, `docker-compose`, init SQL w `docker/db/init`.
- README opisuje reset `down -v` i ograniczenia migracji.

**My**

- `.env` poza repozytorium, `.env.example` w repo.
- `docker-compose.yaml` przekazuje `DB_*` do PHP.
- `database/001_schema.sql` i `002_seed.sql` montowane do `/docker-entrypoint-initdb.d`.
- `php` generuje autoloader przy starcie, więc świeży klon działa po `docker compose up --build`.

**Dlaczego**

- Sekrety nie mogą trafić do repo.
- Ocena Lab 15 wymaga powtarzalnego startu na czystym środowisku.
- Automatyczny init bazy upraszcza demo.

**Koszt**

- Trzeba opisać reset `down -v`.
- Brak migracji — zmiana schematu wymaga nowego init SQL lub ręcznej migracji.

### 3.12. Dokumentacja i testy

**Prowadzący**

- README wciąż nazywa projekt „WDPAI Starter App” i opisuje głównie Lab 1, mimo dodanych projektów i auth.
- AGENTS mówi „Model nie jest jeszcze zaimplementowany”, choć `Project` i repozytoria istnieją.
- Brak testów automatycznych.

**My**

- README opisuje aktualny etap, routing, DB, reset i testy.
- `docs/project/08-lab7-8-database.md` zawiera ERD, mapowanie, transakcję, testy i ograniczenia.
- Testy są ręczne/HTTP, nie ma PHPUnit.

**Dlaczego**

- Dokumentacja jest częścią oceny (kryterium 1).
- Lepiej jawnie opisać ograniczenia niż zostawić nieaktualny opis.
- Testy automatyczne dojdą w Lab 14; teraz ważniejsze były realne przepływy.

**Koszt**

- Dokumentacja wymaga aktualizacji po każdym labie.
- Ręczne testy nie są powtarzalne w CI.

## 4. Plusy i minusy obu podejść

### Nasze podejście — plusy

- Testowalność: PDO i repozytoria można podmienić.
- Brak globalnego stanu i ukrytych zależności.
- `readonly`, typy i metody domenowe łapią błędy wcześniej.
- Pełny CRUD tutorów — Lab 8 domknięte.
- Integralność danych w PostgreSQL (FK, CHECK, unikalność).
- Transakcja i `FOR UPDATE` rozwiązują realny problem rezerwacji.
- Spójny język domeny: tutor, slot, booking, review.

### Nasze podejście — minusy

- Więcej kodu i boilerplate’u.
- `TutorRepository::save/update` nie zapisuje relacji `topics/slots/reviews`.
- Brak migracji; schemat jest init SQL.
- Brak testów automatycznych.
- Brak paneli CRUD dla admina/korepetytora.
- **Autoryzacja rolami nadal nieukończona** — panel korepetytora/admina to Lab 10+.
- Większy próg wejścia dla czytającego kod pierwszy raz.

### Podejście prowadzącego — plusy

- Minimalny kod, szybko widać PDO → repozytorium → model → widok.
- Ma już model `Project`, rejestrację/logowanie i CSRF.
- `Repository` bazowy jest łatwy do wytłumaczenia.
- Mało plików, prosty debug.
- Dobre jako materiał startowy na zajęcia.

### Podejście prowadzącego — minusy

- Singleton/globalny stan utrudnia testy.
- Kontroler sam tworzy repozytorium — ukryta zależność.
- Brak `update/delete` projektów — CRUD niepełny.
- Brak transakcji i blokad przy rezerwacjach (bo ich nie ma).
- Część widoków nadal dostaje tablice z `UsersRepository`.
- README/AGENTS nie nadążają za kodem.
- Brak testów automatycznych.

## 5. Czego świadomie nie skopiowaliśmy

1. **Singletona** — bo globalny stan i testy.
2. **Abstrakcyjnego `Repository`** — bo nasze repozytoria mają różne odpowiedzialności; wspólna klasa byłaby sztuczna.
3. **Tabel `users`/`projects`** — bo mamy własną domenę; `tutors`/`bookings` są bliżej tematu.
4. **Tylko create/read** — bo Lab 8 wymaga CRUD; my domknęliśmy go dla tutorów.
5. **Braków transakcji** — bo rezerwacja terminu to realny wyścig.
6. **Nieaktualnej dokumentacji** — bo to prosty sposób na utratę punktów.

Nie oznacza to, że nasza wersja jest lepsza w każdym obszarze: **auth prowadzącego jest pełniejsze niż nasze** i będziemy je implementować w Lab 9.

## 6. Kiedy prostsze podejście byłoby lepsze

Podejście prowadzącego byłoby wystarczające, gdyby:

- projekt był małym CRUD-em bez relacji,
- nie było rezerwacji współdzielonych terminów,
- nie trzeba było testować logiki,
- celem było tylko pokazanie „jak podłączyć PDO”.

W naszym projekcie są relacje, współbieżność, role i 36 kryteriów, więc prostszy wariant zacząłby generować dług techniczny.

## 7. Ryzyka i dług techniczny po naszej stronie

- Brak migracji — trzeba uważać przy zmianie schematu.
- Relacje nie są zapisywane przez `TutorRepository` — do uzupełnienia w panelu admina.
- Brak testów automatycznych — Lab 14.
- Brak pełnej autoryzacji rolami — Lab 10+.
- Więcej kodu = większa powierzchnia na błędy; dlatego testy HTTP i `php -l` są obowiązkowe.
- Dokumentacja musi być aktualizowana razem z kodem; inaczej wróci problem prowadzącego.

## 8. Wnioski do demo i Lab 15

Na pytanie „dlaczego tak?” warto odpowiadać krótko:

- **PDO w composition root** — bo kontroler nie powinien tworzyć globalnej bazy.
- **Encje** — bo tablica nie wymusza typu ani reguły domenowej.
- **`mapRow()`** — bo `FETCH_CLASS` omija konstruktor i `readonly`; prowadzący też mapuje ręcznie.
- **Transakcja + `FOR UPDATE`** — bo bez tego dwie osoby mogą zarezerwować ten sam slot.
- **6 tabel** — bo domena ma tematy, sloty, opinie i rezerwacje; to nie jest sztuczna normalizacja.
- **Role dopiero w panelach** — bo Lab 9 domknął logowanie i sesję; autoryzacja rolami to Lab 10+.
- **Więcej kodu** — świadomy koszt testowalności i integralności; nie „przepych” na siłę.

Najważniejsze: **projekt prowadzącego nie jest zły**. To szkic dydaktyczny z pełnym auth; nasza wersja domknęła Lab 9 i rozwija ten sam pomysł na warstwy pod realną domenę i wymagania końcowe.
