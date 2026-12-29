<?php

declare(strict_types=1);

require_once __DIR__ . '/_show_database_test_helpers.php';

assertShowDatabaseFileContract('finished.php', ['Quilts::countFinished' => 1, 'Quilts::selectFinishedPage' => 1]);

finishTest('show_finished_database.php');
