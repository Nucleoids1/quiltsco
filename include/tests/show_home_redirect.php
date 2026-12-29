<?php

declare(strict_types=1);

require_once __DIR__ . '/_functions_test_helpers.php';

$index = file_get_contents(dirname(__DIR__, 2) . '/website/index.php');
assertTrue((bool)preg_match('/if\s*\(\$include\s*==\s*\'\'\s*\)\s*\{\s*header\(\'Location: \.\/\?s=finished\'\)/', $index),
    'An empty route takes the visitor to the finished quilt list.');
assertTrue(is_file(dirname(__DIR__) . '/show/finished.php'), 'Landing page exists.');

finishTest('show_home_redirect.php');
