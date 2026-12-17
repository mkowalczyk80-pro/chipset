# Platforma konkursowa Chipset

Aplikacja do przeprowadzenia Wojewódzkiego Konkursu Informatycznego Chipset online: I etapu w szkołach uczestników i części testowej finału w pracowni TZN. Drużyny logują się wspólnym kontem, rozwiązują test z limitem czasu, a komisja śledzi przebieg na żywo, sprawdza wyniki, wybiera 25 finalistów i wpisuje punkty za zadania praktyczne.

Aplikacja jest napisana w czystym PHP, bez frameworka i bez instalowania dodatkowych pakietów. Działa na zwykłym hostingu szkolnym z PHP 8, z bazą SQLite (jeden plik, nic nie trzeba zakładać) albo MySQL/MariaDB.

## Co potrafi

**Drużyny**
- Logowanie loginem i hasłem drużyny (jedno konto na dwuosobową grupę). Zalogowanie się na drugim komputerze wylogowuje pierwszy.
- Panel z listą etapów, godzinami i stanem: przed startem, trwa, zakończony.
- Start testu po wpisaniu kodu dostępu, który podaje opiekun lub komisja w dniu konkursu.
- Test z zegarem liczonym przez serwer, automatycznym zapisem każdej odpowiedzi, nawigacją po pytaniach, flagą „wrócę do tego”, powiększaniem zdjęć. Zapis odporny na chwilowy brak internetu: odpowiedzi czekają w przeglądarce i są wysyłane ponownie.
- Po upływie czasu test kończy się sam. Wynik i poprawne odpowiedzi są widoczne tylko wtedy, gdy komisja tak ustawi etap (na przykład w teście próbnym).

**Bank pytań (administrator)**
- Typy: jednokrotny wybór, wielokrotny wybór, prawda/fałsz, krótka odpowiedź tekstowa (kilka akceptowanych wariantów; wielkość liter i nadmiarowe spacje nie mają znaczenia).
- Zdjęcie w treści pytania i zdjęcia w odpowiedziach (na przykład „który zrzut ekranu pokazuje bezpieczne połączenie”). Zdjęcie można przeciągnąć, wybrać z dysku albo wkleić ze schowka (Ctrl+V). Duże zdjęcia są automatycznie zmniejszane, a ich obrót z telefonu poprawiany.
- Kategorie zgodne z zakresem konkursu, punkty, poziom trudności, wyjaśnienie dla uczestników, stan „szkic / gotowe / archiwum”.
- Podgląd pytania tak, jak zobaczy je drużyna, kopiowanie, import i eksport CSV (Excel), zestawienie trudności pytań po etapie.
- Poprawienie klucza po konkursie automatycznie przelicza wyniki.

**Etapy**
- Rodzaje: test próbny, I etap, finał (część testowa).
- Okno czasowe, czas na rozwiązanie, kod dostępu, kolejność pytań i odpowiedzi (losowa dla każdej drużyny), ocenianie częściowe pytań wielokrotnego wyboru, dostęp dla wszystkich drużyn albo tylko dla zakwalifikowanych.
- Wybór pytań ręcznie albo losowanie określonej liczby gotowych pytań z każdej kategorii.
- Zadania praktyczne finału z maksymalną liczbą punktów, wpisywane przez komisję.

**Komisja**
- Monitor na żywo: kto się zalogował, kto rozwiązuje, ile odpowiedzi, ile czasu zostało, ostrzeżenia (wyjście z karty, opuszczenie pełnego ekranu, kopiowanie, wklejanie, utrata sieci). Odświeża się co 5 sekund.
- Wyniki według regulaminu: najpierw punkty, przy remisie krótszy czas (co do sekundy). Linia odcięcia po 25. miejscu, oznaczenie remisów.
- Kwalifikacja do finału jednym przyciskiem, publikacja wyników (strona publiczna z nazwami szkół), eksport CSV.
- Wgląd w każde podejście: odpowiedzi, dziennik zdarzeń, ręczna korekta punktów, dodanie czasu, ponowne otwarcie lub zakończenie testu.
- Arkusz punktów za zadania praktyczne finału; suma test + zadania daje końcowy ranking.

