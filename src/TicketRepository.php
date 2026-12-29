<?php
declare(strict_types=1);

namespace Helpdesk;

/** Stores tickets in a JSON file. Writes are atomic (temp file + rename). */
final class TicketRepository
{
    public function __construct(private readonly string $path)
    {
    }

    /** @return Ticket[] keyed by id */
    public function all(): array
    {
        if (!is_file($this->path)) {
            return [];
        }
        $raw = file_get_contents($this->path);
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new ValidationException('Ticket file is not valid JSON: ' . $this->path);
        }
        $tickets = [];
        foreach ($decoded as $row) {
            $ticket = Ticket::fromArray($row);
            $tickets[$ticket->id] = $ticket;
        }
        ksort($tickets);
        return $tickets;
    }

    public function find(int $id): ?Ticket
    {
        return $this->all()[$id] ?? null;
    }

    public function save(Ticket $ticket): void
    {
        $all = $this->all();
        $all[$ticket->id] = $ticket;
        $this->write($all);
    }

    public function nextId(): int
    {
        $all = $this->all();
        return $all === [] ? 1 : max(array_keys($all)) + 1;
    }

    /** @param Ticket[] $tickets */
    private function write(array $tickets): void
    {
        ksort($tickets);
        $rows = array_map(static fn(Ticket $t) => $t->toArray(), array_values($tickets));
        $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $dir = dirname($this->path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new ValidationException("Cannot create directory: $dir");
        }
        $tmp = $this->path . '.tmp';
        if (file_put_contents($tmp, $json . "\n") === false || !rename($tmp, $this->path)) {
            throw new ValidationException('Could not write ticket file: ' . $this->path);
        }
    }
}
