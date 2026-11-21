# Tasks

## 1. Remove the nightly backup and the Import page

- [ ] 1.1 Remove the Import page (design 11):
    - `ImportController`, `ReadingImporter`, `CardReferenceResolver`, `ReviewImportRequest` and `StoreImportRequest`
    - the `imports`, `imports.review` and `imports.store` routes
    - `pages/Import.vue` and its entry in `resources/js/config/navigation.ts`
    - `ReadingImporterTest`, and the `imports` entries in `PlaceholderPagesTest`

    Then regenerate Wayfinder with `php artisan wayfinder:generate`. Verify that:
    - `php artisan route:list --path=import` lists no routes
    - a search of `app`, `resources/js` and `tests` finds no reference to the removed classes
    - `php artisan test --compact` and `npm run types:check` pass

- [ ] 1.2 Remove the nightly backup: `BackupNightly`, its `Schedule::command` line in `routes/console.php`, and `NightlyBackupTest`. Keep `BackupExporter::toJson`, because the Settings download uses it. Verify that:
    - `php artisan schedule:list` shows no scheduled tasks
    - `php artisan list` has no `backup:nightly`
    - `php artisan test --compact` passes
- [ ] 1.3 Update the docs for both removals:
    - In `spec.md`:
        - remove section 4.9, and renumber 4.10 and 4.11 along with their references in sections 9 and 11
        - take the import review out of 4.2's list of places that show draw counts
        - remove the nightly backup line from section 10 and the importer from section 11
    - In the README:
        - "Import, export and backup" becomes export and restore
        - remove the `backup:nightly` row and the cron paragraph
        - remove the importer and nightly backup from "Where things live"

    Verify that `npm run check` passes and that neither file still mentions `backup:nightly` or the reading-list importer.

## 2. Accounts and member columns

- [ ] 2.1 Create the `add_member_columns` migration (design 10.1):
    - Check the precondition first: if any day, theme, setting, card note or scan exists, there must be exactly one user, or the migration throws naming the problem.
    - Add `users.is_admin` (boolean, default false).
    - Add a nullable `user_id` foreign key, with `cascadeOnDelete`, to `days`, `readings`, `reading_cards`, `themes` and `settings`.
    - Add a nullable `themes.name_hash`.
    - Create `user_cards` (`user_id`, `card_id`, `personal_note` text, `scan_token` nullable string, timestamps, unique on `(user_id, card_id)`).

    Verify that `php artisan test --compact` still passes with the new nullable columns.

- [ ] 2.2 Add the `is_admin` boolean cast and `@property` to `User`, an `admin()` state to `UserFactory`, and have `DatabaseSeeder` create the owner as an administrator. Verify with `DatabaseSeederTest`: the seeded owner is an administrator, and a factory user is not.
- [ ] 2.3 Add `Theme::nameHash(int $userId, string $name)` (design 8): an HMAC over the member id and the lower-cased, squished name, with a key derived from the app key. Verify with unit tests:
    - `" Money "` and `"money"` hash the same for one member.
    - Two members' hashes for the same name differ.
    - The hash changes when the app key changes.

## 3. The member scope

- [ ] 3.1 Create `App\Models\Scopes\MemberScope` (with `php artisan make:scope`) and the `App\Models\Concerns\BelongsToMember` trait (design 2). The trait limits queries to `auth()->id()`, throws a `LogicException` when no member is set, fills `user_id` on create, and defines a `user()` relation. Verify with `MemberScopeTest`:
    - A query with no member throws.
    - A query with a member returns only that member's rows.
    - A record created while signed in gets the member's `user_id`.
- [ ] 3.2 Apply `BelongsToMember` to `Day`, `Reading`, `ReadingCard`, `Theme` and `Setting`, with `user_id` in each `@property` block. Verify that `vendor/bin/phpstan` passes.
- [ ] 3.3 Update the factories (design 13):
    - `DayFactory`, `ThemeFactory` and `SettingFactory` default `user_id` to the signed-in member, or to a new user.
    - `ReadingFactory` takes `user_id` from its day, and `ReadingCardFactory` from its reading, reading the parent with `withoutGlobalScope`.

    Verify that a factory-made reading has the same `user_id` as its day.

