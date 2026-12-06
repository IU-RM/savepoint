# Savepoint

Savepoint ist ein deutschsprachiges Webforum für Nintendo, PlayStation, Xbox, PC und Retro-Gaming. Es entstand für Aufgabe 1.1 im IU-Kurs **Einstieg in die Web-Programmierung (DLBITPEWP01-01)**. Die Startseite zeigt alle Forenbereiche und bis zu acht Diskussionen nach letzter Aktivität.

## Funktionen und Rollen

| Rolle | Was möglich ist |
| --- | --- |
| Gast | Themen und Antworten lesen oder ein Konto erstellen. |
| Mitglied | Themen starten, antworten und eigene Themen und Beiträge bearbeiten oder löschen. |
| Admin | Zusätzlich Themen und Beiträge anderer Mitglieder bearbeiten oder löschen. |

Antworten auf einen bestimmten Beitrag zeigen einen kurzen Auszug daraus. Wird der Bezugsbeitrag gelöscht, bleibt die Antwort mit dem Hinweis „Bezugsbeitrag gelöscht“ sichtbar. Änderungen des Admins an fremden Inhalten erhalten den Vermerk „Vom Admin moderiert“.

## Technik und Aufbau

| Bereich | Technik |
| --- | --- |
| Oberfläche | HTML5 und CSS3 für Desktop und Smartphone |
| Anwendung | PHP 8.x |
| Datenbank | SQLite über PDO mit `pdo_sqlite` |
| Lokaler Betrieb | Apache in XAMPP |

Apache nimmt die Browseranfrage entgegen. PHP verarbeitet sie, liest oder speichert die Daten über PDO und liefert die HTML-Seite zurück. SQLite bündelt die Daten in einer Datei außerhalb von `htdocs`. Das hält die Einrichtung für den lokalen Test überschaubar.

```mermaid
erDiagram
    users ||--o{ topics : eröffnet
    users ||--o{ posts : verfasst
    categories ||--o{ topics : enthält
    topics ||--o{ posts : enthält
    posts o|--o{ posts : "ist Bezug für"
```

PHP prüft beim Speichern die Eingaben, den Formular-Token und die Rechte. Passwörter werden als Hash gespeichert. PDO übergibt Formularwerte getrennt vom SQL-Befehl. In Beiträgen werden eingegebene HTML-Zeichen als Text ausgegeben.

## Start mit XAMPP

Benötigt werden XAMPP mit Apache und PHP 8.x sowie die aktivierte Erweiterung `pdo_sqlite`. Nach dem Entpacken kommt der Projektordner als `Savepoint` nach `C:\xampp\htdocs\`. Bei einem GitHub-Download heißt der entpackte Ordner meist `savepoint-main`.

Die Datenbank wird über die Windows-Eingabeaufforderung eingerichtet.

```bat
cd /d C:\xampp\htdocs\Savepoint
C:\xampp\php\php.exe app\setup.php
```

Bei einer frischen Installation legt das Setup fünf Kategorien, 15 fiktive Themen und Beispielantworten an. Das zufällig erzeugte Passwort für den Test-Admin `admin@example.invalid` erscheint einmalig in der Eingabeaufforderung. Sobald Apache im XAMPP Control Panel läuft, ist das Forum unter `http://localhost/Savepoint/` erreichbar.

Für einen Test der Mitgliedsrolle eignet sich ein Konto mit einer fiktiven Adresse wie `spieltest@example.invalid`. Bei einer abweichenden XAMPP-Installation sind die Pfade in den Befehlen entsprechend anzupassen.

## Projektstruktur

| Datei oder Ordner | Inhalt |
| --- | --- |
| `forum.php`, `thema.php` | Kategorien, Themenlisten und Themenansicht mit Antworten |
| `app/` | Datenbankzugriff, gemeinsame PHP-Funktionen, Setup und Beispieldaten |
| `assets/` | Stylesheet, Symbole und Schriftdatei |
| `tests/pruefen.php` | Sicherheitscheck und Messung der Antwortzeiten |

## Tests

Die beiden Befehle werden im Projektordner ausgeführt. Jeder Lauf startet einen eigenen lokalen PHP-Testserver und verwendet eine temporäre Datenbank.

```bat
C:\xampp\php\php.exe tests\pruefen.php sicherheit
C:\xampp\php\php.exe tests\pruefen.php leistung
```

Bei meinem Sicherheitscheck unter Windows mit XAMPP waren alle sechs Prüfungen erfolgreich. Dazu gehörten die Rollenrechte, der Formularschutz und die Bearbeitungsvermerke. Ein separater Testlauf verglich die HTML-Antwortzeiten mit 15 und 515 Themen. Beim größeren Bestand lagen mindestens 95 Prozent der Anfragen pro getesteter Ansicht innerhalb von 4,23 ms. Der Messwert bezieht sich auf den lokalen Testserver.
