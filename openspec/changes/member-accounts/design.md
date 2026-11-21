# Design

## Context

See proposal.md for why. What the code does today:

- **Personal tables have no owner.**
    - `days.date` is unique across the whole table, and so is `themes.name`.
    - `settings` is one key/value set shared by everyone, read through `AppSettings`.
    - `cards.personal_note` and `cards.image_version` sit on the shared deck rows.
- **About 22 queries across 12 classes read personal tables directly.** They are in DayWriter, DayPage, CalendarController, CardCatalog, CardController, NoteController, ImportController, DayController, Periods, DrawLoader, BackupExporter and BackupRestorer. Removing the import (decision 11) leaves 11 classes.
    - No route addresses a personal record by id. Days are found by date, and card notes and scans by card slug.
- **Text search uses SQL `LIKE`.** `CalendarController::filteredDays` searches `event_note`, `outcome_note`, `question` and `interpretation_notes` this way. Theme matching uses `LOWER(name) = ?`.
- **Scans are public.**
    - `CardImageStore` writes WebP files to the public disk at `cards/{slug}.webp` and `cards/thumbs/{slug}.webp`.
    - `Card::imageUrl()` checks that the file exists and returns a public `/storage` URL versioned by `image_version`.
- **The nightly backup writes plain text.** `backup:nightly` writes the whole-site JSON export, unencrypted, to `storage/app/private/backups`. It is the only scheduled task.
- **The Import page:**
    - `ImportController` (with `ReviewImportRequest` and `StoreImportRequest`) parses a pasted reading list through `ReadingImporter`, which matches card names with `CardReferenceResolver`.
    - It checks which dates already hold readings, then saves through `DayWriter::saveMorning`.
    - `CardReferenceResolver` is used by nothing else.
- **Tests:**
    - Feature tests use `RefreshDatabase` and usually `actingAs($this->user)`.
    - Some tests call services directly without a signed-in user.
    - Nothing is bound as a singleton.
- **Database:** SQLite, hosted on the owner's own server.

## Goals / Non-Goals

**Goals:**

- Make it impossible to forget isolation. A query that isn't limited to a member fails rather than leaking.
- Keep the page props the same, so the frontend doesn't change.
- Upgrade the existing install in place, with a test that proves the data survives.

**Non-Goals:**

- Invitations, registration, password reset, the privacy note, the admin page and the account-deletion screen (change 4). This change only makes sure deletion cascades.
- The journal link (change 2), the Your deck page and the text card face (change 3), and phone capture.
- **Time zone per member.** Every member's day still ends at midnight in `APP_TIMEZONE` (Europe/London). This needs its own change before inviting anyone outside the UK.
- Rotating the app key. Laravel's `APP_PREVIOUS_KEYS` already lets old values decrypt, but re-encrypting under a new key is a later command.
- The mobile sync API, and moving to ULIDs.
- **Whole-site backups.** These are the server's job: a copy of the database file and the scans folder. Thoth only offers each member their own JSON backup and restore.

## Decisions

### 1. One database, with `user_id` on every personal table

`days`, `readings`, `reading_cards`, `themes`, `settings` and the new `user_cards` each get a `user_id` foreign key to `users` with `cascadeOnDelete`. `readings` and `reading_cards` already belong to a member through their day. They carry `user_id` as well, so that the draw-count and statistics queries, which group `readings` and `reading_cards` by card, can be limited without joining to `days`. The `day_theme` pivot has no model. It joins two tables that are each limited to the member, so it gets no column.

- _Rejected: one SQLite file per member._ It isolates by construction, but means switching connections per request, migrating many files, and adding up across files for the admin counts.
- _Rejected: limiting `readings` through `whereHas('day')`._ It means a join on every count, and a second way of limiting that is easy to get wrong.

### 2. A global scope that fails closed

A trait, `App\Models\Concerns\BelongsToMember`, does three things:

- It registers `App\Models\Scopes\MemberScope`, which adds `where {table}.user_id = auth()->id()`.
- It fills `user_id` from `auth()->id()` when a model is created without one.
- It defines a `user()` relation.

When `auth()->id()` is null, the scope throws a `LogicException` ("No member is selected…") instead of applying no limit. Code that acts for a member without a request, such as `cards:import-images`, calls `Auth::setUser($member)` first. Code that genuinely spans members calls `withoutGlobalScope(MemberScope::class)` explicitly. In this change that is only the factories and the upgrade test, plus the migrations, which use the query builder.

