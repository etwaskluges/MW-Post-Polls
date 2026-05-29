# MW Beitragsumfragen für WordPress

Fügt Umfragen unter Beiträgen hinzu. Besucher können abstimmen und optional Rückmeldung geben. Ergebnisse und Feedback lassen sich im Dashboard auswerten.

## Screenshots

| Plugin-Aktivierung | Frage-Sets verwalten |
|---|---|
| ![Plugin in der WordPress-Pluginliste](Screenshots/MW-Beitragsumfragen-Plugininstall.png) | ![Backend: Frage-Sets erstellen und bearbeiten](Screenshots/MW-Beitragsumfragen-Editor.png) |

| Abstimmung im Frontend | Auswertung / Dashboard |
|---|---|
| ![Umfrage unter einem Beitrag](Screenshots/MW-Beitragsumfragen-Abstimmung.png) | ![Dashboard mit Abstimmungsergebnissen](Screenshots/MW-Beitragsumfragen.webp) |

## Funktionen

- **Frage-Sets** – Beliebig viele Umfragen mit eigener Frage und Antwortoptionen
- **Pro Beitrag wählbar** – Globaler Standard oder spezifisches Set pro Beitrag
- **Freitext-Rückmeldung** – Optionales Feedback-Feld (nur im Dashboard sichtbar, nicht öffentlich)
- **Link zu WordPress-Kommentaren** – Nach der Abstimmung optionaler Link zum öffentlichen Kommentarbereich
- **Ergebnis-Dashboard** – Auswertung aller Abstimmungen mit Paginierung
- **Reset-Funktion** – Abstimmungen pro Beitrag zurücksetzbar
- **Archivierung** – Bei geänderten Frage-Sets bleiben alte Ergebnisse als „Ehemals“ erhalten

## Installation

### Manuell

1. [Repository als ZIP herunterladen](https://github.com/USERNAME/beitragsumfragen/archive/refs/heads/main.zip) und entpacken
2. Ordner als `beitragsumfragen` in `wp-content/plugins/` hochladen
3. In WordPress unter **Plugins** → **Installierte Plugins** das Plugin aktivieren

### Via FTP

1. Ordner `beitragsumfragen` mit der Datei `beitragsumfragen.php` nach `wp-content/plugins/` kopieren
2. Plugin im Backend aktivieren

## Verwendung

### 1. Frage-Set anlegen

Im Menü **Umfragen** → **Frage-Sets**:

- **Bezeichnung (Intern)** – z.B. für die Übersicht im Backend
- **Frage (Frontend)** – Die sichtbare Umfrage-Frage
- **Antworten** – Kommagetrennt, z.B. `Gut, Mittel, Schlecht`
- **Optionen:**
  - *Freitext-Rückmeldung anzeigen* – Feedback-Feld (nur im Dashboard sichtbar)
  - *Link zur WordPress-Kommentarfunktion anzeigen* – Link nach der Abstimmung, Text anpassbar
  - *Als Globaler Standard* – Standard-Umfrage für alle Beiträge

### 2. Umfrage im Beitrag zuweisen

Beim Bearbeiten eines Beitrags in der Sidebar:

- **Globaler Standard** – Verwendet das als Standard markierte Set
- **Keine Umfrage** – Umfrage für diesen Beitrag ausschalten
- **Spezifisches Set** – Konkrete Umfrage auswählen

### 3. Auswertung

Unter **Umfragen** → **Auswertung / Dashboard**:

- Alle Beiträge mit Abstimmungen
- Verteilung der Stimmen in Prozent
- Rückmeldungen pro Beitrag
- **Alle Daten löschen** – Setzt die Abstimmung für einen Beitrag zurück

## Anforderungen

- WordPress 5.0 oder höher
- PHP 7.4 oder höher

## Autor

**Dennis Belozerkowez**  
[dennis101.de](https://dennis101.de)
