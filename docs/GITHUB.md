# Przeniesienie repozytorium na GitHub

Repozytorium jest przygotowane lokalnie. Nie opublikowano go na koncie GitHub i nie podajemy fikcyjnego adresu.

## Przez stronę GitHub

1. Rozpakuj `Jakub-Belau-Purchase-API.zip`.
2. Na swoim koncie GitHub wybierz **New repository**, nazwa `purchase-api`. Wybierz widoczność zgodnie z tym, komu chcesz udostępnić kod.
3. W nowym repozytorium wybierz **uploading an existing file** i wgraj zawartość katalogu `purchase-api` (nie sam ZIP). Uwzględnij pliki ukryte `.env.example`, `.gitignore`, `.github` i `.editorconfig`.
4. Zapisz commit. Zajrzyj do zakładki **Actions** - workflow uruchomi testy. Wynik w GitHub Actions nie został jeszcze zweryfikowany; lokalne testy przeszły.
5. Skopiuj rzeczywisty adres repozytorium. Dopiero ten adres dodaj do CV i wiadomości.

## Git - z zachowaniem lokalnego commita

Masz też plik `Jakub-Belau-Purchase-API.bundle`. Po utworzeniu pustego repozytorium na GitHub (bez generowania README) wykonaj:

```bash
git clone /sciezka/do/Jakub-Belau-Purchase-API.bundle purchase-api
cd purchase-api
git remote remove origin
git remote add origin ADRES_SKOPIOWANY_Z_GITHUB
git push -u origin main
```

Zastąp ścieżkę i adres rzeczywistymi wartościami. Bundle zawiera rzeczywisty commit przygotowania próbki, bez wymyślonej historii komercyjnej pracy. Autorem commita jest Codex; jawne oznaczenie pomocy AI jest w README.

## Co udostępniamy

Kod, migracje, testy, plik blokady zależności i dokumentację. Nie wgrywaj `.env`, lokalnej bazy SQLite, tokenów, katalogu `vendor` ani logów. Gotowa paczka już je pomija. Instalacja zależności jest opisana w README.

Sam plik PHP jest wyciągiem do szybkiego czytania. Do uruchomienia należy użyć całego repozytorium.
