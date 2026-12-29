<?php

declare(strict_types=1);

require_once __DIR__ . '/_show_database_test_helpers.php';

assertShowDatabaseFileContract('community.php', ['Community::selectPrimaryKey' => 1, 'CommunityForums::selectActiveGroupedBySection' => 1, 'CommunityPermissions::selectDistinctUserIdsByCommunity' => 1, 'CommunitySections::selectActiveByCommunityOrdered' => 1, 'CommunityThreads::countUnreadByForum' => 1, 'Members::selectDisplayByIds' => 1]);

finishTest('show_community_database.php');
