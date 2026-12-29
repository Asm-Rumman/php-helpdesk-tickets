# Usage guide

All commands are run from the project folder with `php bin/helpdesk <command>`.
Set `HELPDESK_FILE` to point at another JSON file (for example the bundled sample data):

~~~bash
HELPDESK_FILE=data/sample-tickets.json php bin/helpdesk list
~~~

## Commands

| Command | What it does |
|---|---|
| `add "<title>" --by "<requester>" [--priority P]` | Create a ticket (priority defaults to `normal`). |
| `list [--status S] [--assignee NAME] [--search TEXT]` | Show tickets, highest priority first, then oldest first. |
| `show <id>` | Show one ticket with its notes. |
| `status <id> <state>` | Move a ticket to a new state (see workflow below). |
| `assign <id> "<name>"` | Set the person responsible. |
| `priority <id> <level>` | Change priority. |
| `note <id> "<text>"` | Append a note. |
| `stats` | Counts by status and priority, unassigned active tickets, average age. |

## Status workflow

~~~
open --> in_progress --> resolved --> closed
  ^           |              |           |
  +-----------+--------------+-----------+   (any state except closed->resolved can reopen)
~~~

Allowed moves:

- `open` to `in_progress` or `closed`
- `in_progress` to `resolved` or `open`
- `resolved` to `closed` or `open`
- `closed` to `open`

Any other move is rejected with an error and exit code 1.

## Exit codes

- `0` success
- `1` validation error (bad id, empty title, illegal status move, corrupt data file)
- `2` unknown command

## Data file format

A JSON array of tickets with the fields `id`, `title`, `requester`, `priority`, `status`,
`created_at`, `updated_at`, `assignee` (nullable) and `notes` (array of strings).
See `data/sample-tickets.json`. The real data file `data/tickets.json` is created on first use
and is ignored by Git.
