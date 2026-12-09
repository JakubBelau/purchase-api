# Purchase API - próbka rekrutacyjna PHP/Laravel

Mała aplikacja backendowa: CRUD produktów oraz zakup wielu produktów w jednej transakcji SQL. Przygotowana do omówienia podczas rekrutacji do Cogitech. **Projekt demonstracyjny, nie realizacja komercyjna ani gotowy system płatniczy.**

## Szybki start (bez Node.js i bez Dockera)

Wymagania: PHP 8.2+ (sprawdzone na 8.3), Composer 2, rozszerzenia PDO SQLite, mbstring, XML i pozostałe standardowe wymagania Laravel 12.

```bash
composer install
cp .env.example .env
php artisan key:generate
php -r "touch('database/database.sqlite');"
php artisan migrate --seed
php artisan test
php artisan serve --host=127.0.0.1 --port=8000
```

Aplikacja domyślnie używa lokalnego SQLite. `composer.lock` ustala wersje zależności. Nie ma procesu budowania frontendu.

Lokalne konta demonstracyjne (publiczne dane do demonstracji):

| Rola | Email | Hasło |
|---|---|---|
| administrator | admin@example.test | demo-password |
| klient | buyer@example.test | demo-password |

Token otrzymany z `POST /api/login` przekaż jako `Authorization: Bearer ...`. Token wygasa po 8 godzinach; wylogowanie usuwa bieżący token. Nie używaj tych kont ani seedera w publicznym środowisku.

## Co pokazuje kod

- CRUD produktów: tworzenie, lista z paginacją, odczyt, pełna aktualizacja PUT, archiwizacja (soft delete).
- Sanctum, role klient/administrator; klient nie może zmieniać katalogu ani oglądać i anulować cudzych zamówień.
- Zamówienia: lista, szczegóły, zakup i anulowanie. Zamówienia nie są arbitralnie edytowane ani usuwane.
- Walidacja Form Request, unikalny SKU, dodatnie ceny i ilości, odrzucanie powtórzonych produktów w koszyku.
- Ceny wyłącznie z bazy; całkowite grosze zamiast floatów; jedna waluta PLN.
- `PlaceOrder`: zamówienie + pozycje + zmniejszenie zapasu w `DB::transaction`. Błąd dowolnej pozycji cofa całość.
- Posortowana kolejność blokad `lockForUpdate` i warunkowy `UPDATE stock = stock - quantity WHERE stock >= quantity`.
- Migawka nazwy i ceny w pozycji zamówienia - zmiana lub archiwizacja produktu nie zmienia historii zakupu.
- Anulowanie w transakcji; warunkowa zmiana statusu zapobiega podwójnemu zwrotowi stanu.
- Eager loading pozycji zamówień, klucze obce, indeksy i paginacja.
- Testy HTTP obejmujące ścieżki błędów, rollback, kontrolę dostępu i zachowanie historii cen.

## Gdzie zacząć przegląd

1. `app/Services/PlaceOrder.php` - transakcja zakupu i kontrola zapasu.
2. `tests/Feature/PurchaseApiTest.php` - scenariusze i oczekiwane zachowanie.
3. `app/Services/CancelOrder.php` - bezpieczne ponowienie anulowania.
4. `app/Http/Requests/CheckoutRequest.php` - granica walidacji wejścia.
5. `app/Policies/OrderPolicy.php` - własność zamówień.
6. `database/migrations/2026_12_04_000001_create_purchase_tables.php` - model danych.

## Decyzje i ograniczenia

To celowo mały projekt: kontroler → walidacja/policy → serwis transakcyjny → Eloquent. Nie ma sztucznej warstwy repozytoriów ani interfejsu do każdej klasy.

SQLite pozwala łatwo uruchomić demonstrację. Nie obsługuje blokad wierszy `FOR UPDATE`; dlatego zmniejszenie zapasu jest warunkowym zapisem, a nie samym odczytem i późniejszym zapisem. `DB::transaction(..., attempts: 3)` obsługuje wykryte przez Laravel konflikty transakcyjne. Przy utrzymującej się blokadzie zapis może się nie powieść - próbka nie obiecuje pełnej odporności na obciążenie. Zestaw automatyczny działa na SQLite; nie wykonano testów współbieżności na MySQL/PostgreSQL. Przed produkcją potrzebne są testy równoległych zakupów i anulowań na docelowym silniku.

Zakup oznacza utworzenie zamówienia i rezerwację/odjęcie zapasu. Nie ma płatności, rozliczeń, VAT, dostaw, rabatów, zwrotów pieniędzy ani integracji kurierskich. Nie ma idempotency key przy tworzeniu zamówienia: ponowienie POST z dostępnym zapasem utworzy kolejne zamówienie. Status `placed` oznacza złożenie zamówienia, a nie opłacenie.

Katalog edytuje administrator. PUT zastępuje wartości produktu, także stan magazynu; w systemie produkcyjnym warto oddzielić korekty magazynowe, ewidencjonować ruchy i wersjonować edycję katalogu. Zmiany stanu w zakupie i anulowaniu są atomowe. Nie ma rejestracji, resetowania haseł, MFA ani audytu administratora. To API, bez interfejsu graficznego. Do publicznego uruchomienia potrzebne byłyby m.in. HTTPS, ustawienia produkcyjne i własne konta.

## Autorstwo i pomoc AI

W projekcie wykorzystano AI do konsultowania pomysłów, porównywania rozwiązań oraz wsparcia implementacji, przeglądu kodu, dokumentacji i testów automatycznych.

Zakres projektu obejmuje projekt API, implementację, dokumentację oraz testy. Jest to próbka rekrutacyjna, odrębna od projektów realizowanych komercyjnie.

## Kod do szybkiego przeglądu

Transakcja zakupu jest w `app/Services/PlaceOrder.php`. Jej wyciąg z komentarzem znajduje się w [docs/SNIPPET.md](docs/SNIPPET.md). Zacznij od testu `test_later_stock_failure_rolls_back_earlier_decrement_and_order` - pokazuje rollback całego koszyka.

Dokumentacja endpointów i przykładowy przebieg: [docs/API.md](docs/API.md). Materiał do przygotowania rozmowy: [docs/OMOWIENIE.md](docs/OMOWIENIE.md). Import do GitHub: [docs/GITHUB.md](docs/GITHUB.md).