Route model binding goes through the same scope. Personal records are only found by date or by card slug, and always through the scope, so no URL can name another member's record.

- _Rejected: a `whereBelongsTo($user)` at each of the 22 call sites, or a policy per route._ Each new query would have to remember it. The fail-closed scope turns a forgotten limit into an error.
- _Rejected: a scope that applies no limit when no one is signed in_ (the usual multi-tenant pattern). That is exactly how data leaks from console commands and from new code.

### 3. Preferences stay as key/value rows, one set per member

`settings` gets `user_id`, and its unique key becomes `(user_id, key)`. `Setting.value` is cast `encrypted`, so the date of birth and every other value are encrypted the same way. `AppSettings` keeps its API. `HandleInertiaRequests` reads the theme only when `$request->user()` is set, and shares `system` for guests.

- _Rejected: columns on `users`._ Change 2 adds journal settings, and key/value rows let it do that without a migration.

### 4. A `user_cards` table, with a per-request `MemberDeck` service

`user_cards` has these columns:

- `id`
- `user_id`, with cascade on delete
- `card_id`, with cascade on delete
- `personal_note`, text, cast `encrypted`
- `scan_token`, a nullable string
- timestamps

It is unique on `(user_id, card_id)`, and the model is `UserCard`, scoped by `BelongsToMember`.

`App\Services\MemberDeck` loads the member's `user_cards` rows in one query, at most 78, and keeps them per member id, so a reused instance can't serve one member another's rows. It answers:

- the note for a card
- the scan token for a card
- the image and thumbnail URLs

It also saves a note and records a new scan. `Card::imageUrl()` and `Card::thumbnailUrl()` hand off to it, and `CardResource` reads `personalNote` from it, so every caller keeps working without eager loading.

- _Rejected: a `memberCard` relation eager-loaded at each call site._ The calendar grid and list, the catalogue and the card picker would each need the right `with()`, or the page makes 78 extra queries.
- _Rejected: checking whether the file exists on every URL._ The token being null already means "no scan", so the 78 checks per page that `Card::imageUrl()` makes today are gone.

### 5. `scan_token` replaces `image_version`

Each stored scan gets a new ULID. Its URL is `/cards/{slug}/scan/{size}?v={token}`. A per-card counter (1, 2, 3…) would repeat across members. With two members signed in one after the other in the same browser, a private browser cache could then show member B the image it cached for member A at the same URL. A ULID per upload makes every member's every upload a unique URL. The member's id is never in the URL.

### 6. Scans on a private `scans` disk, served by an authorized route

`config/filesystems.php` gains a `scans` disk: the local driver, with a root of `env('SCANS_ROOT', storage_path('app/private/scans'))` and no `serve`. Files go at `{user_id}/{slug}.webp` and `{user_id}/thumbs/{slug}.webp`.

`GET /cards/{card}/scan/{size}` (`cards.scan`, with `size` either `full` or `thumb`) sits inside the `auth` group. It looks up the member's token through `MemberDeck`, returns 404 when the token is null or the file is missing, and otherwise returns the disk's response with `Cache-Control: private, max-age=31536000, immutable`. When a member's account is deleted, a `deleting` hook on `User` removes their scans folder.

- _Rejected: signed temporary URLs_, using the local disk's `serve` option or `temporaryUrl`. They expire, which defeats long caching, and anyone holding the link can open them.
- _Deferred: nginx `X-Accel-Redirect`_, to hand file serving to nginx after Laravel checks access. It's only worth it if PHP-served images ever show up as slow.

### 7. Laravel's `encrypted` cast for free text

These fields are cast `encrypted`:

- `Day.event_note` and `Day.outcome_note`
- `Reading.question` and `Reading.interpretation_notes`
- `UserCard.personal_note`
- `Theme.name`
- `Setting.value`

The cast uses `Crypt::encryptString`: AES-256 with a MAC, under the app key. `event_note` and `outcome_note` grow from `string(255)` to `text`, because the ciphertext is far longer than the text it holds. The 255-character limit on what a member types stays in the form requests. Card choices, dates and resonance stay in plain columns, so statistics still run in SQL.

