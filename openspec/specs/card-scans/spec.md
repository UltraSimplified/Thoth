# card-scans Specification

## Purpose

Keeps each member's card scans private to them, for privacy and because the artwork is under copyright. It covers where scans are stored, how they are served and what a card without a scan shows.

## Requirements

### Requirement: Scans belong to one member

Each member SHALL have their own scan of each card, or none. Uploading or importing a scan SHALL change only the uploading member's image of that card.

#### Scenario: Two members scan the same card

- **WHEN** member A and member B each upload a scan of The Aeon
- **THEN** each sees their own scan of The Aeon

#### Scenario: Replacing a scan

- **WHEN** member A replaces their scan of The Aeon
- **THEN** member B's image of The Aeon is unchanged

### Requirement: Scans are served only to their owner

A scan SHALL be served only to the signed-in member who owns it. Scan files SHALL NOT be reachable through a public URL, and no URL SHALL let one member request another member's scan.

#### Scenario: The owner views their scan

- **WHEN** a member opens a page showing a card they have scanned
- **THEN** the card shows their scan

#### Scenario: A guest requests a scan

- **WHEN** someone who is not signed in requests a scan's URL
- **THEN** no image is returned, and they are sent to the login page

#### Scenario: A member requests a card they have not scanned

- **WHEN** a member requests the scan URL for a card they have no scan of
- **THEN** the response is not found, even if another member has scanned that card

### Requirement: Card back when there is no scan

A card the signed-in member has not scanned SHALL show the card back, whether or not other members have scanned it.

#### Scenario: Another member has a scan

- **WHEN** member A has scanned The Aeon and member B has not
- **THEN** The Aeon shows the card back to B

### Requirement: Scans are cached until replaced

Browsers SHALL be allowed to keep a scan privately for a long time. A replaced scan SHALL be shown in place of the old one on the member's next page load.

#### Scenario: Repeat visits

- **WHEN** a member opens the Cards page a second time
- **THEN** the browser uses the scans it already has instead of fetching them again

#### Scenario: After replacing a scan

- **WHEN** a member replaces their scan of The Aeon and reloads a page showing it
- **THEN** the new scan is shown

### Requirement: Configurable scan storage

The location scans are stored in SHALL be set in configuration, so it can change without code changes. Each member's scans SHALL be kept apart from every other member's.

#### Scenario: Default location

- **WHEN** no other location is configured
- **THEN** scans are stored in a private folder within the app's storage, one folder per member

### Requirement: The image import command imports for a member

The command that imports a folder of scans SHALL import them for one named member, and SHALL use the administrator when no member is named.

#### Scenario: Importing for a named member

- **WHEN** the command is run with a member's email address
- **THEN** the scans become that member's, and no other member's images change

#### Scenario: Naming an unknown member

- **WHEN** the command is run with an email address that matches no account
- **THEN** it stops with an error and imports nothing
