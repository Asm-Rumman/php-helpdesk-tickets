<?php
declare(strict_types=1);

namespace Helpdesk\Tests;

use Helpdesk\TicketRepository;
use Helpdesk\TicketService;
use Helpdesk\ValidationException;
use Helpdesk\Status;

final class ServiceTest extends TestCase
{
    private int $tick = 0;

    private function service(): TicketService
    {
        $this->tick = 0;
        return new TicketService(
            new TicketRepository($this->tempFile()),
            function (): string {
                return sprintf('2026-01-01T00:%02d:00Z', $this->tick++);
            }
        );
    }

    public function testCreateAssignsIncrementingIds(): void
    {
        $s = $this->service();
        $this->assertSame(1, $s->create('One', 'Rina')->id);
        $this->assertSame(2, $s->create('Two', 'Rina')->id);
    }

    public function testCreateValidatesInput(): void
    {
        $s = $this->service();
        $this->assertThrows(ValidationException::class, fn() => $s->create('  ', 'Rina'), 'Title');
        $this->assertThrows(ValidationException::class, fn() => $s->create('Ok', ''), 'Requester');
        $this->assertThrows(ValidationException::class, fn() => $s->create('Ok', 'Rina', 'huge'), 'priority');
        $this->assertThrows(ValidationException::class, fn() => $s->create(str_repeat('x', 121), 'Rina'), 'Title');
    }

    public function testStatusWorkflow(): void
    {
        $s = $this->service();
        $s->create('One', 'Rina');
        $this->assertSame(Status::InProgress, $s->changeStatus(1, 'in_progress')->status);
        $this->assertSame(Status::Resolved, $s->changeStatus(1, 'RESOLVED')->status);
        $this->assertThrows(ValidationException::class, fn() => $s->changeStatus(1, 'in_progress'), 'Cannot move');
        $this->assertThrows(ValidationException::class, fn() => $s->changeStatus(1, 'nope'), 'Unknown status');
    }

    public function testMissingTicketIsReported(): void
    {
        $s = $this->service();
        $this->assertThrows(ValidationException::class, fn() => $s->get(5), 'does not exist');
    }

    public function testAssignPriorityAndNotes(): void
    {
        $s = $this->service();
        $s->create('One', 'Rina');
        $this->assertSame('Karim', $s->assign(1, ' Karim ')->assignee);
        $this->assertSame('urgent', $s->setPriority(1, 'Urgent')->priority->value);
        $this->assertSame(['first'], $s->addNote(1, 'first')->notes);
        $this->assertThrows(ValidationException::class, fn() => $s->addNote(1, ' '), 'Note');
        $this->assertThrows(ValidationException::class, fn() => $s->assign(1, ''), 'Assignee');
    }

    public function testListSortsByPriorityThenAge(): void
    {
        $s = $this->service();
        $s->create('low old', 'A', 'low');
        $s->create('urgent', 'A', 'urgent');
        $s->create('normal', 'A', 'normal');
        $s->create('urgent later', 'A', 'urgent');
        $titles = array_map(fn($t) => $t->title, $s->list());
        $this->assertSame(['urgent', 'urgent later', 'normal', 'low old'], $titles);
    }

    public function testListFilters(): void
    {
        $s = $this->service();
        $s->create('Wifi slow', 'Rina');
        $s->create('Laptop battery', 'Sara');
        $s->assign(2, 'Karim');
        $s->addNote(1, 'Router restarted');
        $this->assertSame(1, count($s->list(null, 'karim')));
        $this->assertSame(1, count($s->list(null, null, 'router')));
        $this->assertSame(1, count($s->list(null, null, 'SARA')));
        $this->assertSame(2, count($s->list('open')));
        $this->assertSame(0, count($s->list('closed')));
        $this->assertThrows(ValidationException::class, fn() => $s->list('weird'), 'Unknown status');
    }
}
