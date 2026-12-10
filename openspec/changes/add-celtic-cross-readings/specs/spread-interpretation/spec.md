# Spec Delta

## Purpose

Builds a short interpretation of a completed Celtic Cross inside the app, from what each position means for the day, what each card means to the member, how neighbouring cards affect each other by element, and the balance of the ten cards.

## ADDED Requirements

### Requirement: Interpretation built inside the app

When the tenth card of a spread is placed, the system SHALL build the spread's interpretation from data held in the app, without sending anything to an external service. A spread with empty positions SHALL have no interpretation.

#### Scenario: Completing a spread

- **WHEN** a member places the tenth card
- **THEN** the spread's interpretation is shown, and no request leaves the app to build it

#### Scenario: An unfinished spread

- **WHEN** a member opens a spread with three positions filled
- **THEN** no interpretation is shown

### Requirement: One line per position

The interpretation SHALL give one line for each of the ten positions, in position order. Each line SHALL name what the position means for the day and give the meaning of the card placed there.

#### Scenario: A line for position 2

- **WHEN** a completed spread has Five of Wands in position 2
- **THEN** the second line speaks of what helps or hinders the day, and gives Five of Wands' meaning

### Requirement: A card's meaning is the member's own when they have one

A card's meaning in an interpretation SHALL be the member's own note on that card when they have written one, and otherwise the card's drafted meaning. Every card in the deck SHALL have a drafted meaning. Another member's note SHALL never be used.

#### Scenario: The member has a note on the card

- **WHEN** a member whose note on The Tower reads "clearing what no longer holds" completes a spread with The Tower in it
- **THEN** The Tower's line uses that note

#### Scenario: The member has no note on the card

- **WHEN** a member with no note on Six of Cups completes a spread with Six of Cups in it
- **THEN** Six of Cups' line uses the card's drafted meaning

#### Scenario: Another member's note

- **WHEN** member B has a note on Six of Cups and member A has none, and A completes a spread with Six of Cups in it
- **THEN** A's line for Six of Cups uses the drafted meaning, not B's note

### Requirement: Neighbours in the layout

Each position's neighbours SHALL be fixed by the layout:

- The significator neighbours positions 1 and 2.
- Position 1 also neighbours positions 2 to 6.
- Position 2 neighbours only the significator and position 1.
- Positions 3 to 6 each neighbour position 1.
- In the staff, each of positions 7 to 10 neighbours the position directly above and below it.

#### Scenario: Neighbours of the first position

- **WHEN** the dignity of the card in position 1 is worked out
- **THEN** the significator and the cards in positions 2 to 6 are its neighbours

#### Scenario: Neighbours in the staff

- **WHEN** the dignity of the card in position 8 is worked out
- **THEN** the cards in positions 7 and 9 are its neighbours

### Requirement: Elemental dignity

Each line SHALL say whether its card is strengthened, weakened or mixed by its neighbours' elements:

- Fire and Water weaken each other, as do Air and Earth. Every other pairing, including the same element, strengthens.
- The card is strengthened or weakened by whichever happens more often, and mixed on a tie.
- A card without an element, such as a planetary Major, is neither affected nor affects others. With no pairing to count, the line says nothing about dignity.

#### Scenario: Weakened by water

- **WHEN** Five of Wands sits in position 2, the significator is Six of Cups and position 1 holds Queen of Cups
- **THEN** the line for position 2 says Five of Wands is weakened

#### Scenario: Strengthened by air

- **WHEN** Five of Wands sits in position 8, and positions 7 and 9 hold Two of Swords and The Lovers
- **THEN** the line for position 8 says Five of Wands is strengthened

#### Scenario: A planetary Major

- **WHEN** The Tower sits in position 4
- **THEN** the line for position 4 says nothing about dignity, and The Tower changes no other card's dignity

### Requirement: A summary that opens from the significator

The interpretation SHALL end with a short summary that opens from the significator's meaning. A spread laid without a starting card SHALL have no opening, and nothing SHALL lie under positions 1 and 2. It SHALL then name the suit or suits holding the most of the ten placed cards and what that points to in the day: Wands to drive and work, Cups to feelings and people, Swords to thoughts and friction, Disks to body, money and practical matters.

#### Scenario: Cups lead

- **WHEN** a completed spread on Five of Wands holds four Cups, two Wands, one Sword, one Disk and two Majors
- **THEN** the summary opens from Five of Wands' meaning and says the day leans to feelings and people

#### Scenario: A tie

- **WHEN** a completed spread holds three Swords, three Disks, two Wands and two Cups
- **THEN** the summary names both Swords and Disks

### Requirement: An unusual balance is named

The summary SHALL say when the ten placed cards hold a number of Major Arcana, or of one suit, that chance would give less than one time in twenty. That means six or more Majors (an unusually weighty day), no Majors (an unusually light one), or five or more of one suit (a strong lean to that suit).

#### Scenario: Six Majors

- **WHEN** a completed spread holds six Majors
- **THEN** the summary calls it an unusually weighty day

#### Scenario: No Majors

- **WHEN** a completed spread holds no Majors
- **THEN** the summary calls it an unusually light day

#### Scenario: Five Swords

- **WHEN** a completed spread holds five Swords
- **THEN** the summary names a strong lean to thoughts and friction

#### Scenario: An ordinary balance

- **WHEN** a completed spread holds three Majors and no suit with more than three cards
- **THEN** the summary names no unusual balance

### Requirement: The interpretation is kept as shown

A spread's interpretation SHALL be kept with the spread as it was built. It SHALL change only when one of the spread's cards is changed, so editing a card note later does not rewrite a past reading.

#### Scenario: Editing a card note afterwards

- **WHEN** a member completes a spread with The Tower, then edits their note on The Tower
- **THEN** the spread's interpretation still shows the note as it was when the spread was completed

#### Scenario: Changing a card

- **WHEN** a member changes the card in position 3 of a completed spread
- **THEN** the interpretation is rebuilt using the new card and the card notes as they are now
