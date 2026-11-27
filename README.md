# Art Gallery Web System

**CS 4485 · Team 42**

A PHP/MySQL application for browsing artwork, viewing artist profiles, managing collection records and importing information from locally saved WikiArt pages.

## Requirements

- XAMPP with Apache and MySQL/MariaDB.
- PHP 8.1 or later with mysqli, mbstring, DOM and libxml.
- A modern web browser.

## Installation and Startup

1. Copy the project into `/Applications/XAMPP/xamppfiles/htdocs/artwork`.
2. Start Apache and MySQL through XAMPP Manager or run:

   ```sh
   sudo /Applications/XAMPP/xamppfiles/xampp start
   ```

3. For a **fresh database only**, open [phpMyAdmin](http://localhost/phpmyadmin) and import these files in order:
   - `sql/art-small.sql`
   - `sql/users.sql`
   - `sql/task10-roles.sql`
4. Check `config.php`: the local defaults are host `127.0.0.1`, port `3306`, database `art`, username `root` and an empty password.
5. Open **http://localhost/artwork/art-login.php**.

**Existing installation:** keep the existing database when copying the project. `art-small.sql` resets the database and must not be imported just to start the website.

**Fresh subject setup:** initialize subject IDs once using the command-line utility `scripts/setup-subjects.php`. It preserves the original subject records and their painting associations.

The image directory `images/art/works/square-medium/` must be writable by the application for uploads and scraper image copies.

## Demonstration Accounts

| Role | Username | Password |
| --- | --- | --- |
| Administrator | `user1` | `pass1` |
| Client | `user2` | `pass2` |

These are seeded local coursework accounts. Administrator controls require the role setup above.

## Features

- Browse paintings with artist, title and year filters, sorting, title suggestions and a synchronized carousel.
- Search Artists, Galleries, Eras, Genres and Subjects by name as you type.
- View artwork details and artist profiles with available biographies, nationality, birth/death years, reference links and associated paintings.
- Navigate paginated results; deletion and cancellation preserve list filters, sorting and page position.
- Administrators can upload artwork, manage collection records and edit customer details, roles and account status.
- Protect referenced records from deletion and validate uploads, form inputs and permissions.
- Use authenticated sessions, CSRF protection, prepared queries and escaped output.

Artist names open profiles. Painting counts and the gallery Artist filter retain the existing **List by Artist** functionality. Portraits are omitted when unavailable.

## Offline WikiArt Scraping

The scraper uses only saved HTML and local images in `scripts/scraping/saved_pages/`; it makes no live WikiArt requests. Save complete artist/profile or all-works pages with their resources. Painting-detail pages can supplement descriptions.

`scripts/scraping/scraper.php` detects artists from saved source URLs and extracts **five valid paintings per artist**. It generates `scripts/scraping/output/results.json` and `import.sql`. Its `--import` option backs up the affected tables and imports into the configured database, reusing matching records and preserving existing nonempty metadata. Incomplete required inputs block import.

Preview extracted results at **http://localhost/artwork/scripts/scraping/preview.php**. The preview displays generated data; it does not run the scraper. Refresh the collection after importing. Artist profiles retrieve imported information from MySQL.

## Suggested Demonstration

1. Sign in and filter the collection by artist, title or year.
2. Open a painting, then select its artist name to view the artist profile.
3. Search for Le Pho or Tran Van Can on Artists; compare the profile link with the painting-count filter link.
4. As an administrator, demonstrate artwork editing and a protected deletion using temporary records.
5. Show the saved WikiArt inputs, extraction preview and import results, including duplicate prevention.

## Project Organization

| Location | Purpose |
| --- | --- |
| `art-*.php` | Authentication entry, collection and artwork operations |
| `artists.php`, `artist-*.php` | Artist browsing, profiles and management |
| Gallery, era, genre and subject pages | Related catalog browsing and management |
| `admin*.php`, `profile.php` | Administration and customer profiles |
| `includes/`, `assets/` | Shared helpers, styles and JavaScript |
| `images/`, `sql/` | Artwork images and database setup files |
| `scripts/` | Subject setup and offline scraping |

Stop Apache and MySQL through XAMPP Manager when finished.
