<?php

declare(strict_types=1);

require_once __DIR__ . '/_show_database_test_helpers.php';

assertShowDatabaseFileContract('tiles_completed.php', ['Tiles::countByUserNotDeleted' => 1, 'Tiles::selectTilePageByUser' => 1]);

finishTest('show_tiles_completed_database.php');
