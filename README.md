# Thoth

[![tests](https://github.com/UltraSimplified/Thoth/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/UltraSimplified/Thoth/actions/workflows/tests.yml)
[![Licence: MIT](https://img.shields.io/github/license/UltraSimplified/Thoth)](LICENSE)
[![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![Inertia 3](https://img.shields.io/badge/Inertia-3-9553E9?logo=inertia&logoColor=white)](https://inertiajs.com/)
[![Vue 3](https://img.shields.io/badge/Vue-3.5-4FC08D?logo=vuedotjs&logoColor=white)](https://vuejs.org/)
[![TypeScript](https://img.shields.io/badge/TypeScript-5.9-3178C6?logo=typescript&logoColor=white)](https://www.typescriptlang.org/)
[![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![Tested with Pest](https://img.shields.io/badge/tested_with-Pest_5-F472B6)](https://pestphp.com/)
[![PHPStan level 7](https://img.shields.io/badge/PHPStan-level_7-2A5EA7)](https://phpstan.org/)

A personal log for a daily tarot draw from the Crowley Thoth deck. Each day records the card drawn, any jumpers and clarifiers, a question, an event to watch for and how the day played out, with a link to that day's 750words.com journal. Over time it becomes a record to analyse: suits, elements and astrology, how often each card comes up, where the draws fall on the Tree of Life, and the themes that recur across weeks, months, seasons and years.

It is a single-user web app built with Laravel and Vue through Inertia. An Android build through NativePHP is planned. The full specification is in [spec.md](spec.md).

## Features

- **The daily log.** Log the main card with its jumpers and clarifiers, the question, an event to observe and interpretation notes. In the evening, add the outcome, whether it resonated and theme tags, which you can rename, merge or delete on the Themes page. The morning fields lock seven days after the date; the evening fields stay open.
- **Cards.** All 78 cards with their Thoth attributions: Hebrew letter, planet, sign and decan, zodiac domain or quadrant, and Qabalistic world. Each card has your own note, a link to its reading on thothreadings.com, and every day it has appeared. A small disc counts how often you have drawn it in the role it is shown in.
- **Tree of Life.** Every card in its sephira or on its path, with jumpers and clarifiers shown faintly and your birth cards outlined. A text key names each highlighted element with its Hebrew name, and the card page explains each sephira and path. Choose Crowley's or the Golden Dawn's placement of The Emperor and The Star.
- **Birth cards.** From your date of birth: the birth Atu triad, the decan card, the Sun-sign Atu and the court card, marked wherever they appear.
- **Celtic Cross.** Now and then, lay a guided Celtic Cross for the day on top of the day's own card, entering each card from your deck as its position lights up. The app interprets it inside itself, from each position's meaning for the day, your own card notes or a drafted meaning, elemental dignities between neighbouring cards and any unusual balance of Majors or suits. Then say which cards rang true and write a paragraph. Spreads never count towards the statistics or draw counts.
- **Calendar.** A month grid with a small card on every day, and a list of days you can filter by date, suit, element, planet, sign, theme and resonance, or search. Hover a card to read the start of that day's interpretation notes.
- **The season.** A panel at the top of Today names the season under your chosen definition, with a line on it, how far into it you are and when the next one opens, beside a tapestry image of the season. Each season of each definition has a standard image, and you can upload your own in Settings.
- **The sky today.** A card on Today shows the Moon's phase and its meaning, the Sun's and Moon's signs, the next full and new moons, and the Thoth cards the Sun's place calls up.
- **Statistics.** Analyse any season, year, custom range or all time, with an option to include clarifiers and to compare against the period before. Each analysis sets your counts against what a random draw from the deck would give and says, in plain English, whether the difference is beyond chance. The first analysis, suits and the Major Arcana month by month, is in place.
- **Export and restore.** Export days and card notes as CSV, take a full JSON backup and restore from it.
- **Themes.** Light, Dark and Goblin, or follow the system.

## Stack

| Concern  | Choice                                                             |
| -------- | ------------------------------------------------------------------ |
| Backend  | Laravel 13 on PHP 8.5                                              |
| Frontend | Vue 3 with TypeScript through Inertia 3, routes typed by Wayfinder |
| Styling  | Tailwind CSS 4, with every colour a theme token                    |
| Charts   | ECharts 6 through vue-echarts, drawn as SVG                        |
| Database | SQLite                                                             |
| Quality  | Pest 5, Larastan at level 7, Pint, Vite+ for formatting and lint   |

## Getting started

You need PHP 8.5 with the GD extension (with WebP support, for card scans), Composer 2 and Node 22.

```bash
git clone https://github.com/UltraSimplified/Thoth.git thoth
cd thoth
composer setup
```

`composer setup` installs the dependencies, creates `.env`, generates the app key, runs the migrations and builds the frontend.

Before seeding, set the owner's name and email in `database/seeders/DatabaseSeeder.php`, and a password in `.env`:

```dotenv
SEED_OWNER_PASSWORD=choose-a-strong-password
```

Then seed the deck and the owner's account:

```bash
php artisan db:seed
```

Start the development processes, including the server and Vite, with:

```bash
composer run dev
```

With Laravel Herd the app is served at `https://thoth.test`, so you only need `npm run dev` for Vite.

Registration is closed for now: the seeded owner is the administrator and the only member. All dates follow `APP_TIMEZONE`, which defaults to `Europe/London`, and a day ends at local midnight.

## Card images

The repository has no card images. Each member scans their own deck, and their scans are private to them: they live in that member's own folder in `storage/app/private/scans` (or wherever `SCANS_ROOT` points), which git ignores, and only that member is ever shown them. To load a folder of scans for a member:

```bash
php artisan cards:import-images /path/to/scans --member=you@example.com
```

Without `--member`, the scans go to the administrator. Name each scan by its card, for example `The Aeon.jpg` or `seven-of-disks.png`. The command crops each scan to the card's shape and makes an 800px image and a 200px thumbnail in WebP. A member can also replace a single card's image by clicking it on its card page. Until a member has a scan of a card, it shows the card back. The images members upload for each season in Settings (a set for each season definition) are kept in the same folder, under `seasons/`.

## Commands

| Command                                 | What it does                                                                                                 |
| --------------------------------------- | ------------------------------------------------------------------------------------------------------------ |
| `php artisan cards:import-images {dir}` | Crops, resizes and stores scans of the cards for one member (`--member=email`, the administrator by default) |
| `php artisan cards:verify-links`        | Checks that each card's thothreadings.com page still resolves                                                |

## The app key and backups

Event notes, outcomes, questions, interpretation notes, card notes, theme names, dates of birth, and each Celtic Cross spread's question, paragraph and interpretation are encrypted in the database with the app key, `APP_KEY` in `.env`. Someone with the database file but not the key cannot read them, and if the key is lost, nobody can. So:

- Keep a copy of `APP_KEY` apart from any copy of the database, for example in a password manager.
- If the key ever has to change, put the old one in `APP_PREVIOUS_KEYS`, so existing notes still decrypt.

Thoth does not back itself up. Each member can download their own JSON backup from Settings and restore it there. The backup holds their days, readings, themes, card notes and Celtic Cross spreads; a spread's interpretation is rebuilt on restore. Backups made before spreads existed still restore. A backup of the whole site is the server's job, and needs two things: the database file and the scans folder (`storage/app/private/scans`, or wherever `SCANS_ROOT` points). If deploys go into release folders, as with Forge, Ploi or Envoyer, keep the database file in shared storage by pointing `DB_DATABASE` at it, or each deploy starts with an empty database.

## Checks

```bash
composer test         # Pint, PHPStan and the Pest suite
npm run check         # formatting and lint for the frontend
npm run types:check   # vue-tsc
composer ci:check     # everything the CI workflow runs
```

GitHub Actions runs `composer ci:check` on every push to `main` and on every pull request.

## Where things live

- `app/Services`: the domain, including the card catalogue, Tree of Life placement, birth cards, the zodiac and sky calculations, day saving, and export and restore.
- `app/Stats`: periods and seasons, draw loading, the expected-versus-observed test and the chi-square tail, and one class per analysis.
- `resources/js/pages` and `resources/js/components`: the Inertia pages and the Vue components they use.
- `resources/js/lib`: shared helpers, and the text for the Tree of Life and the sky card.
- `database/seeders/data/deck.json`: the 78 cards with their attributions and thothreadings.com links.

## Roadmap

1. **Core log.** Done.
2. **Statistics.** The period engine, previous-period comparison and the chi-square verdict are done, with the first analysis. Next come the major, minor and court split, elements, ranks and card frequency, then time patterns, astrology, the Tree heat map and birth cards, then the analyses that use tags, resonance and event notes, and finally jumpers.
3. **Mobile.** An Android build through NativePHP, syncing with the web app.
4. **Refinements.** Optional short excerpts from thothreadings.com.

## Licence

The code is released under the [MIT licence](LICENSE).

The Thoth deck artwork, painted by Lady Frieda Harris, is under copyright. No card images are included. Use scans of your own deck for personal use, and do not publish or redistribute them. Readings on thothreadings.com are linked to, never copied.
