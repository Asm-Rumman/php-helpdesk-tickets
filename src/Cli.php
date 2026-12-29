<?php
declare(strict_types=1);

namespace Helpdesk;

/** Command-line front end. Returns an exit code and writes to the given streams. */
final class Cli
{
    /** @param resource $out @param resource $err */
    public function __construct(
        private readonly TicketService $service,
        private $out = STDOUT,
        private $err = STDERR,
    ) {
    }

    /** @param string[] $argv arguments after the script name */
    public function run(array $argv): int
    {
        $command = $argv[0] ?? 'help';
        $args = array_slice($argv, 1);
        try {
            switch ($command) {
                case 'add':
                    $opts = $this->options($args, ['priority', 'by']);
                    $title = $opts['_'][0] ?? '';
                    $t = $this->service->create($title, $opts['by'] ?? '', $opts['priority'] ?? 'normal');
                    $this->say("Created ticket #{$t->id}: {$t->title}");
                    return 0;
                case 'list':
                    $opts = $this->options($args, ['status', 'assignee', 'search']);
                    $tickets = $this->service->list($opts['status'] ?? null, $opts['assignee'] ?? null, $opts['search'] ?? null);
                    $this->write(Report::table($tickets));
                    return 0;
                case 'show':
                    $this->write(Report::detail($this->service->get($this->id($args))));
                    return 0;
                case 'status':
                    $t = $this->service->changeStatus($this->id($args), $args[1] ?? '');
                    $this->say("Ticket #{$t->id} is now {$t->status->value}.");
                    return 0;
                case 'assign':
                    $t = $this->service->assign($this->id($args), $args[1] ?? '');
                    $this->say("Ticket #{$t->id} assigned to {$t->assignee}.");
                    return 0;
                case 'priority':
                    $t = $this->service->setPriority($this->id($args), $args[1] ?? '');
                    $this->say("Ticket #{$t->id} priority is now {$t->priority->value}.");
                    return 0;
                case 'note':
                    $t = $this->service->addNote($this->id($args), $args[1] ?? '');
                    $this->say('Added note ' . count($t->notes) . " to ticket #{$t->id}.");
                    return 0;
                case 'stats':
                    $stats = Report::stats(array_values($this->service->list()), gmdate('Y-m-d\TH:i:s\Z'));
                    $this->write(Report::statsText($stats));
                    return 0;
                case 'help':
                case '--help':
                case '-h':
                    $this->write($this->usage());
                    return 0;
                default:
                    fwrite($this->err, "Unknown command '$command'.\n\n" . $this->usage());
                    return 2;
            }
        } catch (ValidationException $e) {
            fwrite($this->err, 'Error: ' . $e->getMessage() . "\n");
            return 1;
        }
    }

    private function id(array $args): int
    {
        $raw = $args[0] ?? '';
        if (!preg_match('/^\d+$/', $raw) || (int)$raw < 1) {
            throw new ValidationException("A positive ticket id is required (got '$raw').");
        }
        return (int)$raw;
    }

    /**
     * Parse --name value pairs; everything else goes into '_'.
     *
     * @param string[] $args @param string[] $allowed
     * @return array<string, mixed>
     */
    private function options(array $args, array $allowed): array
    {
        $result = ['_' => []];
        for ($i = 0; $i < count($args); $i++) {
            $arg = $args[$i];
            if (str_starts_with($arg, '--')) {
                $name = substr($arg, 2);
                if (!in_array($name, $allowed, true)) {
                    throw new ValidationException("Unknown option --$name.");
                }
                if (!array_key_exists($i + 1, $args)) {
                    throw new ValidationException("Option --$name needs a value.");
                }
                $result[$name] = $args[++$i];
            } else {
                $result['_'][] = $arg;
            }
        }
        return $result;
    }

    private function say(string $text): void
    {
        $this->write($text . "\n");
    }

    private function write(string $text): void
    {
        fwrite($this->out, $text);
    }

    public function usage(): string
    {
        return <<<TXT
Helpdesk - a small ticket manager

Usage: php bin/helpdesk <command> [arguments]

Commands:
  add "<title>" --by "<requester>" [--priority low|normal|high|urgent]
  list [--status S] [--assignee NAME] [--search TEXT]
  show <id>
  status <id> <open|in_progress|resolved|closed>
  assign <id> "<name>"
  priority <id> <low|normal|high|urgent>
  note <id> "<text>"
  stats
  help

Set HELPDESK_FILE to use a different data file (default: data/tickets.json).

TXT;
    }
}
