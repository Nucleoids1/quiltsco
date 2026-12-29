<?php

declare(strict_types=1);

require_once __DIR__ . '/_functions_test_helpers.php';
require_once __DIR__ . '/../functions/general.php';
define('THUMB_WIDTH', 160);
define('THUMB_HEIGHT', 120);
$_GET = [];

chdir(dirname(__DIR__, 2) . '/website');
ob_start();
require __DIR__ . '/../graphic/full.php';
$jpeg = ob_get_clean();
$info = getimagesizefromstring($jpeg);
assertSameValue('image/jpeg', $info['mime'] ?? '', 'Missing images return a valid JPEG placeholder.');
assertSameValue([THUMB_WIDTH, THUMB_HEIGHT], [$info[0], $info[1]], 'Placeholder has the configured size.');
finishTest('graphic_full.php');
