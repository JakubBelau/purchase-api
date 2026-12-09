# Weryfikacja - 4 grudnia 2026

- PHP 8.3.0, Laravel 12, SQLite.
- PHPUnit: 19 testów, 91 asercji - wszystkie przeszły.
- Laravel Pint: zgodność formatowania potwierdzona.
- Composer validate: poprawny composer.json i zgodny plik blokady.
- Rzeczywiste HTTP na lokalnym serwerze: logowanie → zakup (63500 groszy) → błąd braku zapasu i pełny rollback → dwukrotne anulowanie → stany przywrócone dokładnie raz → wylogowanie. Wynik poprawny.
- Testy obejmują awarię zapisu pozycji zamówienia z wymuszonym błędem bazy.
- Nie testowano równoległych operacji na MySQL/PostgreSQL ani środowiska produkcyjnego.
- Testy i przegląd wykonano w ramach przygotowania próbki z AI; nie potwierdzają samodzielnego przeglądu przez kandydata.
