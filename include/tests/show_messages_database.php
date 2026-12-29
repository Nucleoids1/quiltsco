<?php

declare(strict_types=1);

require_once __DIR__ . '/_show_database_test_helpers.php';

assertShowDatabaseFileContract('messages.php', ['Members::findByUsername' => 1, 'Messages::countConversationVisibleToUser' => 1, 'Messages::markConversationViewed' => 1, 'Messages::sqlRead' => 1, 'MessagesEmail::deleteByUserIdAndLinkId' => 1, 'MessagesIndex::countInboxVisibleToUser' => 1, 'MessagesIndex::selectInboxVisibleToUserPage' => 1]);

// The separate security_code image handler stores the challenge.
$form = file_get_contents(dirname(__DIR__) . '/show/messages.php');
assertContains('?s=security_code', $form, 'The message form requests a security challenge.');
assertContains('name="security_code"', $form, 'The challenge response is submitted.');
$action = file_get_contents(dirname(__DIR__) . '/action/messages.php');
assertContains('isSecurityCodeValid($_securityCode)', $action, 'The action validates the challenge.');
assertContains('findWithNotificationByUserId($userId)', $action, 'Notification delivery requires opt-in.');

finishTest('show_messages_database.php');
