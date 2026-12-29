<?php
declare(strict_types=1);

namespace Helpdesk;

/** A single helpdesk ticket (immutable value object; changes return a new copy). */
final class Ticket
{
    /** @param string[] $notes */
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $requester,
        public readonly Priority $priority,
        public readonly Status $status,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly ?string $assignee = null,
        public readonly array $notes = [],
    ) {
    }

    public function withStatus(Status $status, string $when): self
    {
        return new self($this->id, $this->title, $this->requester, $this->priority,
            $status, $this->createdAt, $when, $this->assignee, $this->notes);
    }

    public function withAssignee(?string $assignee, string $when): self
    {
        return new self($this->id, $this->title, $this->requester, $this->priority,
            $this->status, $this->createdAt, $when, $assignee, $this->notes);
    }

    public function withPriority(Priority $priority, string $when): self
    {
        return new self($this->id, $this->title, $this->requester, $priority,
            $this->status, $this->createdAt, $when, $this->assignee, $this->notes);
    }

    public function withNote(string $note, string $when): self
    {
        $notes = $this->notes;
        $notes[] = $note;
        return new self($this->id, $this->title, $this->requester, $this->priority,
            $this->status, $this->createdAt, $when, $this->assignee, $notes);
    }

    public function isActive(): bool
    {
        return $this->status !== Status::Closed && $this->status !== Status::Resolved;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'requester' => $this->requester,
            'priority' => $this->priority->value,
            'status' => $this->status->value,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'assignee' => $this->assignee,
            'notes' => $this->notes,
        ];
    }

    public static function fromArray(array $data): self
    {
        foreach (['id', 'title', 'requester', 'priority', 'status', 'created_at', 'updated_at'] as $key) {
            if (!array_key_exists($key, $data)) {
                throw new ValidationException("Ticket data is missing the '$key' field.");
            }
        }
        $priority = Priority::tryFrom((string)$data['priority']);
        $status = Status::tryFrom((string)$data['status']);
        if ($priority === null || $status === null) {
            throw new ValidationException('Ticket data has an unknown priority or status.');
        }
        return new self(
            (int)$data['id'],
            (string)$data['title'],
            (string)$data['requester'],
            $priority,
            $status,
            (string)$data['created_at'],
            (string)$data['updated_at'],
            isset($data['assignee']) ? (string)$data['assignee'] : null,
            array_values(array_map('strval', $data['notes'] ?? [])),
        );
    }
}
