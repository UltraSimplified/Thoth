# Design

## Context

See proposal.md for why. What the code does today, as far as this change touches it:

- **One reading per day.**
    - `Day` has one `Reading` (the main card), and `reading_cards` holds its jumpers and clarifiers with a `kind` and `position`.
    - Every daily view reads these tables: `DrawLoader` (statistics), `CardCatalog` (draw counts and card appearances), `CalendarController`, `NoteController` and `DayPage`.
- **Personal data is member-scoped and encrypted.**
    - Personal models use `BelongsToMember`, whose global scope fails closed without a member.
    - Free text uses Laravel's `encrypted` cast.
    - Route model binding goes through the scope, so another member's record is a 404. `ThemeController` relies on this.
- **Cards are shared reference data,** seeded from `database/seeders/data/deck.json` by `DeckSeeder` with `updateOrCreate` by slug. Each card has its attributions:
    - pips: suit, element, sephira, planet, sign and decan
    - courts: element and sub-element
    - Majors: Hebrew letter and path. Zodiacal and elemental Majors have an `element`; the seven planetary Majors have none.

    There is no meaning text.

- **A member's card note** is read through `MemberDeck::note()`. It is up to 5,000 characters.
- **The card picker** (`CardPicker.vue`) takes `unavailableIds`, which it shows but won't let be chosen again.
- **Backup and restore.**
    - The JSON backup is version 1, holding `days` and `card_notes`.
    - `RestoreBackupRequest` accepts only version 1.
    - Restore writes days through `DayWriter`, which deletes a day left empty.
- **Inertia** is v3, so `Inertia::flash()` is available for one-time notices.

## Goals / Non-Goals

**Goals:**

- Keep spreads out of every daily view by construction, not by remembering to filter.
- An interpretation that is the same each time for the same cards and notes, built with no network, and kept as shown so the taps refer to the text the member read.
- Store the interpretation in a structure, so a later change can add a model-written pass on top without changing the data underneath.

**Non-Goals:**

- Using the daily reading's question or interpretation notes in the spread's interpretation. The summary opens from the significator's meaning only.
- Editing the drafted meanings in the app. The member's own card note already overrides them.
- Tallies of rings-true answers, and statistics across spreads.
- A layout for any spread other than the Celtic Cross. The model leaves room for one: `spreads.kind`.

## Decisions

### 1. Their own tables, linked to the day by date

- **`spreads`:**
    - `id` and `user_id` (cascading)
    - `kind` (`celtic_cross`)
    - `date`, and `started_at` (a datetime, unique per member)
    - `significator_card_id`
    - `question`, `reflection` and `interpretation` (encrypted, nullable)
    - `completed_at` (nullable) and timestamps
- **`spread_cards`:**
    - `id` and `user_id`
    - `spread_id` (cascading)
    - `position` (1 to 10) and `card_id`
    - `rings_true` (a nullable boolean) and timestamps
    - Uniques on `(spread_id, position)` and `(spread_id, card_id)`
- **No foreign key to `days`.** A spread finds its day by `date`, and the day page finds its spreads the same way. Restore can delete an empty day, and the daily reading can be removed, and neither should touch a spread. The significator is copied as a card id at the start, which is what the spec asks for.

Rejected alternatives:

- _Reusing `readings` and `reading_cards` with a new `kind`._ Every daily query would need an exclusion, which is easy to miss in a new query. And `Day` has one `Reading`.
- _A JSON column of ten cards on `spreads`._ The uniques and the later per-card tallies are much simpler as rows.

### 2. The date and significator are fixed when the spread is started

`POST /spreads` takes only an optional question. It reads today's `Day` and its reading. If there is no main card, it redirects to Today with an `Inertia::flash` notice, and the Today page shows it above the morning form. Otherwise it creates the spread with `date` set to today, `started_at` set to now, and the significator set to today's main card.

Every later write addresses the spread by id. So a spread finished after midnight keeps its date, with no extra rule needed. There is no date input, which is how back-dating is ruled out.

### 3. Positions are an int-backed enum

`CelticCrossPosition` has cases 1 to 10. Each has:

- `label()`: the name for the day, such as "What helps or hinders it"
- `waiteName()`: "Crosses"
- `lens()`: the phrase used in its interpretation line
- `neighbours()`: as in the spec, with the significator as a separate flag on positions 1 and 2