**Drużyny i konta**
- Import drużyn z pliku CSV z formularza Google (kolumny dopasowywane automatycznie: szkoła, miejscowość, opiekun, e-mail, uczniowie).
- Generowanie haseł i kartki do wydruku dla opiekunów, eksport loginów i haseł do CSV.
- Konta personelu w dwóch rolach: administrator (wszystko) i komisja (monitor, wyniki, wgląd w podejścia, punkty za zadania).

## Wymagania serwera

- PHP 8.0 lub nowszy z rozszerzeniem `pdo_sqlite` albo `pdo_mysql` (zwykle są włączone), `mbstring`.
- Rozszerzenie `gd` jest zalecane (zmniejszanie i bezpieczne przetwarzanie zdjęć). Bez niego zdjęcia są zapisywane bez zmian.
- Apache z obsługą plików `.htaccess` (standard na hostingach). Dla nginx patrz niżej.
- HTTPS (certyfikat). Bez niego hasła drużyn idą otwartym tekstem.

Przy 140 drużynach naraz obciążenie jest małe: każda odpowiedź to jedno krótkie zapytanie. SQLite w trybie WAL spokojnie to obsłuży; MySQL warto wybrać, jeśli hosting go zapewnia i robi kopie zapasowe bazy.

## Instalacja

1. Skopiuj katalog `platforma/` na serwer, na przykład do `/konkurs/platforma/`.
2. Nadaj serwerowi WWW prawo zapisu do katalogów `data/` i `uploads/` (zwykle 755 lub 775, na niektórych hostingach 777).
3. Jeśli chcesz używać MySQL, skopiuj `config.sample.php` jako `config.php` i wpisz dane bazy z panelu hostingu. Bez `config.php` platforma sama utworzy bazę SQLite w `data/`.
4. Otwórz adres platformy w przeglądarce. Przy pierwszym uruchomieniu pojawi się formularz założenia konta administratora.
5. Zaloguj się, sprawdź kategorie pytań i dodaj konto dla każdego członka komisji (menu „Komisja”).

Tabele w bazie tworzą się same. Pliki `config.php`, katalog `data/` i `uploads/` nie trafiają do repozytorium.

## Przygotowanie edycji krok po kroku

1. **Pytania.** Dodaj pytania w „Banku pytań” albo zaimportuj je z CSV (wzór do pobrania na stronie importu). Oznacz gotowe pytania stanem „gotowe”.
2. **Etapy.** Utwórz test próbny (otwarty kilka dni przed konkursem, z pokazaniem wyniku), I etap (3.03.2027, 10:00–15:00, 30 minut, kod dostępu) i finał (10.03.2027, dostęp tylko dla zakwalifikowanych, zadania praktyczne). Przypisz pytania ręcznie albo wylosuj z kategorii.
3. **Drużyny.** Po zamknięciu rejestracji pobierz z formularza Google plik CSV i zaimportuj go w „Drużyny”, przycisk „Import z formularza”. Wygeneruj hasła i wyślij opiekunom kartki (PDF z przeglądarki) albo plik CSV.
4. **Próba.** Poproś drużyny o zalogowanie się do testu próbnego. W monitorze widać, kto już się zalogował.

## Dzień I etapu

- Przed 10:00 sprawdź w „Etapach”, czy I etap ma właściwe godziny i przypisane pytania. Kod dostępu przekaż opiekunom (e-mailem lub telefonicznie) tuż przed startem.
- W „Monitorze” obserwuj liczbę rozpoczętych i zakończonych testów oraz ostrzeżenia. Gdy drużyna zgłosi awarię komputera, wystarczy, że zaloguje się na innym: odpowiedzi są zapisane na serwerze, a zegar biegnie dalej.
- Jeśli awaria trwała dłużej, w podglądzie podejścia możesz dodać drużynie minuty albo ponownie otworzyć test.
- Testy, których drużyny nie zakończyły, zamykają się same z chwilą upływu czasu (najpóźniej o 15:00) i liczą się do wyników z zapisanymi odpowiedziami.

## Wyniki i kwalifikacja