- [ ] 3.4 Make `HandleInertiaRequests` share the `system` theme without reading settings when nobody is signed in. Verify with a test: a guest's login page renders with `theme` set to `system`, and does not throw.
- [ ] 3.5 Sign in a member (`actingAs` or `Auth::setUser`) in every existing test that reads personal data outside an HTTP request, for example `PeriodsTest`, `BirthCardsTest`, `CardDrawCountTest`, `SkyTest` and `BackupTest`. Verify that `php artisan test --compact` passes in full.
- [ ] 3.6 Update `spec.md` sections 2 and 10, from "Single user" to members who each own their data, with the fail-closed rule. Verify that `npm run check` passes.

## 4. Card notes and scans per member

- [ ] 4.1 Create the `UserCard` model (with `BelongsToMember`, belonging to `Card`) and `UserCardFactory`. Verify with a test that a member's `UserCard` rows are invisible to another member.
- [ ] 4.2 Create the `App\Services\MemberDeck` service (design 4). It loads the member's `user_cards` once, keeps them per member id, and provides the note, the scan token, the image and thumbnail URLs, saving a note and recording a scan. Verify with tests:
    - Two members in one test process each get their own notes and tokens from the same container.
    - A card with no token gives the card-back URL.
- [ ] 4.3 Point `Card::imageUrl()`, `Card::thumbnailUrl()` and `CardResource.personalNote` at `MemberDeck`. Remove `personal_note` from `Card`'s fillable list and docblock, and remove the file-exists check. Verify that `CardTest` and `CalendarTest` pass, and that the Cards page makes a fixed number of queries whatever the number of cards, checked with a query-count assertion.
- [ ] 4.4 Add the `scans` disk to `config/filesystems.php` (local driver, root `env('SCANS_ROOT', storage_path('app/private/scans'))`, no `serve`), and `SCANS_ROOT` to `.env.example`. Verify with `php artisan config:show filesystems.disks.scans`.
- [ ] 4.5 Change `CardImageStore::storeScan` to write `{user_id}/{slug}.webp` and `{user_id}/thumbs/{slug}.webp` on the `scans` disk and record a new ULID token through `MemberDeck`. Change `CardController::updateNote` to save through `MemberDeck`. Verify with the updated `CardImageUploadTest` (using a faked `scans` disk): an upload writes both files under the member's folder, changes the token, and leaves another member's image alone.
- [ ] 4.6 Add `GET /cards/{card}/scan/{size}` (`cards.scan`, with `size` either `full` or `thumb`, inside the `auth` group) as `CardController::scan`. It returns the member's file with `Cache-Control: private, max-age=31536000, immutable`, or 404 when the member has no token or the file is missing. Verify with tests for each scenario under the card-scans requirements "Scans are served only to their owner" and "Card back when there is no scan".
- [ ] 4.7 Add `--member=<email>` to `cards:import-images`, defaulting to the first administrator and failing on an unknown email. Have it call `Auth::setUser()` before importing. Verify with `CardCommandsTest`: a named member's import changes only their images, an unknown email stops with an error, and no option means the administrator.
- [ ] 4.8 Add a `deleting` hook on `User` that removes the member's folder from the `scans` disk. Verify with a test that deleting a member removes their scan files and keeps another member's.
- [ ] 4.9 Change `BackupExporter` and `BackupRestorer` to read and write card notes through `MemberDeck`. Verify with `BackupTest` tests for both scenarios under the member-privacy requirement "Members export and restore only their own data".
- [ ] 4.10 Update the README's Card images section and Commands table (private per-member scans, `--member`, `storage:link` no longer needed for cards), and `spec.md` sections 4.2 and 5. Verify that `npm run check` passes.

## 5. Encryption and search

- [ ] 5.1 Add `encrypted` casts:
    - `Day.event_note` and `Day.outcome_note`
    - `Reading.question` and `Reading.interpretation_notes`
    - `UserCard.personal_note`
    - `Theme.name`
    - `Setting.value`

    Verify with `EncryptionAtRestTest`: the raw `DB::table` values are not the plain text and decrypt to it, and the models read back the exact text saved.

