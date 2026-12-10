# Spec Delta

## Purpose

Lets a member lay an occasional, guided Celtic Cross for the day from their physical deck, on top of that day's daily card, and reflect on it, without it counting towards the daily record.

## ADDED Requirements

### Requirement: Readings section

The navigation SHALL have a Readings group between Daily and Journal, holding a Celtic Cross item. Celtic Cross SHALL list the member's spreads, newest first, each with its date, question and significator, and SHALL offer "New reading".

#### Scenario: Opening the section

- **WHEN** a member with three spreads opens Celtic Cross
- **THEN** the three spreads are listed newest first, each with its date, question and significator, beside a "New reading" action

#### Scenario: No spreads yet

- **WHEN** a member with no spreads opens Celtic Cross
- **THEN** the page says there are no spreads yet and offers "New reading"

### Requirement: A spread starts from today's daily card

Starting a spread SHALL create it for today, with the main card of today's daily reading as its significator. A member MAY start more than one spread on the same day. A spread SHALL keep the significator it was started with, even if the daily card is changed afterwards.

#### Scenario: Starting a spread

- **WHEN** a member whose daily card today is Five of Wands starts a spread
- **THEN** a spread dated today is created with Five of Wands as its significator, and its first position is ready for a card

#### Scenario: A second spread on the same day

- **WHEN** a member who has already laid a spread today starts another
- **THEN** a second spread is created, and both are listed for today

#### Scenario: The daily card changes afterwards

- **WHEN** a member starts a spread on Five of Wands and then changes today's daily card to The Tower
- **THEN** the spread's significator is still Five of Wands

### Requirement: No spread without today's daily card

When the member has no main card logged for today, starting a spread SHALL NOT create one, and the member SHALL be directed to the Today screen to log their card first.

#### Scenario: No reading logged today

- **WHEN** a member who has not logged today's card chooses "New reading"
- **THEN** no spread is created and the member is taken to the Today screen with a note to log today's card first

#### Scenario: A note-only day

- **WHEN** a member whose day today holds an event note but no card chooses "New reading"
- **THEN** no spread is created and the member is taken to the Today screen

### Requirement: A spread takes an optional question

A member SHALL be able to give a spread a question of up to 255 characters when starting it, or leave it without one.

#### Scenario: Starting with a question

- **WHEN** a member starts a spread with the question "What does today ask of me?"
- **THEN** the spread shows that question on its page and in the list

#### Scenario: Starting without a question

- **WHEN** a member starts a spread without a question
- **THEN** the spread is created and shows no question

### Requirement: A spread belongs to the day it was started

A spread SHALL be dated the day it is started, and no spread SHALL be started for any other date. Cards placed after midnight SHALL still belong to the spread's original date.

#### Scenario: Finishing after midnight

- **WHEN** a member starts a spread at 23:55 and places its last card at 00:10
- **THEN** the spread is dated the day it was started

### Requirement: Ten positions filled one at a time

A spread SHALL have ten positions in Waite's order, each named for the day. The spread page SHALL light the first empty position, and SHALL place the card the member picks there, until all ten are filled.

#### Scenario: The positions

- **WHEN** a member opens a new spread
- **THEN** positions 1 to 10 are named: the heart of the day; what helps or hinders it; the best it can reach; what drives it underneath; what is passing; what is coming; how you meet it; the people and setting around you; hopes and fears; how it resolves

#### Scenario: Placing a card

- **WHEN** a member places Six of Cups in a spread whose first position is lit
- **THEN** Six of Cups fills position 1 and position 2 is lit next

#### Scenario: Placing the tenth card

- **WHEN** a member places a card in position 10
- **THEN** all ten positions are filled and the spread's interpretation is shown

### Requirement: No card twice in a spread

The card picker SHALL NOT offer the significator or a card already placed in the spread. A request to place either SHALL be refused and change nothing.

#### Scenario: The picker leaves cards out

- **WHEN** a member with Five of Wands as significator and The Tower in position 1 opens the picker for position 2
- **THEN** neither Five of Wands nor The Tower can be chosen

#### Scenario: Placing the significator is refused

- **WHEN** a request places the spread's significator in a position
- **THEN** it is refused with an error and the position stays as it was

#### Scenario: Placing a card twice is refused

- **WHEN** a request places a card already in position 3 into position 5
- **THEN** it is refused with an error and position 5 stays as it was

### Requirement: A placed card can be changed

