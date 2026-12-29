<?php
declare(strict_types=1);

namespace Helpdesk\Tests;

use Helpdesk\Priority;
use Helpdesk\Report;
use Helpdesk\Status;
use Helpdesk\Ticket;

final class ReportTest extends TestCase
{
    private function tickets(): array
    {
        return [
            new Ticket(1, 'Wifi slow', 'Rina', Priority::High, Status::Open, '2026-01-01T00:00:00Z', '2026-01-01T00:00:00Z'),
            new Ticket(2, 'Laptop battery', 'Sara', Priority::Low, Status::InProgress, '2026-01-01T02:00:00Z', '2026-01-01T02:00:00Z', 'Karim'),
            new Ticket(3, 'Old issue', 'Tariq', Priority::Normal, Status::Closed, '2025-12-01T00:00:00Z', '2025-12-02T00:00:00Z'),
        ];
    }

    public function testEmptyTable(): void
    {
        $this->assertSame("No tickets found.\n", Report::table([]));
    }

    public function testTableHasHeaderAndRows(): void
    {
        $out = Report::table($this->tickets());
        $this->assertContains('PRIORITY', $out);
        $this->assertContains('Wifi slow', $out);
        $this->assertContains('Karim', $out);
        $this->assertSame(5, count(explode("\n", trim($out))));
    }

    public function testDetailShowsNotes(): void
    {
        $t = $this->tickets()[0]->withNote('Checked router', 'x');
        $out = Report::detail($t);
        $this->assertContains('(unassigned)', $out);
        $this->assertContains('1. Checked router', $out);
    }

    public function testStats(): void
    {
        $stats = Report::stats($this->tickets(), '2026-01-01T04:00:00Z');
        $this->assertSame(3, $stats['total']);
        $this->assertSame(2, $stats['active']);
        $this->assertSame(1, $stats['unassigned_active']);
        $this->assertSame(1, $stats['by_status']['closed']);
        $this->assertSame(1, $stats['by_priority']['high']);
        $this->assertSame(3.0, $stats['avg_age_hours']);
    }

    public function testStatsOnEmptyList(): void
    {
        $stats = Report::stats([], '2026-01-01T00:00:00Z');
        $this->assertSame(0, $stats['total']);
        $this->assertSame(0.0, $stats['avg_age_hours']);
    }
}
