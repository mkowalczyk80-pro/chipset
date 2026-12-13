# Strona Wojewódzkiego Konkursu Informatycznego Chipset

Nowa wersja strony konkursu [tzn.edu.pl/konkurs](https://www.tzn.edu.pl/konkurs/), organizowanego przez Techniczne Zakłady Naukowe im. gen. Władysława Sikorskiego w Częstochowie.

Strona jest statyczna: zwykłe pliki HTML, jeden arkusz CSS i jeden mały skrypt JavaScript. Nie wymaga PHP, bazy danych ani budowania. Działa na telefonach, tabletach i komputerach, ma tryb ciemny i działa także bez JavaScriptu.

## Podstrony

| Plik | Zawartość | Dawny adres |
| --- | --- | --- |
| `index.html` | Strona główna: zaproszenie, harmonogram, przebieg konkursu, ostatnie finały, zwycięzcy, partnerzy | `index.php` |
| `regulamin.html` | Pełny regulamin ze spisem treści | `regulamin.php` |
| `zakres.html` | Zakres merytoryczny | `merytoryka.php` |
| `instrukcja.html` | Instrukcja platformy Moodle krok po kroku | `instrukcja.php` |
| `rejestracja.html` | Formularz rejestracyjny (Google Forms) | `formularz.php` |
| `galeria.html` | Zdjęcia z finałów 2011, 2012, 2014 i zdjęcia laureatów | `galeria.php` |
| `historia.html` | Wszystkie edycje: podium, relacje, wycinki prasowe | `wyniki.php`, `prasa.php` |
| `kontakt.html` | Kontakt z administratorem i organizatorem | `kontakt.php` |
| `404.html` | Strona „nie ma takiej strony” | |

Plik `.htaccess` przekierowuje stare adresy `.php` na nowe strony (serwer Apache), więc dotychczasowe linki nadal działają.

## Struktura katalogów

```
assets/css/style.css     wygląd całej strony (kolory na początku pliku)
assets/js/main.js        menu na telefonie, podgląd zdjęć, wybór albumu, odliczanie dni
assets/fonts/            fonty Chakra Petch i Red Hat Text (licencja OFL), hostowane lokalnie
assets/img/final/        zdjęcia laureatów z kolejnych edycji (RRRR.jpg)
assets/img/partnerzy/    logo organizatora, patronów i sponsorów
assets/img/instrukcja/   zrzuty ekranu platformy Moodle
assets/img/prasa/        wycinki prasowe
galeria/RRRR/            zdjęcia z finałów, miniatury w galeria/RRRR/min/
dokumenty/               załącznik nr 1 do regulaminu i artykuły PDF
```

## Jak przygotować stronę na nową edycję

Daty i numer edycji występują w kilku plikach. Przy nowej edycji zmień:

1. `index.html`
   - znacznik edycji w nagłówku (`XVI edycja, rok szkolny 2025/2026`) i napis `XVI` oraz `TZN 2026` na rysunku układu scalonego,
   - harmonogram (`<ol class="timeline">`): daty w tekście i w atrybutach `data-start`, `data-end`, `datetime` w formacie `RRRR-MM-DD`. Skrypt sam zaznacza najbliższy etap i pokazuje, za ile dni się zaczyna,
   - daty w sekcji „Jak przebiega konkurs”.
2. `regulamin.html`: wersję i datę regulaminu oraz wyróżnione terminy (`<strong class="hl">`).
3. `instrukcja.html` i `rejestracja.html`: terminy rejestracji, I etapu i wyników.
4. `dokumenty/zalacznik-1-zgoda-rodzicow.doc`: numer edycji i rok szkolny w załączniku.
5. Rok w stopce każdej strony (`© Techniczne Zakłady Naukowe 2011–RRRR`).

## Jak dodać wyniki finału

1. Zdjęcie laureatów zapisz jako `assets/img/final/RRRR.jpg` (najlepiej ok. 1600 px szerokości).
2. W `historia.html` skopiuj blok jednej edycji (`<li class="edition-item" id="edycja-N">…</li>`) na początek listy i podmień treść, podium i zdjęcie. Dodaj też odnośnik w rzędzie edycji pod tytułem strony.
3. W `index.html` podmień wpisy w sekcji „Z ostatnich finałów” i dodaj zwycięzców na początku listy „Zwycięzcy poprzednich edycji”.
4. W `galeria.html` dodaj zdjęcie do albumu „Laureaci”.

## Jak dodać album do galerii

Zdjęcia zapisz w `galeria/RRRR/` (np. `001.jpg`, do 1200 px szerokości), a miniatury w `galeria/RRRR/min/` (ok. 480 px). W `galeria.html` skopiuj sekcję jednego albumu, zmień `id` (np. `rok-2027`), tytuł i ścieżki, a w rzędzie przycisków nad albumami dodaj odnośnik `#rok-2027`.

## Publikacja na serwerze szkoły

Skopiuj całą zawartość repozytorium (razem z ukrytym plikiem `.htaccess`) do katalogu `/konkurs/` na serwerze tzn.edu.pl, np. przez FTP, zastępując stare pliki. Pliki `README.md` i katalog `.git` nie są potrzebne na serwerze.

Jeśli strona ma stać pod innym adresem niż `/konkurs/`, popraw ścieżkę w linii `ErrorDocument 404` w `.htaccess`.

## Podgląd lokalny

Wystarczy otworzyć `index.html` w przeglądarce. Formularz Google wyświetla się tylko przy połączeniu z internetem.