The member SHALL be able to change the card in any filled position. Changing a card SHALL rebuild the spread's interpretation and clear that position's rings-true answer, leaving the other positions' answers as they were.

#### Scenario: Correcting a mis-entered card

- **WHEN** a member changes position 4 from Two of Swords to Three of Swords in a completed spread where positions 4 and 6 were marked as ringing true
- **THEN** position 4 holds Three of Swords with no answer, position 6 is still marked as ringing true, and the interpretation reflects Three of Swords

### Requirement: Rings-true answers per card

Once a spread is complete, the member SHALL be able to mark each of its ten cards as ringing true or not, and to change or clear that answer at any time. Each answer SHALL be saved as soon as it is given.

#### Scenario: Marking a card

- **WHEN** a member marks position 2 of a completed spread as not ringing true and reloads the page
- **THEN** position 2 is shown as not ringing true

#### Scenario: Clearing an answer

- **WHEN** a member clears the answer on position 2
- **THEN** position 2 shows no answer

#### Scenario: An unfinished spread

- **WHEN** a member opens a spread with positions still empty
- **THEN** no rings-true answers can be given yet

### Requirement: A reflection paragraph

Once a spread is complete, the member SHALL be able to write one paragraph of reflection of up to 5,000 characters, and to edit or clear it at any time.

#### Scenario: Saving a reflection

- **WHEN** a member saves a paragraph on a completed spread and opens it again later
- **THEN** the paragraph reads exactly as it was saved

### Requirement: Unfinished spreads can be continued

A spread with empty positions SHALL be marked as unfinished in the list, and opening it SHALL light its first empty position.

#### Scenario: Coming back to an unfinished spread

- **WHEN** a member who placed four cards and left opens that spread from the list
- **THEN** the list marks it unfinished, the four cards are in place, and position 5 is lit

### Requirement: Spreads are linked to their day

The Today screen and each day page SHALL list that day's spreads, each opening its spread. A spread's page SHALL link to the page of the day it belongs to.

#### Scenario: Today lists today's spreads

- **WHEN** a member who has laid two spreads today opens the Today screen
- **THEN** both spreads are listed there and each opens its spread

#### Scenario: A spread links back

- **WHEN** a member opens a spread laid on 6 December 2026
- **THEN** the page links to the day page for 6 December 2026

### Requirement: Deleting a spread

The member SHALL be able to delete a spread after confirming. Deleting it SHALL remove its cards, answers, paragraph and interpretation, and SHALL leave the day and its daily reading unchanged.

#### Scenario: Deleting a spread

- **WHEN** a member confirms deleting a spread laid today
- **THEN** the spread no longer appears in the list or on Today, and today's daily reading is unchanged

### Requirement: Spreads stay out of the daily record

A spread's cards, including its significator, SHALL NOT count towards the statistics, the draw counts shown on cards, a card's list of appearances, the calendar or the Notes page.

#### Scenario: Draw counts are unchanged

- **WHEN** a member whose The Tower shows 3 main-card draws places The Tower in a spread
- **THEN** The Tower still shows 3 main-card draws, and no jumper or clarifier draws are added

#### Scenario: Statistics are unchanged

- **WHEN** a member lays a spread and then opens the statistics for the period containing it
- **THEN** the suit counts are the same as before the spread was laid

#### Scenario: Card appearances are unchanged

- **WHEN** a member opens the page of a card that has appeared only in spreads
- **THEN** the page lists no appearances for it

### Requirement: Spreads are backed up and restored

The JSON backup SHALL include the member's spreads with their date, time started, significator, question, cards by position, rings-true answers and paragraph. Restoring SHALL bring them back and rebuild their interpretations. Restoring a spread already present, started at the same time, SHALL replace it rather than add a copy. Backups made before spreads existed SHALL still restore.

#### Scenario: Round trip

- **WHEN** a member downloads the JSON backup, deletes a spread and restores the backup
- **THEN** the spread is back with its cards, answers and paragraph

#### Scenario: Restoring twice

- **WHEN** a member restores the same backup twice
- **THEN** each spread appears once

#### Scenario: An older backup

- **WHEN** a member restores a backup made before spreads existed
- **THEN** its days and card notes are restored and the member's existing spreads are unchanged

#### Scenario: A spread drawn before the daily record began

- **WHEN** a member restores a backup holding a finished spread with no significator, started at 11pm on 11 January 2026
- **THEN** the spread is complete as of 11pm that day, its interpretation has no opening from a significator, and it is listed before the member's later spreads