- _Rejected: SQLCipher, which encrypts the whole file._ It needs a custom PHP build on the server.
- _Rejected: keys per member derived from their password_ (level 3). A forgotten password would lose the data, and the owner chose level 2.

### 8. Themes found by a keyed hash

`themes.name_hash` holds `hash_hmac('sha256', user_id."\n".mb_strtolower(Str::squish($name)), $indexKey)`. `$indexKey` is derived from the app key, as `hash_hmac('sha256', 'thoth.theme-name-index', $appKey, true)`. The unique key becomes `(user_id, name_hash)`.

- `Theme::findOrCreateByName` and the calendar's theme filter match on the hash.
- Theme lists are decrypted and sorted in PHP, ignoring case.
- The member id is part of the hash, so two members with the same tag store different hashes, and the database doesn't show which members share tags.

The function lives in one place, `Theme::nameHash()`, and is used by both the model and the data migration.

### 9. Search filters decrypted text in PHP

Without `q`, the calendar list keeps its SQL `simplePaginate`. With `q`, it runs the other filters in SQL (dates, card, resonance, theme), loads the member's matching days with their readings, and keeps those where `mb_stripos` finds the term in any of the four decrypted fields. It then pages the result with a `Paginator`, giving the same `prev_page_url`/`next_page_url` shape. Five years of daily readings is about 1,800 rows, which is comfortably in-memory work.

- _Rejected: hashed indexes of each word._ They leak word frequency, need tokenising and stemming, and still can't match part of a word.

### 10. The upgrade runs as three migrations, and a test proves it

Each migration reads and writes through the query builder only, so it doesn't depend on how the models change later.

1. **`add_member_columns`.** It first checks a precondition: if any day, theme, setting, card note or scan exists (a scan being a card whose `image_version` is above 0), there must be exactly one user. Otherwise it throws, naming the problem, before changing anything. It then:
    - adds `users.is_admin` (default false)
    - adds a nullable `user_id` foreign key to the five tables
    - adds a nullable `themes.name_hash`
    - creates `user_cards`
2. **`assign_existing_data_to_owner`.** Within a transaction, it:
    - sets `user_id` to the owner's id everywhere, and `is_admin = true`
    - encrypts the free-text columns in place with `Crypt::encryptString`
    - encrypts theme names and fills `name_hash`
    - copies each card's note, and each card with a scan, into `user_cards`, giving every scan a fresh ULID token
    - moves, not copies, `public:cards/**` to `scans:{owner}/**`

    Its `down()` deliberately does nothing. Rolling back means restoring the copies taken before the upgrade (see the migration plan).

3. **`enforce_member_columns`.** It:
    - makes `user_id` not null
    - swaps the unique keys to `(user_id, date)`, `(user_id, name_hash)` and `(user_id, key)`
    - widens the two note columns to text
    - adds `(user_id, card_id)` indexes on `readings` and `reading_cards`
    - drops `cards.personal_note` and `cards.image_version`

    On SQLite, Laravel rebuilds each table to do this.

`MemberUpgradeTest` does the following, against faked `public` and `scans` disks:

- rolls back the three migrations
- inserts rows in the old shape with `DB::table`, and puts files on the faked public disk
- migrates again
- checks ownership, that the stored values are ciphertext, that the models read them back as plain text, that the scan files are on the scans disk with their tokens, and that the JSON export is the same as before the upgrade

### 11. Remove the nightly backup and the Import page first

Neither is needed now there will be several members. Removing them before the member work starts means two fewer things to make member-aware: the importer's duplicate-date check and day writes, and a nightly job that would need either a member context or an explicit opt-out of the scope.

- **The nightly backup.** `BackupNightly`, its `Schedule::command` line in `routes/console.php` and `NightlyBackupTest` go. With nothing else scheduled, the server no longer needs the scheduler cron line.
- **The import.** These go:
    - `ImportController`, `ReadingImporter`, `CardReferenceResolver`, `ReviewImportRequest` and `StoreImportRequest`
    - the `imports`, `imports.review` and `imports.store` routes
    - `pages/Import.vue` and its entry in `config/navigation.ts`
    - `ReadingImporterTest`, and the `imports` entry in `PlaceholderPagesTest`

    Wayfinder's generated `actions` and `routes` files are regenerated.

