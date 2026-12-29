# php-helpdesk-tickets

A small command-line helpdesk ticket manager written in plain PHP 8.1+. It stores tickets in a JSON file, enforces a simple status workflow, and ships with its own dependency-free test runner. It is a learning project written for a portfolio, not a production help desk.

## Problem it solves

Small teams often track IT or admin requests in chat messages or a loose spreadsheet, so nobody knows what is still open, who owns it, or what is most urgent. This tool keeps a single, searchable list of tickets with priorities, owners, notes and a clear lifecycle, without needing a database server.

## Features

- Create tickets with a title, requester and priority (`low`, `normal`, `high`, `urgent`)
- Status workflow with validated transitions (`open`, `in_progress`, `resolved`, `closed`)
- Assign tickets, change priority, add notes
- List with filters (status, assignee, free-text search) sorted by priority then age
- Summary statistics: totals, counts by status and priority, unassigned active tickets, average age
- Atomic JSON writes (temp file then rename) and clear error messages with exit codes
- Unicode-safe (Bangla and other scripts round-trip correctly)

## Tech stack

- PHP 8.1+ (enums, readonly properties, `match`, strict types)
- JSON file storage
- Custom PSR-4 style autoloader (`src/Autoload.php`), plus a `composer.json` for people who prefer Composer
- A tiny built-in test runner (no PHPUnit required)

## Project structure

~~~
php-helpdesk-tickets/
├── bin/helpdesk            # command-line entry point
├── src/
│   ├── Autoload.php        # PSR-4 style autoloader
│   ├── Cli.php             # argument parsing and command dispatch
│   ├── Priority.php        # priority enum with sort weight
│   ├── Report.php          # tables, ticket detail view, statistics
│   ├── Status.php          # status enum and allowed transitions
│   ├── Ticket.php          # immutable ticket value object
│   ├── TicketRepository.php# JSON file storage
│   ├── TicketService.php   # business rules and validation
│   └── ValidationException.php
├── tests/                  # TestCase base + 5 test classes
├── data/sample-tickets.json
├── docs/USAGE.md           # full command reference and workflow
├── run-tests.php           # test runner
├── composer.json
└── .gitignore
~~~

## Setup

Requirements: PHP 8.1 or newer (check with `php -v`). No packages need to be installed.

~~~bash
git clone https://github.com/Asm-Rumman/php-helpdesk-tickets.git
cd php-helpdesk-tickets
~~~

## Usage

~~~bash
php bin/helpdesk add "Cannot connect to VPN" --by "Sara" --priority urgent
php bin/helpdesk list
php bin/helpdesk assign 1 "Karim"
php bin/helpdesk status 1 in_progress
php bin/helpdesk note 1 "Token expired, issuing a new one"
php bin/helpdesk show 1
php bin/helpdesk stats
~~~

Try it with the bundled sample data without touching your own tickets:

~~~bash
HELPDESK_FILE=data/sample-tickets.json php bin/helpdesk list
~~~

Example output of `list` (columns: ID, priority, status, assignee, requester, title): the sample data prints four rows, with the urgent VPN ticket first, then the high-priority printer ticket, then the normal Wi-Fi ticket, and the low-priority resolved PDF-editor ticket last. Moving a ticket along an illegal path, for example `status 1 resolved` while it is still `open`, prints `Error: Cannot move ticket #1 from open to resolved.` and exits with code 1.

See [docs/USAGE.md](docs/USAGE.md) for every command, the workflow diagram and exit codes.

## Running the tests

~~~bash
php run-tests.php
~~~

The suite has 27 tests (78 assertions) covering the ticket value object, JSON repository (including corrupt files and Unicode), service rules, report formatting and the CLI itself. The runner exits with code 1 if anything fails, so it works in CI.

## Limitations and next steps

- Single-user storage: there is no file locking, so two people writing at the same moment could overwrite each other
- No authentication or per-user permissions; the assignee is just free text
- Statuses and priorities are fixed in code, not configurable
- Possible next steps: SQLite storage, due dates and SLA warnings, CSV export, email notifications, a small web front end

## License

MIT
