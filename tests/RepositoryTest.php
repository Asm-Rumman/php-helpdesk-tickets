<?php
declare(strict_types=1);

namespace Helpdesk\Tests;

use Helpdesk\Priority;
use Helpdesk\Status;
use Helpdesk\Ticket;
use Helpdesk\TicketRepository;
use Helpdesk\ValidationException;

final class RepositoryTest extends TestCase
{
    public function testMissingFileGivesEmptyList(): void
    {
        $repo = new TicketRepository($this->tempFile());
        $this->assertSame([], $repo->all());
        $this->assertSame(1, $repo->nextId());
    }

    public function testSaveAndFind(): void
    {
        $repo = new TicketRepository($this->tempFile());
        $t = new Ticket(1, 'VPN down', 'Sara', Priority::Urgent, Status::Open, 'a', 'a');
        $repo->save($t);
        $this->assertSame('VPN down', $repo->find(1)?->title);
        $this->assertSame(2, $repo->nextId());
        $this->assertSame(null, $repo->find(99));
    }

    public function testSaveReplacesExistingTicket(): void
    {
        $repo = new TicketRepository($this->tempFile());
        $t = new Ticket(1, 'A', 'B', Priority::Low, Status::Open, 'a', 'a');
        $repo->save($t);
        $repo->save($t->withStatus(Status::Closed, 'b'));
        $this->assertSame(1, count($repo->all()));
        $this->assertSame(Status::Closed, $repo->find(1)?->status);
    }

    public function testCorruptFileIsReported(): void
    {
        $path = $this->tempFile();
        file_put_contents($path, '{not json');
        $repo = new TicketRepository($path);
        $this->assertThrows(ValidationException::class, fn() => $repo->all(), 'not valid JSON');
    }

    public function testUnicodeSurvivesRoundTrip(): void
    {
        $repo = new TicketRepository($this->tempFile());
        $repo->save(new Ticket(1, 'ইন্টারনেট সমস্যা', 'রিনা', Priority::Normal, Status::Open, 'a', 'a'));
        $this->assertSame('ইন্টারনেট সমস্যা', $repo->find(1)?->title);
    }
}
