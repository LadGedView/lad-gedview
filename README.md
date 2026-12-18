# LaD GedView 5.0

**Life after Death — keep your family history alive, online, on any device.**

LaD GedView 5.0 is a modernized, self-hosted genealogy website: publish, browse and edit your family tree on your own hosting. It is based on **PhpGedView 4.3.0** and is free software under the **GNU General Public License, version 2**.

- Website, free full download and pricing: <https://technologism.net/lad/>
- Live demo (European royal families, about 3,000 people): <https://technologism.net/lad/demo/>
- World elites showcase (public, read-only historical reference tree from Wikidata): <https://technologism.net/lad/elites/>
- Support: [lad@technologism.net](mailto:lad@technologism.net)

Русская версия: [README.ru.md](README.ru.md)

![Radial family chart in the LaD Gold theme](docs/screenshots/01-radial-chart-lad-gold.png)

## Features

- **PHP 8.4 compatible** — runs on PHP 8.0–8.4 with MySQL/MariaDB on ordinary shared hosting (for example cPanel).
- **Responsive layout and PWA** — works on phones and tablets, touch-friendly charts, can be added to the home screen as an app.
- **Interactive radial family chart** (`charts.php`) — opens as the default start page; classic pedigree, descendancy, hourglass, fan and other charts are still there.
- **3 built-in themes**, switchable from the bar under the header: **LaD Gold** (dark with gold, default), **LaD Ivory** (light) and **Classic Light** (the original light look). Because the source code is open, you can also edit the CSS or add your own theme in `themes/`.
- **31 interface languages**, including right-to-left scripts (Arabic, Hebrew).
- **GEDCOM import and export** — bring a tree from other genealogy programs and export it again at any time.
- **Privacy for living people** — living people are hidden from visitors by default; you decide what guests, family members and editors can see.
- **Photo and media gallery**, person pages with facts, events, sources, notes and documents, printable PDF reports, maps and timelines.
- **"Find relatives"** — an optional, opt-in matching feature of the hosted **LAD Cloud** service: only deceased people (or people born more than 100 years ago) are compared, living people are never matched, and e-mail addresses are shared only after both owners accept.

## Screenshots

| World elites: Peter the Great | LaD Ivory (light) |
|---|---|
| ![World elites tree, Peter the Great](docs/screenshots/02-world-elites-peter-i.png) | ![Radial chart in LaD Ivory](docs/screenshots/03-theme-lad-ivory.png) |

| Classic Light | Welcome page |
|---|---|
| ![Radial chart in Classic Light](docs/screenshots/04-theme-classic-light.png) | ![Welcome page of the demo](docs/screenshots/05-welcome-page.png) |

| Person page | Phone layout |
|---|---|
| ![Person page of Queen Victoria in the demo](docs/screenshots/06-person-page.png) | ![Radial chart on a phone](docs/screenshots/07-mobile-radial-chart.png) |

The screenshots show the public demo and the World elites showcase. Portraits in the showcase come from Wikimedia Commons; historical relationships taken from open data should always be verified against documents.

## Installation

Requirements: PHP 8.0–8.4 with `pdo_mysql`, `mbstring` and `gd`; MySQL 5.7+ or MariaDB 10.3+; about 100 MB of disk space plus your media.

1. Create a MySQL database and a database user with all privileges on it.
2. Upload the files to your site folder. `config.php` and the folders `index/` and `media/` must be writable by PHP.
3. Open `install.php` in your browser and follow the steps (database, languages, administrator account).
4. Import your tree: **Admin → Manage GEDCOMs → Upload GEDCOM**.
5. Delete `install.php` when the installation is complete.

Detailed guides: [INSTALL.txt](INSTALL.txt) (English) and [INSTALL-ru.txt](INSTALL-ru.txt) (Russian).

Upgrading from PhpGedView 4.x: back up the database, `config.php`, `index/` and `media/`, then extract the new files over the old installation **without** replacing `config.php`, `index/` and `media/`.

## Download, license and services

LaD GedView is free software under the GNU GPL v2 (see [LICENSE](LICENSE) and [NOTICE.txt](NOTICE.txt)). Everyone who receives the program gets the complete source code and may use, study, modify and share it under the GPL.

What is offered on <https://technologism.net/lad/> is the ready-made package and services around it:

| Option | Price | What you get |
|---|---|---|
| Free trial | $0 | Full LaD GedView 5.0 package and 3 months of e-mail support. Nothing stops working afterwards; the trial is about support. |
| Single license | $99 one-time | Installer package, installation guide, 30 days of setup help by e-mail, full source code (GPL v2). |
| Support & Updates | $199 one-time, then $10/month or $100/year | Everything in Single license, help with installation and configuration, all updates and priority support. |
| LAD Cloud | $5/month | Your family tree hosted by us, no server or installation needed; opt-in "Find relatives". |

Payments go through PayPal (cards accepted through PayPal checkout).

## Credits and copyright

- PhpGedView 4.3.0 — Copyright (C) 2002–2016 PGV Development Team, the PhpGedView project (<http://www.phpgedview.net/>, <https://sourceforge.net/projects/phpgedview/>). Licensed under the GNU GPL version 2 or later. All original copyright notices are kept in the source files.
- LaD GedView 5.0 modifications — © 2026 LaDGedView. Licensed under the GNU GPL version 2 or later, like the original work.
- Third-party components bundled with PhpGedView (PEAR, SOAP, JavaScript libraries, fonts, themes) keep their own copyright notices and licences in their folders.
