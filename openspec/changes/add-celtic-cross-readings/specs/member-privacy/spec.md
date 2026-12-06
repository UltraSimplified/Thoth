# Spec Delta

## MODIFIED Requirements

### Requirement: Personal records belong to one member

Every day, reading, jumper, clarifier, theme, card note, preference, scan, spread and spread card SHALL belong to exactly one member. A record created while a member is signed in SHALL belong to that member.

#### Scenario: A logged reading belongs to the member who logged it

- **WHEN** a signed-in member logs a reading for a date
- **THEN** the day, the reading, its jumpers and clarifiers belong to that member

#### Scenario: Themes belong to the member who tagged the day

- **WHEN** a member tags a day with the theme "money"
- **THEN** that theme belongs to that member, and it does not appear in another member's theme list

#### Scenario: A spread belongs to the member who laid it

- **WHEN** member A lays a spread
- **THEN** the spread and its cards belong to A; they do not appear in member B's list, and B cannot open, change or delete them

### Requirement: Members export and restore only their own data

The JSON backup and CSV exports on the settings page SHALL hold only the signed-in member's days, readings, jumpers, clarifiers, themes, card notes and spreads, in readable form. Restoring a JSON backup SHALL change only the signed-in member's data.

#### Scenario: Exporting with two members

- **WHEN** member A downloads the JSON backup while member B also has readings
- **THEN** the file holds A's readings with their notes readable, and none of B's

#### Scenario: Restoring another member's export

- **WHEN** member B restores a JSON backup that member A exported
- **THEN** the days in it become B's own copies, and A's data is unchanged

#### Scenario: Exporting spreads with two members

- **WHEN** member A downloads the JSON backup while member B also has spreads
- **THEN** the file holds A's spreads with their questions and paragraphs readable, and none of B's

### Requirement: Free text is encrypted at rest

Event notes, outcome notes, questions, interpretation notes, card notes, theme names, the date of birth, and each spread's question, reflection paragraph and interpretation SHALL be stored encrypted with the application key. Card choices, dates, resonance and rings-true answers MAY stay unencrypted so statistics can be computed in the database.

#### Scenario: Reading the database file directly

- **WHEN** someone opens the database file without the application key
- **THEN** no event note, outcome, question, interpretation, card note, theme name, date of birth, spread question, reflection or spread interpretation can be read

#### Scenario: Reading through the app

- **WHEN** the member who wrote a note opens the page that shows it
- **THEN** the note reads exactly as it was saved
