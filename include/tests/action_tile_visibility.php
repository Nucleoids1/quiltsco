<?php

declare(strict_types=1);

require_once __DIR__ . '/_functions_test_helpers.php';

$path = dirname(__DIR__) . '/action/tile_visibility.php';
assertTrue(is_file($path), 'tile_visibility.php action exists.');

$lintOutput = [];
$lintExitCode = 0;
exec('php -l ' . escapeshellarg($path), $lintOutput, $lintExitCode);
assertSameValue(0, $lintExitCode, 'tile_visibility.php passes php -l syntax check.');

$contents = file_get_contents($path);
assertTrue($contents !== false, 'tile_visibility.php is readable.');
if ($contents !== false) {
    assertContains("postInt('visibility', 2, true)", $contents, 'Read signed POST values with an out-of-range sentinel.');
    assertFalse(str_contains($contents, "getInt('visibility'"), 'An ordinary GET link cannot change visibility.');
    assertContains('in_array($_visibility, array(-1, 0, 1), true)', $contents, 'Only supported values are accepted.');
}

finishTest('action_tile_visibility.php');
