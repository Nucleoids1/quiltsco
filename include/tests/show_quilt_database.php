<?php

declare(strict_types=1);

require_once __DIR__ . '/_show_database_test_helpers.php';

assertShowDatabaseFileContract('quilt.php', ['Quilts::findMetadataById' => 1]);
$page = file_get_contents(__DIR__ . '/../show/quilt.php');
assertSameValue(['Quilts::findMetadataById' => 1], extractShowDatabaseCalls($page), 'Only the quilt metadata is read directly by the page.');
assertSameValue(1, substr_count($page, 'new QuiltGrid('), 'The page creates one grid for the whole quilt.');
assertContains('tileIsAvailable($quiltsRow[\'id\'], $x, $y, $zoom, 0, $grid)', $page, 'Every cell uses the shared grid.');

finishTest('show_quilt_database.php');