- [ ] 5.2 Have `Theme` fill `name_hash` on save. Have `Theme::findOrCreateByName` and the calendar theme filter match on `Theme::nameHash()`. Verify with tests for the "Filtering by theme in a different case" and "Reusing a theme in a different case" scenarios.
- [ ] 5.3 Sort theme lists in PHP, ignoring case: `DayPage::themeNames` and the calendar's `options.themes`. Verify with a test for the "Theme list order" scenario.
- [ ] 5.4 Change `CalendarController::filteredDays` and `listProps` so that with `q`, the other filters run in SQL, the decrypted fields are matched with `mb_stripos`, and the results are paged with a `Paginator` that keeps the `prev_page_url`/`next_page_url` shape. Without `q`, keep `simplePaginate`. Verify with tests for "Searching encrypted notes", for paging through more than one page of matches, and for an unchanged search with no term.
- [ ] 5.5 Add a short "The app key and backups" section to the README:
    - the app key decrypts every note, so keep a copy apart from any copy of the database, and use `APP_PREVIOUS_KEYS` if it ever changes
    - a whole-site backup is the server's job, and must cover the database file and the scans folder
    - with deploys into release folders, the database file goes in shared storage
    - members download their own JSON backup from Settings

    Note encryption at rest in `spec.md` section 10. Verify that `npm run check` passes.

## 6. Upgrading the existing install

- [ ] 6.1 Create the `assign_existing_data_to_owner` migration, with a timestamp between the other two (design 10.2). It assigns `user_id` and `is_admin`, encrypts the free-text columns and theme names and fills `name_hash`, copies card notes and scans into `user_cards` with new ULID tokens, and moves `public:cards/**` to `scans:{owner}/**`. It uses only the query builder, and its `down()` deliberately does nothing. Verify with task 6.3.
- [ ] 6.2 Create the `enforce_member_columns` migration (design 10.3):
    - make `user_id` not null
    - set the unique keys to `(user_id, date)`, `(user_id, name_hash)` and `(user_id, key)`
    - widen `event_note` and `outcome_note` to text
    - add `(user_id, card_id)` indexes on `readings` and `reading_cards`
    - drop `cards.personal_note` and `cards.image_version`

    Verify that `php artisan migrate:fresh` and the full test suite pass.

- [ ] 6.3 Write `MemberUpgradeTest` (design 10), against faked `public` and `scans` disks. It rolls back the three migrations, inserts data in the old shape, and migrates again. Verify each scenario under the member-accounts requirement "Upgrading keeps the existing owner's data":
    - ownership and the administrator flag
    - ciphertext in the stored columns and plain text through the models
    - the scans moved with their tokens
    - a JSON export identical to the old content
    - the precondition stopping with no change when there is data but zero or two users

## 7. Isolation across the whole app

- [ ] 7.1 Write `MemberIsolationTest`. Two members each get readings on the same dates, with the same cards, overlapping themes, card notes and scans. Then check each scenario under the member-privacy requirements "Members see only their own records", "Members cannot change other members' records" and "Members export and restore only their own data" across:
    - Today, day show, day edit and update, and the evening update
    - the calendar grid, list, search and theme filter
    - the Cards index and card page (counts, appearances, note)
    - Notes, Stats, Settings and birth cards
    - exports and restore
- [ ] 7.2 Add architecture tests:
    - A Pest arch test checks that `Day`, `Reading`, `ReadingCard`, `Theme`, `Setting` and `UserCard` use `BelongsToMember`.
    - A schema test lists every table with a `user_id` column and fails unless its model uses the trait.

    Verify that both pass, and that the schema test fails when the trait is removed from one model.

- [ ] 7.3 Write a deletion test for the member-accounts requirement "Deleting a member removes everything they own". Verify that after deleting member B, none of B's rows in any personal table, nor B's scan folder, remain, and all of A's rows, A's scans and the 78 cards do.

## 8. Final checks

- [ ] 8.1 Rehearse the upgrade on a copy of the real data, in a separate copy of the project (a Herd workspace or a git worktree), never on the live files:
    - copy the database file and `storage/app/public/cards` into the copy
    - take the JSON export on the old code
    - check out this change and run `php artisan migrate`
    - take the JSON export again as user 1, and compare the two, ignoring key order

    Verify that they hold the same days, readings, jumpers, clarifiers, themes and card notes, and that every scan has moved. This needs the owner's go-ahead, because it reads their real data.

- [ ] 8.2 Run `composer ci:check`, and verify that formatting, lint, types, Pint, PHPStan and the full Pest suite all pass.
- [ ] 8.3 With the owner signed in to the browser pane on the upgraded copy, check that Today, a day page, a calendar search, a theme filter, a card with a scan and the Stats page look the same as before. Verify with screenshots.

## Workflow follow-up

- Commit the change and deploy it following design.md's Migration Plan, including deleting the plain-text copies, removing the scheduler cron line and storing `APP_KEY` apart.
- Archive the change with `/opsx:archive` once it's reviewed.
- The next change is `journal-link`.