Routes bind `{position}` to the enum, so an out-of-range position is a 404.

- _Rejected: a positions table._ The text is fixed, versioned with the code, and nobody edits it in the app.

### 4. Drafted meanings live in `deck.json` as `essence`

A new nullable `cards.essence` string holds one or two lines per card. It is written once, in original wording, and drafted from attributions the deck already holds:

- **Pips:** the number's sephira, the suit's element, the decan's planet in sign, and Crowley's title. Five of Wands is Geburah, Fire, Saturn in Leo, "Strife".
- **Courts:** element of element. The Prince of Cups is Air of Water.
- **Majors:** the path, the Hebrew letter and the planet, sign or element.

`DeckSeeder` writes it like the other fields, so re-seeding fills existing installs. A test checks that all 78 cards have one.

- _Rejected: composing meanings at run time from keyword tables._ For pips it reads mechanically, and the Majors need hand-written lines anyway. Writing all 78 once, reviewed, gives better text for the same effort.
- _Rejected: excerpts from thothreadings.com, the Book of Thoth or other published interpretations._ `spec.md` section 8 keeps thothreadings link-out only, and the others are under copyright.

### 5. A card's meaning: the first paragraph of the member's note, else the essence

`MemberDeck::note()` supplies the member's note, which is never another member's because `MemberDeck` is member-scoped. A note can run to 5,000 characters, so the interpretation uses its first paragraph, cut to 280 characters at a word boundary with an ellipsis. With no note, it uses `cards.essence`.

### 6. Elemental dignity

`ElementalDignity` gives each card the element in its `element` column. The deck already holds the right one for every card:

- the suit's element for pips and courts. A court's sub-element is not used: the Prince of Cups counts as Water.
- the sign's or element's element for the zodiacal and elemental Majors. The Lovers counts as Air.
- none for the seven planetary Majors

A pair is contrary (it weakens) when it is Fire with Water or Air with Earth. Any other pair of elements, including the same element, is friendly (it strengthens). This is the Golden Dawn rule as Book T states it. Pairings with a card that has no element are skipped. The outcome is decided by counting: more friendly pairings means strengthened, more contrary means weakened, a tie means mixed, and nothing counted means no note.

- _Rejected: a three-way rule with Fire–Earth and Air–Water as neutral._ Some modern readers use it, but it adds a state the member hasn't asked for. The two-way rule is the one described during exploration.

### 7. `SpreadInterpreter` builds a structure, kept encrypted on the spread

`SpreadInterpreter` is a pure function of the significator, the ten placed cards and their meanings. It returns:

- `lines`: for each position, the position, its label, the card, the meaning, the dignity and the sentence
- `summary`: an opening from the significator, the leading suit or suits with their area of the day, and any unusual balance

The structure is stored as JSON with an encrypted array cast on `spreads.interpretation`, and the page renders it.

- **Thresholds.** They are kept as constants: six or more Majors, no Majors, or five or more of one suit. These are the counts that chance gives less than one time in twenty. With 22 of 78 cards Major, the chances are 3.5% and 3.6%. With 14 of 78 in a suit, five or more is 2.1%. A test recomputes the binomial tails, so the constants can't drift from "under 5%".
- **When it is rebuilt.** It is built when the tenth card is placed, and rebuilt only when a card in a complete spread is changed.

Rejected alternatives:

- _Building on every view._ It would rewrite past readings whenever a card note changes, and the taps would then refer to text the member never saw.
- _Storing only plain text._ The page needs the lines separately, to put a rings-true control on each.

### 8. `SpreadWriter` holds the writes

`SpreadWriter` holds the writes, as `DayWriter` and `ThemeWriter` do:

- `start(?string $question)`
- `place(Spread, CelticCrossPosition, Card)`, which places or changes a card. It clears that position's `rings_true`, sets `completed_at` on the tenth card, and builds or rebuilds the interpretation.
- `answer(Spread, CelticCrossPosition, ?bool)`
- `reflect(Spread, ?string)`
- `delete(Spread)`

Form requests do the checks:

- the card exists
- the card is not the significator
- the card is not in another position of the spread
- answers and the reflection are only accepted on a complete spread

