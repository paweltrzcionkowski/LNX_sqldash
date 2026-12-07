# LNX_sqlDash 📊 v.1.3.0
<img width="200" height="200" alt="favicon" src="https://github.com/user-attachments/assets/0a43c05c-c077-45a8-a82b-3bd27ba22dcc" />
 
**LNX_sqlDash** to lekka, webowa aplikacja do zarządzania bazami danych SQL, inspirowana phpMyAdminem. Stworzona po to, żeby ułatwić życie i pozwolić na zarządzanie tabelami z poziomu przeglądarki – szybko, sprawnie i bez konieczności klepania wszystkiego z palca w terminalu.
 
## 🆕 Co nowego w v.1.3.0
* **Boczny panel:** drzewo baz danych z tabelami, kolumnami (ze skróconymi typami), indeksami i widokami.
* **Struktura bazy:** kliknięcie bazy pokazuje jej tabele, kolumny i indeksy.
* **Nowa strona główna:** adres serwera, zalogowany użytkownik, typ i wersja serwera.
* **Nowe bazy i import:** tworzenie baz oraz import plików `.sql` i `.sql.gz`.
* **Bezpieczniejsza edycja:** poprawna obsługa kluczy złożonych i tabel bez klucza, ochrona formularzy przed CSRF.
 
## 🔥 Główne Funkcje
* **Wygodny Dashboard:** Szybki podgląd serwera, baz danych i struktury tabel.
* **Pełny CRUD:** Przeglądaj, dodawaj, edytuj i usuwaj rekordy za pomocą prostego interfejsu.
* **Konsola SQL:** Miejsce na Twoje własne, niestandardowe zapytania.
* **Podpowiedzi w konsoli SQL:** Nie musisz wpisywać całych poleceń!
* **Import:** Wczytywanie zrzutów `.sql` i `.sql.gz`.
* **Zero zamulania:** Lekki kod, który działa natychmiast – bez setek zbędnych skryptów w tle.
 
## 🛠️ Tech Stack
* **Backend:** PHP (PDO)
* **Frontend:** HTML, CSS, JavaScript, CodeMirror (z CDN)
* **Bazy danych:** MySQL / MariaDB
 
## 📋 Wymagania
* Serwer WWW z PHP 8 oraz rozszerzeniami `pdo_mysql` i `mbstring` (dla `.sql.gz` także `zlib`).
* Serwer MySQL lub MariaDB.
 
## 🚀 Jak tego użyć?
 
1. Pobierz kod projektu (kliknij zielony przycisk **Code** -> **Download ZIP**, następnie rozpakuj go).
2. Wrzuć pliki na swój serwer lokalny lub produkcyjny (np. do katalogu `/var/www/html` lub `htdocs`).
3. Odpal aplikację w przeglądarce – zostaniesz przekierowany na stronę logowania, gdzie podajesz adres serwera bazy danych, użytkownika i hasło.
4. Zarządzaj bazami jak człowiek. Przycisk **Wyloguj się** w bocznym panelu czyści cookie i wraca do logowania.
 
> ⚠️ **Uwaga:** dane logowania, w tym hasło, są przechowywane w cookie przeglądarki otwartym tekstem. Korzystaj z aplikacji lokalnie albo przez HTTPS i nie wystawiaj jej publicznie bez dodatkowego zabezpieczenia.
 
## 🗺️ Planowane prace
* [ ] Dodanie pomocnika AI
* [ ] Udostępnienie projektu jako pakietu dla systemów Linux (w package managerach)
