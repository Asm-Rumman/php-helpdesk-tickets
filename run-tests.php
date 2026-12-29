<?php
declare(strict_types=1);

// Dependency-free test runner: php run-tests.php
require __DIR__ . '/src/Autoload.php';
require __DIR__ . '/tests/TestCase.php';

$passed = 0;
$failed = 0;
$assertions = 0;

foreach (glob(__DIR__ . '/tests/*Test.php') as $file) {
    require_once $file;
    $class = 'Helpdesk\\Tests\\' . basename($file, '.php');
    foreach (get_class_methods($class) as $method) {
        if (!str_starts_with($method, 'test')) {
            continue;
        }
        $case = new $class();
        try {
            $case->$method();
            $passed++;
            echo "  PASS  $class::$method\n";
        } catch (Throwable $e) {
            $failed++;
            echo "  FAIL  $class::$method\n        " . $e->getMessage() . "\n";
        }
        $assertions += $case->assertions;
    }
}

echo "\n$passed passed, $failed failed, $assertions assertions\n";
exit($failed === 0 ? 0 : 1);
