# member-privacy Specification

## Purpose

Keeps each member's readings, notes, themes and preferences private to them. Other members cannot see or change them, and the free text is unreadable to anyone who has the database file but not the app key.

## Requirements

### Requirement: Personal records belong to one member

Every day, reading, jumper, clarifier, theme, card note, preference and scan SHALL belong to exactly one member. A record created while a member is signed in SHALL belong to that member.

#### Scenario: A logged reading belongs to the member who logged it

- **WHEN** a signed-in member logs a reading for a date
- **THEN** the day, the reading, its jumpers and clarifiers belong to that member

#### Scenario: Themes belong to the member who tagged the day

- **WHEN** a member tags a day with the theme "money"
- **THEN** that theme belongs to that member, and it does not appear in another member's theme list

### Requirement: Members see only their own records

Every page, list, count, chart, search, export and restore SHALL use only the signed-in member's records. Draw counts, statistics, the Tree of Life, the calendar, notes, card appearances and the theme list SHALL ignore other members' readings.

#### Scenario: Two members draw on the same date

- **WHEN** member A and member B each log a reading for 12 October 2026
- **THEN** A's Today page and day page for that date show A's reading, and B's show B's

#### Scenario: Draw counts ignore other members

- **WHEN** member A has drawn The Aeon three times as a main card and member B has drawn it once
- **THEN** The Aeon's main-card count is 3 for A and 1 for B

#### Scenario: Calendar search ignores other members

- **WHEN** member B searches the calendar for a word that appears only in member A's notes
- **THEN** B's results are empty

#### Scenario: Statistics ignore other members

- **WHEN** member A opens the statistics page for a period in which only member B logged readings
- **THEN** A's analysis reports no draws for that period

### Requirement: Members cannot change other members' records

A member SHALL NOT be able to create, change or delete another member's records through any route. Saving a day for a date SHALL only ever affect the signed-in member's day for that date.

#### Scenario: Saving a date another member has used

- **WHEN** member B saves a morning reading for a date on which member A already has a reading
- **THEN** B gets a new day of their own, and A's day for that date is unchanged

#### Scenario: Saving a card note

- **WHEN** member B saves a note on The Aeon
- **THEN** member A's note on The Aeon is unchanged

### Requirement: Members export and restore only their own data

The JSON backup and CSV exports on the settings page SHALL hold only the signed-in member's days, readings, jumpers, clarifiers, themes and card notes, in readable form. Restoring a JSON backup SHALL change only the signed-in member's data.

#### Scenario: Exporting with two members

- **WHEN** member A downloads the JSON backup while member B also has readings
- **THEN** the file holds A's readings with their notes readable, and none of B's

#### Scenario: Restoring another member's export

- **WHEN** member B restores a JSON backup that member A exported
- **THEN** the days in it become B's own copies, and A's data is unchanged

### Requirement: Queries without a member fail closed

Reading a personal record while no member is selected SHALL fail with an error rather than return records from any member. Code that genuinely spans members SHALL opt out explicitly.

#### Scenario: A query with no signed-in member

- **WHEN** personal records are queried while no member is signed in or selected
- **THEN** the query raises an error and returns no records

#### Scenario: Guest pages

- **WHEN** a guest opens the login page
- **THEN** the page loads with the System theme and reads no member's records

### Requirement: Preferences are per member

Theme, date of birth, season definition, Tree of Life placement and the journal-timezone reminder SHALL be stored per member. A member who has set none SHALL see the defaults: System theme, no date of birth, meteorological seasons and Crowley's placement.

#### Scenario: Different season definitions

- **WHEN** member A chooses Celtic seasons and member B has not chosen
- **THEN** A's statistics use Celtic seasons and B's use meteorological seasons

#### Scenario: Birth cards differ by member

- **WHEN** member A and member B set different dates of birth
- **THEN** each sees only the birth cards for their own date

### Requirement: Free text is encrypted at rest

Event notes, outcome notes, questions, interpretation notes, card notes, theme names and the date of birth SHALL be stored encrypted with the application key. Card choices, dates and resonance MAY stay unencrypted so statistics can be computed in the database.

#### Scenario: Reading the database file directly

- **WHEN** someone opens the database file without the application key
- **THEN** no event note, outcome, question, interpretation, card note, theme name or date of birth can be read

#### Scenario: Reading through the app

- **WHEN** the member who wrote a note opens the page that shows it
- **THEN** the note reads exactly as it was saved

### Requirement: Search and theme filters work over encrypted text

Calendar search SHALL match the member's decrypted event notes, outcomes, questions and interpretation notes, ignoring case. The theme filter SHALL match theme names ignoring case and surrounding spaces. Theme lists SHALL be sorted alphabetically.

#### Scenario: Searching encrypted notes

- **WHEN** a member searches the calendar list for "Rain" and one of their event notes reads "rain all afternoon"
- **THEN** that day is in the results

#### Scenario: Filtering by theme in a different case

- **WHEN** a member filters the calendar list by "Money" and their days are tagged "money"
- **THEN** those days are in the results

#### Scenario: Reusing a theme in a different case

- **WHEN** a member tags a day " MONEY " and already has the theme "money"
- **THEN** the day is tagged with the existing "money" theme and no new theme is created

#### Scenario: Theme list order

- **WHEN** a member has the themes "work", "Money" and "family"
- **THEN** the theme list reads "family", "Money", "work"
