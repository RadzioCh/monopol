# Monopol

Monopol to projekt przeglądarkowej gry planszowej dla wielu graczy. Gracze spotykają się w prywatnym pokoju, poruszają pionkami po autorskiej planszy, kupują nieruchomości i pobierają czynsz od rywali.

## Plan realizacji multiplayera

### Etap 1. Konta i logowanie

- Rejestracja konta przez nazwę gracza, adres e-mail i hasło.
- Logowanie i wylogowanie oraz bezpieczne przechowywanie haseł.
- Ochrona stron pokoju i gry dla zalogowanych osób.

### Etap 2. Lobby i tworzenie gry

#### Testowi gracze

| Login — adres e-mail | Nazwa gracza | Hasło |
|---|---|---|
| `gracz01@example.test` | Gracz01 | `BytomTest!01` |
| `gracz02@example.test` | Gracz02 | `BytomTest!02` |
| `gracz03@example.test` | Gracz03 | `BytomTest!03` |
| `gracz04@example.test` | Gracz04 | `BytomTest!04` |
| `gracz05@example.test` | Gracz05 | `BytomTest!05` |
| `gracz06@example.test` | Gracz06 | `BytomTest!06` |
| `gracz07@example.test` | Gracz07 | `BytomTest!07` |
| `gracz08@example.test` | Gracz08 | `BytomTest!08` |
| `gracz09@example.test` | Gracz09 | `BytomTest!09` |
| `gracz10@example.test` | Gracz10 | `BytomTest!10` |

- Po zalogowaniu gracz widzi lobby z opcją utworzenia nowej gry lub dołączenia do zaproszenia.
- Tworzący grę zostaje jej gospodarzem i otrzymuje unikalny link zaproszenia.
- Pokój ma status oczekiwania, listę uczestników i limit czterech graczy łącznie z gospodarzem.
- Gospodarz może rozpocząć grę, gdy dołączą co najmniej dwie osoby.

### Etap 3. Zapraszanie i dołączanie

- Gospodarz udostępnia link pozostałym graczom.
- Zaproszony gracz loguje się lub zakłada konto, a następnie dołącza do pokoju.
- Serwer sprawdza ważność zaproszenia, dostępność miejsca i to, czy gra już się rozpoczęła.
- Uczestnicy widzą aktualną listę graczy i informację o rozpoczęciu rozgrywki.

### Etap 4. Rozgrywka

- Serwer ustala kolejność graczy i przechowuje wspólny stan partii.
- Akcje są dostępne tylko dla gracza, którego jest tura.
- Rzut kostką, ruch pionka, zakup działki, płatność czynszu i koniec tury są sprawdzane i zapisywane przez serwer.
- Pozostali gracze widzą zmiany po odświeżeniu danych co 2–3 sekundy.
- Odświeżenie strony pozwala wrócić do bieżącej partii.

### Etap 5. Zakończenie i testy

- Pokazanie podsumowania po zakończeniu gry.
- Sprawdzenie partii dla 2–4 osób, błędnych zaproszeń, pełnego pokoju, odświeżenia strony i prób wykonania ruchu poza swoją turą.

## Pierwszy działający cel

Najpierw uruchamiamy konta i lobby, potem tworzenie pokoju oraz zaproszenie drugiego gracza. Następnie dodajemy pełną turę i zwiększamy limit do czterech osób.
## Jak będzie działać aplikacja

- **Symfony 7.4 i PHP 8.5** obsłużą pokoje, rzuty kostką i zasady gry. Serwer sprawdzi, kto może wykonać daną akcję, i zapisze jej wynik.
- **Twig i JavaScript** wyświetlą planszę i przyciski akcji. W pierwszej wersji przeglądarka będzie odpytywać serwer co 2–3 sekundy, żeby pokazać ruch drugiego gracza.
- **MySQL** zapisze pokoje, pozycje pionków, salda, właścicieli nieruchomości i przebieg tur.
- **Docker Compose** uruchamia środowisko lokalne. Apache udostępnia aplikację z katalogu `www/public`.

## Stan projektu

Działa rejestracja i logowanie, plansza, wyszukiwanie graczy oraz tworzenie gier dla maksymalnie czterech osób. Mistrz gry może zarządzać uczestnikami i rozpocząć grę. Po rozpoczęciu uczestnicy mogą wybierać własne kolory pionków.

Aby uruchomić obecną stronę, wykonaj z katalogu projektu:

```bash
docker compose up -d --build --no-deps web
```

Strona jest dostępna pod [http://127.0.0.1:8080/](http://127.0.0.1:8080/).

Przy pierwszym uruchomieniu skopiuj `.env.example` do `.env` i ustaw własne hasła do bazy. Lokalne pliki `.env` nie są przechowywane w repozytorium.
