<?php

declare(strict_types=1);

require_once __DIR__ . '/_show_database_test_helpers.php';

assertShowDatabaseFileContract('profile.php', [
    'Friends::findByUserIdAndFriendId' => 2,
    'Members::findByUsername' => 1,
    'MembersExtras::findByUserId' => 1,
    'MembersLaston::findByUserId' => 1,
    'Tiles::countVisibleByUser' => 1,
    'Tiles::sumVisibleSecondsByUser' => 1,
]);

$profile = file_get_contents(dirname(__DIR__) . '/show/profile.php');
$renderer = file_get_contents(dirname(__DIR__) . '/functions/profile_work.php');
foreach (['Tiles', 'Graphix'] as $section) {
    assertContains('renderProfile' . $section . '($membersRow[\'id\'], 1)', $profile, 'Pass the resolved artist ID to ' . $section);
}
assertFalse(str_contains($renderer, 'getInt('), 'Embedded sections must not replace the resolved ID from the URL.');
$calls = extractShowDatabaseCalls($renderer);
foreach (['GalleryImages::countByUserId', 'GalleryImages::findPageByUserId', 'Tiles::selectTilePageByUser', 'Tiles::countCachedByUser', 'Tiles::countNonCachedByUser'] as $method) {
    assertTrue(isset($calls[$method]), 'The shared renderer uses ' . $method);
}

finishTest('show_profile_database.php');
