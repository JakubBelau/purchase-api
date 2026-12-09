# API - Purchase API

Wszystkie endpointy poza logowaniem wymagają tokenu Bearer. Wysyłaj `Accept: application/json` i `Content-Type: application/json`.

| Metoda | Endpoint | Uprawnienia i działanie |
|---|---|---|
| POST | /api/login | email + password → token, 10 prób/min/IP |
| POST | /api/logout | unieważnienie bieżącego tokenu |
| GET | /api/products | katalog, paginacja 20 |
| GET | /api/products/{id} | aktywny produkt |
| POST | /api/products | administrator: utworzenie |
| PUT | /api/products/{id} | administrator: pełna aktualizacja |
| DELETE | /api/products/{id} | administrator: archiwizacja |
| POST | /api/orders | zakup w transakcji |
| GET | /api/orders | własne zamówienia; administrator widzi wszystkie; paginacja 20 |
| GET | /api/orders/{id} | właściciel lub administrator |
| POST | /api/orders/{id}/cancel | właściciel lub administrator; powtórzenie nie zwiększy zapasu drugi raz |

Produkty i zamówienia mają limit 60 żądań/min/użytkownika. Odpowiedzi: 200 odczyt/aktualizacja/anulowanie, 201 utworzenie, 204 usunięcie produktu, 401 brak autoryzacji, 403 brak uprawnień, 404 nieznany zasób, 422 nieprawidłowe dane/brak zapasu, 429 limit żądań. Nieobsłużona awaria bazy daje błąd serwera, a transakcja jest wycofywana.

## 1. Logowanie klienta

```bash
curl -sS -X POST http://127.0.0.1:8000/api/login \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"buyer@example.test","password":"demo-password"}'
```

Skopiuj token z odpowiedzi do lokalnej zmiennej:

```bash
TOKEN='token-z-odpowiedzi'
curl -sS http://127.0.0.1:8000/api/products -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

## 2. Zakup

Na świeżej bazie seeder tworzy produkt 1 (19900 groszy) i produkt 2 (7900 groszy).

```bash
curl -sS -X POST http://127.0.0.1:8000/api/orders \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"items":[{"product_id":1,"quantity":2},{"product_id":2,"quantity":3}]}'
```

Oczekiwane: `201`, `data.total_cents = 63500`, `data.status = placed`, dwie pozycje; stany 3 i 7. Kwoty w groszach PLN. Nie wysyłaj ceny, właściciela ani sumy; serwer je ustala.

## 3. Błąd i rollback

Kup 1 sztukę produktu 1 oraz 100 sztuk produktu 2 w tym samym żądaniu. Oczekiwane: `422`. Stan pierwszego produktu również pozostaje bez zmian; nie powstaje zamówienie ani jego pozycje. Tę sytuację sprawdza test automatyczny.

## 4. Anulowanie

```bash
curl -sS -X POST http://127.0.0.1:8000/api/orders/1/cancel \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

Powtórzenie tego żądania zwraca `cancelled`, bez ponownego zwiększenia stanu. Historia ceny pozostaje zachowana.

## 5. CRUD katalogu

Zaloguj się jako `admin@example.test` i użyj jego tokenu.

```json
{"name":"Monitor","sku":"MON-01","price_cents":89900,"stock":4}
```

Wyślij dane do `POST /api/products`; do aktualizacji użyj całego obiektu przez PUT. SKU musi pozostać unikalny także względem zarchiwizowanych produktów. DELETE archiwizuje produkt i wyklucza go z kolejnych zakupów.
