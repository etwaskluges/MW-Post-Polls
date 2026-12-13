# MW Post Polls for WordPress

Add polls below WordPress posts. Visitors can vote and leave optional written feedback. Review votes and feedback in the WordPress dashboard.

## Screenshots

| Managing question sets | Voting below a post |
| --- | --- |
| ![WordPress editor for creating and editing poll question sets](Screenshots/MW-Beitragsumfragen-Editor.png) | ![A poll below a WordPress post](Screenshots/MW-Beitragsumfragen-Abstimmung.png) |

| Results dashboard |
| --- |
| ![Dashboard with poll results](Screenshots/MW-Beitragsumfragen.webp) |

## Features

- Create reusable question sets with their own questions and answer options.
- Use a site-wide default or select a specific question set for each post.
- Collect optional written feedback that is visible to administrators in the dashboard.
- Offer an optional link to the public WordPress comments after voting.
- Review poll results in a dashboard with pagination.
- Reset votes for individual posts.
- Keep previous results archived when a question set changes.

## Installation

1. [Download the repository ZIP](https://github.com/etwaskluges/MW-Post-Polls/archive/refs/heads/main.zip) and extract it.
2. Upload the extracted folder to `wp-content/plugins/beitragsumfragen/` by FTP or another file manager. The folder should contain `beitragsumfragen.php` directly.
3. In the WordPress dashboard, go to **Plugins → Installed Plugins** and activate the plugin.

## Usage

The plugin interface shown in the screenshots is in German. The labels below match what you see in WordPress.

### Create a question set

Open **Umfragen → Frage-Sets**.

- **Bezeichnung (Intern)** is the label shown in the dashboard.
- **Frage (Frontend)** is the question visitors see.
- **Antworten** are the comma-separated options, such as `Gut, Mittel, Schlecht`.
- **Freitext-Rückmeldung anzeigen** enables the optional feedback field.
- **Link zur WordPress-Kommentarfunktion anzeigen** adds a link to the public comments after voting. You can customize the link text.
- **Als Globaler Standard** makes the question set the site-wide default.

### Assign a poll to a post

In the post editor sidebar, choose **Globaler Standard** for the site-wide default, **Keine Umfrage** to disable the poll, or select a specific question set.

### Review results

Open **Umfragen → Auswertung / Dashboard** to see posts with votes, vote percentages, and feedback by post. The **Alle Daten löschen** action resets the poll data for that post.

## Requirements

- WordPress 5.0 or later
- PHP 7.4 or later

## Author

**Dennis Belozerkowez**  
[dennis101.de](https://dennis101.de)
