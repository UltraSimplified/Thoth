# Tasks

## 1. Tables, models and positions

- [x] 1.1 Create the migrations with `php artisan make:migration` (design 1):
    - `create_spreads_table`
    - `create_spread_cards_table`
    - `add_essence_to_cards_table`, a nullable string

    Each `user_id` is a foreign key with `cascadeOnDelete`. `started_at` is unique per `user_id`. `spread_cards` is unique on `(spread_id, position)` and on `(spread_id, card_id)`. Verify that `php artisan migrate`, then `php artisan migrate:rollback --step=3`, then `php artisan migrate` all run cleanly.

- [x] 1.2 Add the `CelticCrossPosition` int-backed enum at `app/CelticCrossPosition.php`, beside the other enums (design 3). Give it:
    - cases 1 to 10, with `label()`, `waiteName()` and `lens()`
    - `neighbours()`, which returns positions, plus `neighboursSignificator()` for positions 1 and 2

    Add `tests/Unit/CelticCrossPositionTest.php`. Verify that it checks the ten labels against the spec's list and both neighbour scenarios, and that it passes.

- [x] 1.3 Add the `Spread` and `SpreadCard` models with `BelongsToMember`:
    - **`Spread` casts:**
        - `question` and `reflection` as `encrypted`
        - `interpretation` as `encrypted:array`
        - `date` as a date
        - `started_at` and `completed_at` as datetimes
    - **`SpreadCard` casts:** `position` to `CelticCrossPosition`, and `rings_true` as a boolean
    - **Relations:**
        - on `Spread`: `significator`, and `cards` ordered by position
        - on `SpreadCard`: `spread` and `card`
    - **`Spread::onDate()`:** a query scope finding a day's spreads by `date`. A `Day` relation is not used, because its date cast binds as a date and time and never matches the stored date.
    - **Factories:** `SpreadFactory` with a `complete()` state that places ten distinct cards, and `SpreadCardFactory`

    Add both models to the `toUseTrait` list in `MemberArchitectureTest`. Extend `EncryptionAtRestTest` to cover a spread's question, reflection and interpretation. Verify that both tests pass.

- [x] 1.4 Update `spec.md` for the new data:
    - section 3: spreads as a concept apart from the daily reading, and the drafted meaning beside the attributions in 3.1
    - section 10: add the spread's question, reflection and interpretation to the encrypted fields

    Verify that `npm run check` passes.

## 2. Drafted card meanings

- [x] 2.1 Write an `essence` for each of the 78 cards in `database/seeders/data/deck.json` (design 4). Each is one or two lines in original wording, drafted from the card's own attributions:
    - pips: number, sephira, suit element, decan planet and sign, and title
    - courts: element of element
    - Majors: path, letter, and planet, sign or element

    Nothing is copied or closely paraphrased from the _Book of Thoth_, thothreadings.com or any other published interpretation. Verify that every card in the file has an `essence` of at most 255 characters.

- [x] 2.2 Make `DeckSeeder` write `essence`. Add a `DeckSeederTest` case that every one of the 78 cards has a non-empty essence. Verify that the test passes, and that `php artisan db:seed --class=DeckSeeder` fills the essences on the local database without changing any member's card notes. The existing "keeps members' card notes" test must still pass.
- [x] 2.3 Show the member all 78 drafted meanings as a table (card, attributions, essence), and apply their corrections to `deck.json`. Verify that the member has approved the wording, and that the `DeckSeederTest` cases still pass after the edits.

## 3. Interpretation

- [x] 3.1 Add `app/Services/ElementalDignity.php` (design 6):
    - It reads each card's `element` column and treats Fire–Water and Air–Earth as contrary, every other pairing as friendly.
    - It returns strengthened, weakened, mixed or none from a card and its neighbours.

    Add `tests/Unit/ElementalDignityTest.php`, covering:
    - each contrary pair, and the same element
    - a tie
    - a planetary Major on either side
    - the spec's "Weakened by water" and "Strengthened by air" scenarios

    Verify that it passes.

- [x] 3.2 Add the card-meaning source to `SpreadInterpreter` (design 5). It uses the member's note from `MemberDeck::note()`, cut to its first paragraph and then to 280 characters at a word boundary with an ellipsis; with no note, it uses `cards.essence`. Verify with tests in `tests/Feature/SpreadInterpreterTest.php`:
    - the member's own note is used
    - with no note, the drafted meaning is used
    - with two members, another member's note is never used
    - a long note is cut to its first paragraph and to the word limit