- **What stays.** `BackupExporter` (including `toJson`, used by the Settings download), `BackupRestorer`, the CSV exports and `cards:import-images`, which loads card scans rather than readings.

The 14 old `thoth-backup-*.json` files already on disk are left for the operator to delete (see the migration plan).

- _Rejected: keeping the import for new members to bring in their history._ It parses one person's own reading-list format. A JSON restore covers moving data in.

### 12. The administrator flag

`users.is_admin` is a boolean cast. `UserFactory` gains an `admin()` state, `DatabaseSeeder` creates the owner as an administrator, and nothing reads the flag yet. `cards:import-images --member=<email>` defaults to the first administrator, and errors if `--member` doesn't match any account.

### 13. Factories and tests

- **Factories:**
    - `DayFactory`, `ThemeFactory`, `SettingFactory` and `UserCardFactory` default `user_id` to the signed-in member, or to a new user when nobody is signed in.
    - `ReadingFactory` takes `user_id` from its day, and `ReadingCardFactory` from its reading.
    - Factory queries that look up a parent's owner use `withoutGlobalScope`.
- **Existing tests** that call services directly sign in a member first.
- **`MemberIsolationTest`** gives two members readings on the same dates, with the same cards, overlapping themes, notes and scans. It then checks, for each member, every page, export, restore and write against the spec scenarios.
- **Architecture tests:**
    - A Pest arch test checks that the six personal models use `BelongsToMember`.
    - A schema test lists every table that has a `user_id` column, and fails if a table's model doesn't use the trait.

## Risks / Trade-offs

- **[Losing the app key makes every note unreadable for good]** → Store `APP_KEY` in a password manager, apart from any copy of the database. The README says so, and the migration plan includes it as a step. Keep `APP_PREVIOUS_KEYS` if the key is ever changed.
- **[No automatic whole-site backup]** Once the nightly backup is gone, Thoth keeps no copy of itself. → The README says what a server backup must include (the database file and the scans folder) and that the app key is kept apart. Members can still download their own JSON backup at any time.
- **[Plain-text copies outlive the upgrade]** The 14 old `thoth-backup-*.json` files, the JSON downloaded before the upgrade, and the copy of the database taken beforehand all hold plain text. → The migration plan deletes them once the upgrade is checked. The old public scans folder is moved, not copied.
- **[A query written with `DB::table` skips the scope]** → Personal tables are only read through models. Reviewing new code includes searching for `DB::table` outside migrations. The schema test catches a new personal table without a scoped model.
- **[Search gets slower as a member's history grows]** → It only grows with one member's own days, about 365 a year. If a member's search ever goes over about 200 ms, cache their decrypted search text for the request, or limit search to a date range.
- **[Rebuilding SQLite tables during the upgrade]** → The upgrade test runs the real migrations against data in the old shape. Before deploying, copy the database file.
- **[Serving every image through PHP]** → The first visit to the Cards page costs 78 small requests. After that the browser serves them from its cache until a scan changes. Use `X-Accel-Redirect` if this ever matters.
- **[Fail-closed errors can surprise in places like tinker, queues and new commands]** → The exception says what to do (sign in a member, or remove the scope explicitly). For now that's acceptable, because nothing runs on a queue.

## Migration Plan

1. Commit the outstanding work, and build this change on its own branch.
2. Before upgrading the live install:
    - download a JSON backup from Settings
    - copy `database/database.sqlite`
    - copy `storage/app/public/cards`
3. Deploy, then run `php artisan migrate`.
4. Check the upgrade:
    - download a new JSON backup and compare it with the earlier one; the content should be identical
    - spot-check Today, a day page, a calendar search, a theme filter, a card with a scan, the Stats page and the Settings preferences
5. Store `APP_KEY` in a password manager.
6. Once you're satisfied, delete the plain-text copies:
    - the old `storage/app/private/backups/thoth-backup-*.json` files
    - the JSON downloaded in step 2
    - the database copy from step 2
7. Remove the scheduler cron line from the server, since nothing is scheduled any more. Make sure the server's own backup covers the database file and the scans folder.

**Rollback:** check out the previous commit, put back the database copy and scans folder from step 2, and redeploy. The data migration's `down()` does nothing by design.

## Open Questions

- Whether to show members in the app that their notes are encrypted. Change 4's privacy note covers it, and nothing here depends on the answer.
