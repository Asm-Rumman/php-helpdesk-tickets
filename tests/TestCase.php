<?php
declare(strict_types=1);

namespace Helpdesk\Tests;

use Throwable;

/** Tiny dependency-free test base class (no PHPUnit needed). */
abstract class TestCase
{
    public int $assertions = 0;

    protected function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->assertions++;
        if ($expected !== $actual) {
            throw new \RuntimeException(sprintf('%s Expected %s but got %s',
                $message, var_export($expected, true), var_export($actual, true)));
        }
    }

    protected function assertTrue(bool $condition, string $message = 'Expected true'): void
    {
        $this->assertions++;
        if (!$condition) {
            throw new \RuntimeException($message);
        }
    }

    protected function assertContains(string $needle, string $haystack): void
    {
        $this->assertions++;
        if (!str_contains($haystack, $needle)) {
            throw new \RuntimeException("Expected to find '$needle' in: $haystack");
        }
    }

    /** @param class-string<Throwable> $class */
    protected function assertThrows(string $class, callable $fn, ?string $messagePart = null): void
    {
        $this->assertions++;
        try {
            $fn();
        } catch (Throwable $e) {
            if (!$e instanceof $class) {
                throw new \RuntimeException('Wrong exception type: ' . get_class($e));
            }
            if ($messagePart !== null && !str_contains($e->getMessage(), $messagePart)) {
                throw new \RuntimeException("Exception message '{$e->getMessage()}' lacks '$messagePart'");
            }
            return;
        }
        throw new \RuntimeException("Expected $class to be thrown");
    }

    protected function tempFile(): string
    {
        $path = sys_get_temp_dir() . '/helpdesk_test_' . bin2hex(random_bytes(6)) . '.json';
        register_shutdown_function(static function () use ($path): void {
            @unlink($path);
            @unlink($path . '.tmp');
        });
        return $path;
    }
}
