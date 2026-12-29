<?php
declare(strict_types=1);

namespace Helpdesk;

/** Builds plain-text tables and summary statistics. */
final class Report
{
    /** @param Ticket[] $tickets */
    public static function table(array $tickets): string
    {
        if ($tickets === []) {
            return "No tickets found.\n";
        }
        $rows = [['ID', 'PRIORITY', 'STATUS', 'ASSIGNEE', 'REQUESTER', 'TITLE']];
        foreach ($tickets as $t) {
            $rows[] = [(string)$t->id, $t->priority->value, $t->status->value,
                $t->assignee ?? '-', $t->requester, $t->title];
        }
        $widths = [];
        foreach ($rows as $row) {
            foreach ($row as $i => $cell) {
                $widths[$i] = max($widths[$i] ?? 0, mb_strlen($cell));
            }
        }
        $out = '';
        foreach ($rows as $n => $row) {
            $cells = [];
            foreach ($row as $i => $cell) {
                $cells[] = $cell . str_repeat(' ', $widths[$i] - mb_strlen($cell));
            }
            $out .= rtrim(implode('  ', $cells)) . "\n";
            if ($n === 0) {
                $out .= str_repeat('-', array_sum($widths) + 2 * (count($widths) - 1)) . "\n";
            }
        }
        return $out;
    }

    public static function detail(Ticket $t): string
    {
        $lines = [
            "Ticket #{$t->id}: {$t->title}",
            "  Requester : {$t->requester}",
            "  Priority  : {$t->priority->value}",
            "  Status    : {$t->status->value}",
            '  Assignee  : ' . ($t->assignee ?? '(unassigned)'),
            "  Created   : {$t->createdAt}",
            "  Updated   : {$t->updatedAt}",
        ];
        if ($t->notes === []) {
            $lines[] = '  Notes     : (none)';
        } else {
            $lines[] = '  Notes     :';
            foreach ($t->notes as $i => $note) {
                $lines[] = sprintf('    %d. %s', $i + 1, $note);
            }
        }
        return implode("\n", $lines) . "\n";
    }

    /**
     * @param Ticket[] $tickets
     * @return array{total:int, active:int, by_status:array<string,int>, by_priority:array<string,int>, unassigned_active:int, avg_age_hours:float}
     */
    public static function stats(array $tickets, string $now): array
    {
        $byStatus = array_fill_keys(array_map(static fn(Status $s) => $s->value, Status::cases()), 0);
        $byPriority = array_fill_keys(array_map(static fn(Priority $p) => $p->value, Priority::cases()), 0);
        $active = 0;
        $unassigned = 0;
        $ageSum = 0;
        $ageCount = 0;
        $nowTs = strtotime($now);
        foreach ($tickets as $t) {
            $byStatus[$t->status->value]++;
            $byPriority[$t->priority->value]++;
            if ($t->isActive()) {
                $active++;
                if ($t->assignee === null) {
                    $unassigned++;
                }
                $created = strtotime($t->createdAt);
                if ($created !== false && $nowTs !== false) {
                    $ageSum += max(0, $nowTs - $created);
                    $ageCount++;
                }
            }
        }
        return [
            'total' => count($tickets),
            'active' => $active,
            'by_status' => $byStatus,
            'by_priority' => $byPriority,
            'unassigned_active' => $unassigned,
            'avg_age_hours' => $ageCount === 0 ? 0.0 : round($ageSum / $ageCount / 3600, 1),
        ];
    }

    public static function statsText(array $stats): string
    {
        $out = "Helpdesk summary\n----------------\n";
        $out .= "Total tickets     : {$stats['total']}\n";
        $out .= "Active tickets    : {$stats['active']} (open or in progress)\n";
        $out .= "Unassigned active : {$stats['unassigned_active']}\n";
        $out .= "Avg active age    : {$stats['avg_age_hours']} hours\n";
        $out .= "By status:\n";
        foreach ($stats['by_status'] as $k => $v) {
            $out .= sprintf("  %-12s %d\n", $k, $v);
        }
        $out .= "By priority:\n";
        foreach ($stats['by_priority'] as $k => $v) {
            $out .= sprintf("  %-12s %d\n", $k, $v);
        }
        return $out;
    }
}