- [x] 3.3 Finish `SpreadInterpreter` (design 7). It returns:
    - `lines`: one per position, in order, each with the label, card, meaning, dignity and sentence
    - `summary`: it opens from the significator's meaning and names the leading suit or suits with their area of the day
    - the unusual-balance check: the constants `MANY_MAJORS = 6`, `NO_MAJORS = 0` and `STRONG_SUIT = 5`

    Extend `SpreadInterpreterTest` with the spec's scenarios:
    - one line per position
    - Cups lead, and a tie
    - six Majors, no Majors, five Swords, and an ordinary balance
    - a planetary Major saying nothing about dignity

    Add a test that recomputes the binomial tails, for ten cards from 78 with 22 Majors and 14 per suit, and asserts each constant's tail is under 0.05 and the next count's is not. Verify that it passes, and that no HTTP request is made (`Http::preventStrayRequests()`).

- [x] 3.4 Add the interpretation to `spec.md` as part of a new section 4.11, "Celtic Cross spreads", after 4.10 Export. Cover:
    - the ten positions and their meanings for the day
    - where a card's meaning comes from
    - the dignity rule
    - the summary and the unusual-balance counts with their chances

    Verify that `npm run check` passes.

## 4. Laying a spread

- [x] 4.1 Add `app/Services/SpreadWriter.php` (design 8) with `start`, `place`, `answer`, `reflect` and `delete`, each in a transaction. `start`:
    - reads today's main card
    - returns null, creating nothing, when there is none. The app has no exceptions folder, and a null return keeps the controller's redirect simple.
    - fixes `date`, `started_at` and the significator

    `place`:
    - creates or replaces the position's card
    - clears its `rings_true`
    - sets `completed_at` on the tenth card
    - builds or rebuilds the interpretation through `SpreadInterpreter`

    The flow tests in 4.4 verify it.

- [x] 4.2 Add the form requests:
    - **`StartSpreadRequest`:** `question` is nullable, a string, at most 255 characters.
    - **`PlaceSpreadCardRequest`:** `card_id` is required and must exist. It must not be the significator, and must not be in another position of the spread, with an error message for each.
    - **`AnswerSpreadCardRequest`:** `rings_true` is present and a nullable boolean. The spread must be complete and the position filled.
    - **`ReflectOnSpreadRequest`:** `reflection` is nullable, a string, at most 5,000 characters. The spread must be complete.

    The flow tests in 4.4 verify them.

- [x] 4.3 Add `SpreadController` and the seven routes in design 9, inside the `auth` group in `routes/web.php`:
    - Bind `{position}` to `CelticCrossPosition`.
    - When there is no daily card, `store` redirects to `today` with an `Inertia::flash` notice.
    - `destroy` redirects to the list.

    Regenerate Wayfinder with `php artisan wayfinder:generate`. Verify that:
    - `php artisan route:list --path=spreads` lists the seven routes
    - position 11 gives a 404
    - `spreads` is added to both datasets in `PlaceholderPagesTest`, and that test passes

- [x] 4.4 Add `tests/Feature/SpreadFlowTest.php`, covering every scenario in the spread-readings spec from "A spread starts from today's daily card" through "Deleting a spread":
    - starting a spread, a second one the same day, and the daily card changing afterwards
    - no daily card, and a note-only day
    - with and without a question
    - finishing after midnight, using `travelTo`
    - placing cards in order
    - refusing the significator and a duplicate
    - changing a card, which clears only its own answer
    - answers and the reflection refused until the spread is complete
    - clearing an answer
    - continuing an unfinished spread
    - deleting, which leaves the day and its reading unchanged

    Verify that it passes.

- [x] 4.5 Add the spread scenarios to `MemberIsolationTest`. Member B's list does not show A's spreads, and B gets a 404 opening, placing on, answering, reflecting on or deleting A's spread. Verify that it passes.
- [x] 4.6 Add `tests/Feature/SpreadExclusionTest.php` for "Spreads stay out of the daily record":
    - a card's draw counts are unchanged after it is placed in a spread
    - the statistics' suit counts are unchanged
    - a card that appeared only in spreads lists no appearances
    - the calendar and the Notes page show nothing from a spread

    Verify that it passes without any change to `DrawLoader`, `CardCatalog`, `CalendarController` or `NoteController`.

- [x] 4.7 Add the seven spread routes to `spec.md` section 7. Verify that `npm run check` passes.

## 5. Pages and navigation

- [x] 5.1 Add the Readings group to `resources/js/config/navigation.ts` (design 10):
    - `NavGroupId` gains `'readings'`
    - `navGroups` gains `{ id: 'readings', label: 'Readings' }` between Daily and Journal
    - add a Celtic Cross item with component `Spreads`, a lucide icon and `tabBar: false`

    Verify that `npm run types:check` passes, and in Chrome that the sidebar and icon rail show Readings between Daily and Journal, and that the More sheet lists Celtic Cross at a phone width.

