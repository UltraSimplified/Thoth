# Proposal

## Why

Thoth is built for one person. Every day, reading, theme, card note, setting and scan sits in shared tables or a public folder, with no owner. Other people are to be invited soon. Before anyone else can sign in, each person's readings have to be theirs alone and locked: private to them, and encrypted on disk.

This change lays that foundation and nothing more. Invitations, the admin page, the journal link and the Your deck page are later changes that build on it. For the existing owner, nothing in the app should look or behave differently, except that two single-user tools are no longer needed and go first: the nightly backup and the reading-list import.

## What Changes

- **Every personal record belongs to a member.** Days, readings, jumpers and clarifiers, themes, settings, card notes and scans each carry the member they belong to. Every query is limited to the signed-in member. A query with no member fails rather than returning everyone's data.
- **Preferences are per member.** Theme, date of birth, season definition, Tree placement and the journal-timezone reminder move from one shared set to one set per member.
- **Card notes and scan versions move off the shared cards table.** The 78 cards stay shared reference data. A member's note on a card, and which version of their scan to show, go in a per-member table. **BREAKING** for any code that reads `cards.personal_note` or `cards.image_version`.
- **Free text is encrypted at rest.** Event notes, outcomes, questions, interpretation notes, card notes, theme names and the date of birth are encrypted with the app key. Theme filtering uses a keyed hash. Calendar search filters decrypted text in PHP rather than with SQL `LIKE`.
- **Scans become private.** Each member's scans live in their own folder on a private `scans` disk, set in config. A route serves them only to their owner, with a long private cache. They no longer sit in the public storage folder. **BREAKING** for the public `storage/cards` URLs.
- **The existing data is kept.** Upgrading assigns every existing day, reading, theme, setting, note and scan to the existing account, encrypts the free text in place, moves the scans and marks that account as administrator.
- **Accounts gain an administrator flag.** The seeded owner is an administrator. Nothing uses the flag yet; the admin page is a later change.
- **Deleting a member removes all of their data.** Foreign keys cascade, and their scans folder goes with them. There is no button for this yet; the account-deletion screen comes with invitations.
- **Members' exports and restore cover only their own data.** The JSON backup and restore and the CSV exports on Settings stay.
- **Removed: the nightly backup.** `backup:nightly` and its 02:00 schedule go, and nothing else is scheduled. A whole-site copy is now the server's job: the database file and the scans folder, with the app key kept apart. **BREAKING** for anything expecting nightly `thoth-backup-*.json` files.
- **Removed: the reading-list import.** The Import page, its review screen, the reading-list parser, its card-name matching and its navigation item go. Members add readings by logging them, or by restoring a JSON backup. **BREAKING** for the `/import` routes.
- **`cards:import-images` takes a member** (`--member=<email>`, defaulting to the administrator). This command loads card scans and is unaffected by the import removal.

## Capabilities

### New Capabilities

- `member-privacy`: who owns each personal record, isolation between members, the fail-closed query rule, per-member preferences, exports and restore limited to the member, encryption at rest, and search and filtering over encrypted text.
- `member-accounts`: accounts as members, the administrator flag, keeping the existing owner's data on upgrade, and removing everything a member owns when the account is deleted.
- `card-scans`: per-member private scans, the route that serves them to their owner only, the configurable storage location, caching, and the card-back fallback.

### Modified Capabilities

None. `app-branding` and `theming` keep their requirements. The theme preference moves to the member, but the theming spec covers only how themes look. Neither the nightly backup nor the import has a main spec, so their removal needs no REMOVED deltas.

## Impact

- **Database:** new migrations add `user_id` to `days`, `readings`, `reading_cards`, `themes` and `settings`. They change unique keys to be per member (`days.date`, `themes.name` becomes `name_hash`, `settings.key`), widen `event_note` and `outcome_note` to text, add a `user_cards` table and `users.is_admin`, and drop `cards.personal_note` and `cards.image_version`. A data migration assigns and encrypts the existing rows.
- **Models:** `Day`, `Reading`, `ReadingCard`, `Theme`, `Setting` and the new `UserCard` gain a member scope and encrypted casts. `Card` loses its personal fields. `User` gains `is_admin`.
- **Services:**
    - `AppSettings`, `CardCatalog`, `CardImageStore`, `BackupExporter`, `BackupRestorer`, `DayWriter` and `DayPage` work for the current member.
    - A new `MemberDeck` service supplies the current member's notes and scan versions.
- **Controllers:** `CalendarController` (search and theme filter), `CardController` (note, upload and a new scan route) and `HandleInertiaRequests` (theme for guests).
- **Commands:** `cards:import-images` gains `--member`.
- **Removed:**
    - The nightly backup: `BackupNightly`, its schedule in `routes/console.php`, and `NightlyBackupTest`.
    - The import:
        - `ImportController`, `ReadingImporter`, `CardReferenceResolver`, `ReviewImportRequest` and `StoreImportRequest`
        - the three `/import` routes, `pages/Import.vue` and the navigation item
        - `ReadingImporterTest`, and the `imports` entry in `PlaceholderPagesTest`
    - Wayfinder's generated files are regenerated. `BackupExporter::toJson` stays for the Settings download.
- **Config:** a `scans` disk in `config/filesystems.php`.
- **Tests:**
    - Existing feature tests act as a member and use factories that set an owner.
    - New isolation tests check every page, export and restore with two members.
    - Architecture tests check that every personal model is scoped.
- **Frontend:** the Import page and its navigation item go. Otherwise there are no changes, and page props keep their shape.
- **Docs:**
    - README: features, commands, the cron note, scans, the app key and what to copy for a whole-site backup.
    - `spec.md`: sections 2, 4.2, 5, 10 and 11, with 4.9 removed.
- **Operations:**
    - The app key now protects reading data. It must be kept somewhere separate from any copy of the database, and losing it makes the encrypted fields unreadable.
    - The scheduler cron line is no longer needed.
- **Dependencies:** none added.
