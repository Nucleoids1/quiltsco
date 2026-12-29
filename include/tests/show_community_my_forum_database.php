<?php

declare(strict_types=1);

require_once __DIR__ . '/_show_database_test_helpers.php';

assertShowDatabaseFileContract('community_my_forum.php', ['Community::selectPrimaryKey' => 1, 'CommunityForums::selectActiveGroupedBySection' => 1, 'CommunitySections::selectActiveByCommunity' => 1, 'CommunityThreads::selectRecentForViewer' => 1, 'Members::selectDisplayByIds' => 1]);

finishTest('show_community_my_forum_database.php');
