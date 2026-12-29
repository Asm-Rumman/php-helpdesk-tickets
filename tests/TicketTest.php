<?php
declare(strict_types=1);

namespace Helpdesk\Tests;

use Helpdesk\Priority;
use Helpdesk\Status;
use Helpdesk\Ticket;
use Helpdesk\ValidationException;

final class TicketTest extends TestCase
{
    private function sample(): Ticket
    {
        return new Ticket(1, 'Printer jam', 'Rina', Priority::High, Status::Open, '2026-01-01T00:00:00Z', '2026-01-01T00:00:00Z');
    }

    public function testRoundTripThroughArray(): void
    {
        $t = $this->sample()->withAssignee('Karim', 'x')->withNote('checked tray', 'y');
        $copy = Ticket::fromArray($t->toArray());
        $this->assertSame($t->toArray(), $copy->toArray());
    }

    public function testWithersDoNotMutateOriginal(): void
    {
        $t = $this->sample();
        $t2 = $t->withStatus(Status::InProgress, '2026-01-02T00:00:00Z');
        $this->assertSame(Status::Open, $t->status);
        $this->assertSame(Status::InProgress, $t2->status);
        $this->assertSame('2026-01-02T00:00:00Z', $t2->updatedAt);
    }

    public function testFromArrayRejectsMissingField(): void
    {
        $this->assertThrows(ValidationException::class, fn() => Ticket::fromArray(['id' => 1]), 'missing');
    }

    public function testFromArrayRejectsUnknownStatus(): void
    {
        $data = $this->sample()->toArray();
        $data['status'] = 'banana';
        $this->assertThrows(ValidationException::class, fn() => Ticket::fromArray($data), 'unknown');
    }

    public function testStatusTransitions(): void
    {
        $this->assertTrue(Status::Open->canMoveTo(Status::InProgress));
        $this->assertTrue(!Status::Open->canMoveTo(Status::Resolved));
        $this->assertTrue(Status::Closed->canMoveTo(Status::Open));
        $this->assertTrue(!Status::Closed->canMoveTo(Status::Resolved));
    }

    public function testIsActive(): void
    {
        $this->assertTrue($this->sample()->isActive());
        $this->assertTrue(!$this->sample()->withStatus(Status::Closed, 'x')->isActive());
    }
}
