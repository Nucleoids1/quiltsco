<?php

declare(strict_types=1);

require_once __DIR__ . '/_show_database_test_helpers.php';

assertShowDatabaseFileContract('tracker_bugs.php', ['TrackerBugs::findByFilters' => 1, 'TrackerBugsCategories::findAllOrderedById' => 1, 'TrackerBugsStatus::findAllOrderedById' => 1, 'Members::selectDisplayByIds' => 1]);

finishTest('show_tracker_bugs_database.php');
