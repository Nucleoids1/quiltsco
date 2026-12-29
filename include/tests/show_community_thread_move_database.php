<?php

declare(strict_types=1);

require_once __DIR__ . '/_show_database_test_helpers.php';

assertShowDatabaseFileContract('community_thread_move.php', ['CommunityForums::selectActiveGroupedBySection' => 1, 'CommunitySections::selectActiveByCommunityOrdered' => 1, 'CommunityThreads::findThreadContextForDisplay' => 1]);

assertContains("makePostLink('?a=community_thread_move", file_get_contents(dirname(__DIR__) . '/show/community_thread_move.php'), 'Move targets submit a POST form with a token.');

finishTest('show_community_thread_move_database.php');