- „Wyniki” pokazują ranking z linią odcięcia po 25. miejscu. Remis na granicy rozstrzyga krótszy czas rozwiązania.
- Przed publikacją przejrzyj „Trudność pytań” (przycisk na stronie wyników). Jeśli któreś pytanie okazało się błędne, popraw klucz albo przyznaj punkty ręcznie: wyniki przeliczą się same.
- Przycisk „Zakwalifikuj 25 najlepszych” zapisuje te drużyny na liście uczestników finału. „Opublikuj wyniki” udostępnia ranking na publicznej stronie wyników (4.03.2027, 10:00).

## Finał

- Część I to test na platformie w pracowni, pod nadzorem komisji, z kodem dostępu podanym na sali. Tylko zakwalifikowane drużyny widzą ten etap.
- Po przerwie komisja wpisuje punkty za zadania praktyczne („Wyniki” albo „Etapy”, przycisk „Zadania praktyczne”). Wyniki finału to suma testu i zadań.

## Dane przykładowe

Do pokazu i próby generalnej służy skrypt uruchamiany z wiersza poleceń (na pustej bazie, nigdy na prawdziwej):

```
php tools/demo.php                      pytania, etapy, 40 drużyn
php tools/demo.php --symulacja          dodatkowo rozwiązany I etap
php tools/demo.php --symulacja --dzis   I etap trwa dziś, kilka drużyn w trakcie
```

Konta: `admin` i `komisja` z hasłem `chipset-demo-2027`, drużyny `chipset001` do `chipset040` z hasłem `demo1234`. Kod I etapu to `CYBER27`, finału `FINAL7`. Drużyny i szkoły w danych przykładowych są zmyślone.

Lokalnie wystarczy wbudowany serwer PHP: `php -S 127.0.0.1:8080` w katalogu nadrzędnym i adres `http://127.0.0.1:8080/platforma/`.

## Bezpieczeństwo

- Hasła są przechowywane jako skróty (`password_hash`), formularze chronione tokenem CSRF, sesja w ciasteczku `HttpOnly` i `SameSite`.
- Logowanie blokuje się na 15 minut po 8 nieudanych próbach dla danego loginu (limit na adres IP jest wysoki, bo cała szkoła wychodzi zwykle z jednego adresu).
- Przeglądarka uruchamia tylko skrypty z platformy (nagłówek Content-Security-Policy), strony nie da się osadzić w ramce.
- Wgrywane pliki są sprawdzane jako obrazy i zapisywane pod losowymi nazwami; w `uploads/` serwer nie wykona żadnego skryptu.
- Katalogi `app/`, `data/`, `tools/` i plik `config.php` są niedostępne z przeglądarki.
- Ostrzeżenia w monitorze (wyjście z karty, wklejanie) są tylko sygnałem dla komisji. Platforma nie blokuje komputera ucznia; I etap odbywa się pod opieką nauczyciela, zgodnie z regulaminem.

### nginx

Jeśli serwer używa nginx zamiast Apache, dodaj do konfiguracji odpowiedniki plików `.htaccess`:

```
location ~ ^/konkurs/platforma/(app|data|tools)/ { deny all; }
location ~ ^/konkurs/platforma/(config\.php|config\.sample\.php|README\.md)$ { deny all; }
location ~ ^/konkurs/platforma/uploads/.*\.(php\d?|phtml|phar|html?|svg)$ { deny all; }
```

## Budowa

```
index.php              punkt wejścia, lista adresów i uprawnień
app/bootstrap.php      konfiguracja, połączenie z bazą, sesja
app/schema.php         tabele bazy danych (SQLite i MySQL)
app/lib.php            funkcje pomocnicze: baza, widoki, zdjęcia, CSV
app/scoring.php        ocenianie, stan etapów, ranking
app/routes/            obsługa stron: logowanie, drużyna, pytania, etapy, drużyny, wyniki
app/views/             szablony stron
assets/                wygląd (app.css), skrypty (app.js, test.js), fonty, ikona
tools/demo.php         dane przykładowe
```

Wygląd nawiązuje do nowej strony konkursu: zieleń płytki drukowanej, miedziane ścieżki i fonty Chakra Petch oraz Red Hat Text. Kolory są zebrane na początku `assets/app.css`.
