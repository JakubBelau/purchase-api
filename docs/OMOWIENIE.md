# Przygotowanie do rozmowy - do wykonania przez kandydata

Nie ucz się opisu na pamięć. Uruchom aplikację i samodzielnie sprawdź każdy z poniższych punktów.

1. Pokaż żądanie zakupu i rekordy w trzech tabelach. Wskaż granicę `DB::transaction`.
2. Wywołaj test, w którym druga pozycja nie ma zapasu. Wyjaśnij, dlaczego pierwsza pozycja też wraca do poprzedniego stanu.
3. Wyjaśnij różnicę między `lockForUpdate()` a warunkowym zmniejszeniem zapasu. Dlaczego SQLite nie dowodzi zachowania blokad MySQL?
4. Dlaczego cena jest liczbą całkowitą w groszach? Kto ustala cenę i właściciela zamówienia?
5. Dlaczego zapisujemy cenę i nazwę w pozycji zamówienia zamiast odczytywać bieżącą cenę produktu?
6. Znajdź kontrolę dostępu do cudzego zamówienia. Spróbuj anulować je tokenem innej osoby.
7. Dlaczego ponowne anulowanie nie oddaje zapasu dwa razy? Co odróżnia anulowanie od ponowienia zakupu bez klucza idempotencji?
8. Wyjaśnij soft delete, klucze obce i eager loading. Gdzie bez `with('items')` pojawiłby się N+1?
9. Opowiedz, co dołożyłbyś przed produkcją: idempotencję checkout, testy współbieżności, płatności poza długą transakcją, ruchy magazynowe, monitoring.
10. Wykonaj własną zmianę: np. dodaj filtrowanie katalogu po SKU wraz z testem, bez ujawniania archiwalnych produktów. Opowiedz o błędzie, który napotkałeś i sposobie jego rozwiązania.

Uczciwy opis autorstwa: projekt demonstracyjny przygotowany z pomocą AI, następnie przejrzany i rozwinięty samodzielnie - ostatnią część można powiedzieć dopiero po jej faktycznym wykonaniu.