- [x] 5.2 Add `resources/js/pages/Spreads.vue`:
    - the list, newest first, with date, question and significator, marking unfinished spreads
    - the empty state using `EmptyStatePanel`
    - a "New reading" form with an optional question, posting through Wayfinder

    The controller's `index` returns the list props. Verify with a `SpreadFlowTest` case that asserts the Inertia component and props for three spreads and for none, and in Chrome that starting a spread lands on its page.

- [x] 5.3 Add `resources/js/pages/SpreadShow.vue` (design 9):
    - **The layout:** cross and staff on a CSS grid, with the significator under positions 1 and 2. The lit first empty position is outlined in the accent colour. On phones, the cross sits above the staff.
    - **Picking:** `CardPicker`, with the significator and the placed cards as `unavailableIds`. Choosing a filled position opens the picker for it.
    - **Once complete:** the interpretation lines, each with "Rings true" and "Doesn't" buttons that save optimistically and can be cleared, then the summary and the reflection through `useForm`, with the "Not saved yet." hint.
    - **Around it:** a link to the day page, and inline delete confirmation as on Themes.

    Verify with a `SpreadFlowTest` case asserting the component and props for an unfinished and a complete spread, and in Chrome at desktop and phone widths by laying a full spread on a test member account and deleting it afterwards.

- [x] 5.4 Link spreads to their day:
    - `DayPage::props` adds `spreads` for the date: id, URL, question, significator name and whether it is complete.
    - `Today.vue` and `DayShow.vue` list them under the reading.
    - Today offers "Lay a Celtic Cross" once the daily card exists.
    - Today shows the flashed "log today's card first" notice above the morning form.

    Verify with `DayFlowTest` cases for both pages' `spreads` props and the flash after a refused start, and in Chrome that the notice and the links appear.

- [x] 5.5 Update the docs:
    - in `spec.md`, the screens in section 4.11, and Today's spread list and button in 4.6
    - remove "Celtic Cross" from the multi-card spreads idea in section 12, leaving three-card
    - add a "Celtic Cross" feature line to the README

    Verify that `npm run check` passes.

- [x] 5.6 Run `npx vp check --fix` on the changed Vue and TS files, then `npm run types:check` and `npm run build`. Verify that all three pass with no errors.

## 6. Backup version 2

- [x] 6.1 Change `BackupExporter` (design 11):
    - `VERSION = 2`
    - add `spreads` to `toArray()`, member-scoped and ordered by `started_at`, each with its date, started time, significator slug, question, reflection, and cards by position with slug and `rings_true`
    - leave the interpretation out

    Verify with a `BackupTest` case on the exported structure, and a `MemberIsolationTest` case that A's export holds none of B's spreads.

- [x] 6.2 Change `RestoreBackupRequest` to accept versions 1 and 2, with `spreads` optional. It validates dates, `started_at`, slugs, positions 1 to 10, distinct cards and no significator among the cards. Verify with `BackupTest` cases that a version 1 file still restores and that a spread with a duplicate card is refused.
- [x] 6.3 Change `BackupRestorer` to restore spreads. For each one, it:
    - deletes the member's spread with the same `started_at`
    - recreates the spread and its cards
    - sets `completed_at` when all ten are present
    - rebuilds the interpretation through `SpreadInterpreter`

    Verify with `BackupTest` cases for the round trip, restoring twice (each spread appears once), and an older backup leaving existing spreads unchanged.

- [x] 6.4 Update the docs for version 2:
    - `spec.md` 4.10: spreads in the JSON backup, with the interpretation rebuilt on restore
    - the README's "The app key and backups"

    Verify that `npm run check` passes.

## 7. Integration checks

- [x] 7.1 Run `vendor/bin/pint --dirty --format agent`, then the narrow tests for every file this change added or touched. Ask the member to run the full suite with `php artisan test --compact`, and verify that it passes.
- [x] 7.2 Walk through the whole flow in Chrome on a test member account:
    - log a daily card
    - start a spread with a question
    - place ten cards, changing one along the way
    - read the interpretation, then answer and clear answers
    - write a reflection
    - find the spread on Today and the day page
    - export, delete and restore it
    - check that the Stats page and that card's draw count are unchanged

    Verify that each step behaves as the specs say, with no console errors.

- [x] 7.3 Run `openspec validate add-celtic-cross-readings --strict` and `/opsx:verify`, and verify that both report no problems.

## Workflow follow-up

- Archive the change with `/opsx:archive` once the member has reviewed it, which moves the spread-readings and spread-interpretation specs into `openspec/specs/`.
- Run `php artisan db:seed --class=DeckSeeder` on any other install, to fill the drafted meanings.
