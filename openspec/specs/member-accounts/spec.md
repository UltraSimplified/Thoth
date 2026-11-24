# member-accounts Specification

## Purpose

Defines accounts as members who each own their data. It covers the administrator flag, keeping the original owner's data when a single-user install is upgraded, and removing everything a member owns when their account is deleted.

## Requirements

### Requirement: Administrator flag

Each account SHALL be either an administrator or an ordinary member. New accounts SHALL be ordinary members. The owner account created by seeding a new install SHALL be an administrator.

#### Scenario: Seeding a new install

- **WHEN** a new install is seeded
- **THEN** the owner account exists and is an administrator

#### Scenario: A newly created account

- **WHEN** an account is created by any other means
- **THEN** it is not an administrator

### Requirement: Upgrading keeps the existing owner's data

Upgrading an install that has one account SHALL give that account every existing day, reading, jumper, clarifier, theme, preference, card note and scan, and SHALL make it an administrator. Every page, count and export SHALL show the same content after the upgrade as before.

#### Scenario: Upgrading a single-user install

- **WHEN** an install with one account and existing readings is upgraded
- **THEN** that account is an administrator and owns all the existing records

#### Scenario: Content is unchanged

- **WHEN** the owner downloads a JSON backup before the upgrade and another after it
- **THEN** the two backups hold the same days, readings, jumpers, clarifiers, themes and card notes

#### Scenario: Scans are kept

- **WHEN** the owner had a scan of The Aeon before the upgrade
- **THEN** The Aeon shows that scan to the owner after the upgrade

#### Scenario: Upgrading with existing data but no single account

- **WHEN** existing readings are present and there is no account, or more than one account
- **THEN** the upgrade stops with an error naming the problem and changes nothing

### Requirement: Deleting a member removes everything they own

Deleting a member's account SHALL remove all of their days, readings, jumpers, clarifiers, themes, preferences, card notes and scans. Other members' records and the shared deck SHALL be unaffected.

#### Scenario: Deleting one of two members

- **WHEN** member B's account is deleted and member A has readings on the same dates
- **THEN** none of B's records or scan files remain, and all of A's records, scans and the 78 cards remain
