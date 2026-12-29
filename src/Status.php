<?php
declare(strict_types=1);

namespace Helpdesk;

/** Lifecycle states of a ticket. */
enum Status: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Closed = 'closed';

    /** Allowed next states from the current one. */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Open => [self::InProgress, self::Closed],
            self::InProgress => [self::Resolved, self::Open],
            self::Resolved => [self::Closed, self::Open],
            self::Closed => [self::Open],
        };
    }

    public function canMoveTo(Status $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }
}
