<?php

declare(strict_types=1);

require_once __DIR__ . '/_functions_test_helpers.php';
require_once __DIR__ . '/../functions/diagnostics.php';
require_once __DIR__ . '/../functions/general.php';
require_once __DIR__ . '/../functions/csrf.php';

// Exercise only the logging methods. No site configuration or connection is needed.
foreach (['SQL_HOST', 'SQL_LOGIN', 'SQL_PASSWORD'] as $name) {
    if (!defined($name)) {
        define($name, '');
    }
}
require_once __DIR__ . '/../classes/Connectors/mysql.php';

$sink = tempnam(sys_get_temp_dir(), 'quiltsco-log-');
if ($sink === false) {
    throw new RuntimeException('Could not create a test log.');
}
$oldLog = ini_get('error_log');
$oldServer = $_SERVER;
$oldPost = $_POST;
$oldLevel = error_reporting(E_ALL);
try {
    if (ini_set('error_log', $sink) === false) {
        throw new RuntimeException('Could not redirect test diagnostics.');
    }
    $sample = 'sample-private-value';
    $_SERVER['REQUEST_URI'] = '/?sample=' . $sample;
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REMOTE_ADDR'] = '192.0.2.1';
    $_POST = [];
    myErrorHandler(E_USER_NOTICE, $sample, __FILE__, 77);
    assertFalse(csrfCheck(true), 'Missing form token is rejected.');

    $connector = (new ReflectionClass(Connectors\Mysql::class))->newInstanceWithoutConstructor();
    $connection = (object) ['errno' => 1064, 'error' => $sample];
    $connector->sendError(false, [$sample]);
    $connector->sendErrorMessage($connection, $sample, [$sample]);
    assertFalse($connector->checkPrepare(false, $connection, $sample, [$sample]), 'Preparation failure is propagated.');

    $log = file_get_contents($sink);
    assertTrue(is_string($log) && $log !== '', 'Logging remains enabled.');
    assertFalse(str_contains($log, $sample), 'Request data, error text, SQL and bound values stay out of the log.');
    assertFalse(str_contains($log, '192.0.2.1'), 'The CSRF diagnostic omits the client address.');
    assertContains('functions_diagnostics.php:77', $log, 'PHP diagnostics retain the code location.');
    assertContains('CSRF validation failed', $log, 'The reason for rejection is logged.');
    assertContains('MySQL execution failed', $log, 'Execution failure is logged.');
    assertContains('MySQL prepare failed', $log, 'Prepare failure is logged.');
    assertContains('code 1064', $log, 'The numeric database error is logged.');
} finally {
    ini_set('error_log', $oldLog);
    error_reporting($oldLevel);
    $_SERVER = $oldServer;
    $_POST = $oldPost;
    unlink($sink);
}

finishTest('functions_diagnostics.php');
