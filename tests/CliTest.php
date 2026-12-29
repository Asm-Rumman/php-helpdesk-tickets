<?php
declare(strict_types=1);

namespace Helpdesk\Tests;

use Helpdesk\Cli;
use Helpdesk\TicketRepository;
use Helpdesk\TicketService;

final class CliTest extends TestCase
{
    /** @return array{0:int,1:string,2:string} exit code, stdout, stderr */
    private function run(string $file, array $argv): array
    {
        $out = fopen('php://memory', 'w+');
        $err = fopen('php://memory', 'w+');
        $cli = new Cli(new TicketService(new TicketRepository($file)), $out, $err);
        $code = $cli->run($argv);
        rewind($out);
        rewind($err);
        return [$code, stream_get_contents($out), stream_get_contents($err)];
    }

    public function testAddListShowFlow(): void
    {
        $file = $this->tempFile();
        [$code, $out] = $this->run($file, ['add', 'Printer jam', '--by', 'Rina', '--priority', 'high']);
        $this->assertSame(0, $code);
        $this->assertContains('Created ticket #1', $out);
        [, $out] = $this->run($file, ['list']);
        $this->assertContains('Printer jam', $out);
        [, $out] = $this->run($file, ['show', '1']);
        $this->assertContains('Requester : Rina', $out);
    }

    public function testStatusAssignNotePriority(): void
    {
        $file = $this->tempFile();
        $this->run($file, ['add', 'VPN', '--by', 'Sara']);
        [$code, $out] = $this->run($file, ['status', '1', 'in_progress']);
        $this->assertSame(0, $code);
        $this->assertContains('in_progress', $out);
        [, $out] = $this->run($file, ['assign', '1', 'Karim']);
        $this->assertContains('assigned to Karim', $out);
        [, $out] = $this->run($file, ['note', '1', 'Reset token']);
        $this->assertContains('Added note 1', $out);
        [, $out] = $this->run($file, ['priority', '1', 'urgent']);
        $this->assertContains('urgent', $out);
    }

    public function testErrorsReturnNonZero(): void
    {
        $file = $this->tempFile();
        [$code, , $err] = $this->run($file, ['show', 'abc']);
        $this->assertSame(1, $code);
        $this->assertContains('positive ticket id', $err);
        [$code, , $err] = $this->run($file, ['add', 'No requester']);
        $this->assertSame(1, $code);
        $this->assertContains('Requester', $err);
        [$code, , $err] = $this->run($file, ['add', 'X', '--bogus', '1']);
        $this->assertSame(1, $code);
        $this->assertContains('Unknown option', $err);
        [$code] = $this->run($file, ['frobnicate']);
        $this->assertSame(2, $code);
    }

    public function testStatsAndHelp(): void
    {
        $file = $this->tempFile();
        $this->run($file, ['add', 'One', '--by', 'A']);
        [, $out] = $this->run($file, ['stats']);
        $this->assertContains('Total tickets     : 1', $out);
        [$code, $out] = $this->run($file, ['help']);
        $this->assertSame(0, $code);
        $this->assertContains('Usage:', $out);
    }
}
