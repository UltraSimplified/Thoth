# Proposal

## Why

The daily log records one card a day so that, over months, the statistics can show what keeps coming up. Some days call for a fuller look than one card gives, and a ten-card spread laid by choice would distort those statistics if it counted towards them. `spec.md` already lists multi-card spreads, including the Celtic Cross, as a future idea.

This change adds a guided Celtic Cross for the day, done now and then, kept apart from the daily statistics. It is laid on the day's own card and ends with a short interpretation. The app builds that interpretation itself from standard position meanings, a drafted meaning for each card and the member's own card notes. After reading it, the member says which cards rang true and writes a paragraph. That starts a record that can later show which card meanings need rewriting.

## What Changes

- **A new Readings section** sits in the navigation between Daily and Journal. Its one item, Celtic Cross, lists past spreads newest first and offers "New reading".
- **A spread is for today, and starts from today's daily card.**
    - The day's main card is the significator: the member takes it out of the physical deck before shuffling. The spread keeps the card it was laid on, even if the daily card is later changed.
    - With no daily card logged yet, "New reading" sends the member to Today to log it first.
    - A spread takes an optional question.
- **Cards are entered one at a time from the physical deck.**
    - The ten positions follow Waite's order, each framed for the day: the heart of the day, what helps or hinders it, the best it can reach, what drives it underneath, what is passing, what is coming, how you meet it, the people and setting around you, hopes and fears, and how it resolves.
    - Each position is lit in turn and filled from the card picker, which leaves out the significator and the cards already placed.
    - A placed card can be changed.
- **An interpretation is built inside the app when the tenth card is placed.**
    - There is one line per position. It combines the position's meaning with the card's meaning, and notes whether its neighbours strengthen or weaken it by element (elemental dignities, the Thoth alternative to reversals).
    - A card's meaning is the member's own card note when they have written one. Otherwise it is a meaning drafted for that card.
    - A short summary opens from the significator and describes where the day's weight falls by suit. It also says when the number of Major Arcana, or of one suit, is unusual for ten cards drawn by chance.
    - No external service is called.
- **Each card gains a drafted meaning.** This is a one- or two-line essence, written in original wording from the card's attributions (number, suit, decan, rank, path), and seeded with the deck as shared reference data.
- **The member reflects straight after reading.** They tap each card "rings true" or "doesn't" and write one paragraph. The taps are stored so they can be counted later.
- **Spreads are linked to their day.** The Today screen and each day page list that day's spreads, and a spread links back to its day.
- **Spreads stay out of the daily record.** They are kept in their own tables, so the statistics, draw counts, card appearance lists, calendar and Notes page are unchanged by them.
- **A spread can be deleted.**
- **The JSON backup includes spreads** (backup version 2). Restore accepts version 1 and version 2 files.
- **Not in this change:**
    - statistics across spreads, and tallies of the taps
    - other spreads, such as three-card
    - an interpretation written by an external model
    - spread appearances on card pages
    - a CSV export of spreads
    - an evening review of a spread

## Capabilities

### New Capabilities

- `spread-readings`: the Readings section and the guided Celtic Cross. It covers starting from today's daily card as significator, entering cards from the physical deck position by position, changing a card, the dated list and its links to the day, the "rings true" taps and the paragraph, deleting a spread, keeping spreads out of the daily statistics and draw counts, and including spreads in backup and restore.
- `spread-interpretation`: how a completed spread is interpreted inside the app. It covers the ten position meanings, each card's meaning (the member's card note, otherwise the card's drafted meaning), elemental dignities between neighbouring cards, the summary from the significator, and the check for an unusual balance of Majors or suits.

### Modified Capabilities

- `member-privacy`:
    - Spreads and their cards join the personal records that belong to one member.
    - A spread's question, paragraph and interpretation join the free text encrypted at rest.
    - The JSON backup and restore cover spreads.

## Impact

- **Database:**
    - New `spreads` and `spread_cards` tables, each with `user_id`, cascading when a member is deleted.
    - A new `cards.essence` column.
- **Models:**
    - New `Spread` and `SpreadCard`, using `BelongsToMember`, with encrypted casts on free text.
    - `Spread` has an `onDate` scope, which finds a day's spreads by date.
- **Domain:**
    - A `CelticCrossPosition` enum holding the ten positions, their meanings and their neighbours.
    - An elemental dignity rule.
    - A `SpreadInterpreter` that builds the lines and summary.
- **Services:**
    - A `SpreadWriter` for starting a spread, placing and changing cards, reflecting and deleting.
    - `DayPage` lists the day's spreads.
    - `BackupExporter` and `BackupRestorer` move to version 2.
- **HTTP:**
    - A `SpreadController` with form requests.
    - Routes under `/spreads`.
    - Wayfinder files regenerated.
- **Frontend:**
    - A Readings group and Celtic Cross item in `config/navigation.ts`.
    - New `Spreads.vue` (list) and `SpreadShow.vue` (layout, picker, interpretation and reflection) pages.
    - Spread links on Today and the day page.
    - `CardPicker` is reused as it is.
- **Data:** a drafted `essence` for each of the 78 cards in `database/seeders/data/deck.json`, applied by `DeckSeeder`. It must be original wording, not taken from the _Book of Thoth_, thothreadings.com or other published interpretations.
- **Tests:**
    - Feature tests for the flow, for the interpretation, for spreads staying out of statistics and draw counts, and for backup and restore with both versions.
    - Isolation tests with two members.
- **Docs:**
    - `spec.md`:
        - sections 3 and 4 (a new section on spreads)
        - 4.10 (export)
        - 7 (routes)
        - 10 (encryption)
        - 12 (the future idea moves into the spec)
    - README features.
- **Dependencies:** none added.
