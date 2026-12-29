<?php
declare(strict_types=1);

namespace Helpdesk;

use Closure;

/** Business rules: creating tickets, changing state, assigning, searching. */
final class TicketService
{
    private Closure $clock;

    public function __construct(private readonly TicketRepository $repo, ?callable $clock = null)
    {
        $this->clock = $clock !== null
            ? Closure::fromCallable($clock)
            : static fn(): string => gmdate('Y-m-d\TH:i:s\Z');
    }

    private function now(): string
    {
        return ($this->clock)();
    }

    public function create(string $title, string $requester, string $priority = 'normal'): Ticket
    {
        $title = trim($title);
        $requester = trim($requester);
        if ($title === '' || mb_strlen($title) > 120) {
            throw new ValidationException('Title is required and must be at most 120 characters.');
        }
        if ($requester === '') {
            throw new ValidationException('Requester name is required.');
        }
        $p = Priority::tryFrom(strtolower(trim($priority)));
        if ($p === null) {
            throw new ValidationException("Unknown priority '$priority'. Use low, normal, high or urgent.");
        }
        $now = $this->now();
        $ticket = new Ticket($this->repo->nextId(), $title, $requester, $p, Status::Open, $now, $now);
        $this->repo->save($ticket);
        return $ticket;
    }

    public function get(int $id): Ticket
    {
        return $this->repo->find($id) ?? throw new ValidationException("Ticket #$id does not exist.");
    }

    public function changeStatus(int $id, string $status): Ticket
    {
        $ticket = $this->get($id);
        $next = Status::tryFrom(strtolower(trim($status)));
        if ($next === null) {
            throw new ValidationException("Unknown status '$status'. Use open, in_progress, resolved or closed.");
        }
        if (!$ticket->status->canMoveTo($next)) {
            throw new ValidationException(sprintf(
                'Cannot move ticket #%d from %s to %s.', $id, $ticket->status->value, $next->value
            ));
        }
        $updated = $ticket->withStatus($next, $this->now());
        $this->repo->save($updated);
        return $updated;
    }

    public function assign(int $id, string $assignee): Ticket
    {
        $assignee = trim($assignee);
        if ($assignee === '') {
            throw new ValidationException('Assignee name is required.');
        }
        $updated = $this->get($id)->withAssignee($assignee, $this->now());
        $this->repo->save($updated);
        return $updated;
    }

    public function setPriority(int $id, string $priority): Ticket
    {
        $p = Priority::tryFrom(strtolower(trim($priority)));
        if ($p === null) {
            throw new ValidationException("Unknown priority '$priority'.");
        }
        $updated = $this->get($id)->withPriority($p, $this->now());
        $this->repo->save($updated);
        return $updated;
    }

    public function addNote(int $id, string $note): Ticket
    {
        $note = trim($note);
        if ($note === '') {
            throw new ValidationException('Note text is required.');
        }
        $updated = $this->get($id)->withNote($note, $this->now());
        $this->repo->save($updated);
        return $updated;
    }

    /**
     * List tickets, optionally filtered, sorted by priority (highest first) then oldest first.
     *
     * @return Ticket[]
     */
    public function list(?string $status = null, ?string $assignee = null, ?string $search = null): array
    {
        $tickets = array_values($this->repo->all());
        if ($status !== null && $status !== '') {
            $s = Status::tryFrom(strtolower($status));
            if ($s === null) {
                throw new ValidationException("Unknown status '$status'.");
            }
            $tickets = array_filter($tickets, static fn(Ticket $t) => $t->status === $s);
        }
        if ($assignee !== null && $assignee !== '') {
            $tickets = array_filter($tickets, static fn(Ticket $t) => $t->assignee !== null
                && strcasecmp($t->assignee, $assignee) === 0);
        }
        if ($search !== null && trim($search) !== '') {
            $needle = mb_strtolower(trim($search));
            $tickets = array_filter($tickets, static fn(Ticket $t) =>
                str_contains(mb_strtolower($t->title), $needle)
                || str_contains(mb_strtolower($t->requester), $needle)
                || array_filter($t->notes, static fn(string $n) => str_contains(mb_strtolower($n), $needle)) !== []);
        }
        $tickets = array_values($tickets);
        usort($tickets, static function (Ticket $a, Ticket $b): int {
            return [$b->priority->weight(), $a->createdAt, $a->id] <=> [$a->priority->weight(), $b->createdAt, $b->id];
        });
        return $tickets;
    }
}