### 9. Routes and pages

| Method | Path                                            | Does                                             |
| ------ | ----------------------------------------------- | ------------------------------------------------ |
| GET    | `/spreads`                                      | The list (`Spreads.vue`)                         |
| POST   | `/spreads`                                      | Start a spread, then go to it                    |
| GET    | `/spreads/{spread}`                             | The spread (`SpreadShow.vue`)                    |
| PUT    | `/spreads/{spread}/positions/{position}`        | Place or change a card                           |
| PATCH  | `/spreads/{spread}/positions/{position}/answer` | Set or clear rings-true                          |
| PATCH  | `/spreads/{spread}/reflection`                  | Save the paragraph                               |
| DELETE | `/spreads/{spread}`                             | Delete it, with inline confirmation as on Themes |

`SpreadShow.vue`:

- **The layout.** The cross and staff are drawn with CSS grid, with the significator under positions 1 and 2. The lit position is outlined in the accent colour. On phones, the cross sits above the staff.
- **Picking.** The picker sits below the layout. Its `unavailableIds` are the significator and the placed cards.
- **Changing a card.** Choosing a filled position opens the picker for it.
- **When complete.** The interpretation lines show with a "Rings true / Doesn't" pair on each. Answers save at once, with Inertia's optimistic update. The paragraph saves through `useForm`, with the same "Not saved yet." hint as the evening form.

### 10. Navigation and day links

- **Navigation.**
    - `navGroups` gains `{ id: 'readings', label: 'Readings' }` between `daily` and `journal`.
    - Celtic Cross goes into `navigation` with component `Spreads`, a lucide icon, and `tabBar: false`, so phones find it in the More sheet.
- **Day links.**
    - `DayPage::props` adds `spreads` for the date: id, URL, question, significator name and whether it is complete.
    - `Today.vue` and `DayShow.vue` list them under the reading.
    - Today also offers "Lay a Celtic Cross" once the daily card exists.

### 11. Backup version 2

- **Export.** `BackupExporter::VERSION` becomes 2 and adds `spreads`. Each entry holds:
    - `date`, `started_at` and `significator` (a slug)
    - `question` and `reflection`
    - `cards`: `position`, `card` (a slug) and `rings_true` for each

    The interpretation is not exported.

- **Restore.**
    - `RestoreBackupRequest` accepts versions 1 and 2, with `spreads` optional. It checks slugs, positions 1 to 10, and that no card appears twice or as the significator.
    - `BackupRestorer` deletes any of the member's spreads with the same `started_at`, recreates the spread, and rebuilds its interpretation through `SpreadInterpreter`.
    - The backup doesn't hold when a spread was finished, so a restored spread with all ten cards is complete from its `started_at`.
    - Card notes are restored before spreads, so a rebuilt interpretation uses the notes the backup brought back.

## Risks / Trade-offs

- [The drafted meanings could be wrong for the Thoth system, or echo published text] → They are drafted from the deck's own attributions in original wording. The member reviews all 78 before the change is archived, and their own card notes override any they disagree with.
- [Template sentences read mechanically] → This is accepted for the first version. The stored structure lets a later change add a model-written pass without new data.
- [A restored spread's interpretation uses today's card notes, not those at the time] → Accepted and stated in the spec. The taps and paragraph come back exactly.
- [Unfinished spreads build up in the list] → The list marks them, and they can be continued or deleted.
- [A version 2 backup cannot be restored by an older build] → Thoth runs as one deployment, and backups are restored into the current version.
- [The first paragraph of a long card note may end mid-thought] → The cut is at a word, with an ellipsis, and the full note is one tap away on the card.

## Migration Plan

1. Deploy the migrations: `spreads`, `spread_cards` and `cards.essence`.
2. Run `php artisan db:seed --class=DeckSeeder` to fill `essence` on the existing cards. It updates by slug and changes nothing else.
3. **Rollback:** roll back the migrations, which drops both tables and the column. Spreads made in the meantime are lost unless a version 2 backup is kept, and that backup restores only once the change is deployed again.

## Open Questions

- The exact wording of the ten position lenses and the 78 drafted meanings. These are written during implementation and reviewed by the member. Changing them doesn't change the specs or the tasks.
