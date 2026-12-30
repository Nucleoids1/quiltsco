<?php

declare(strict_types=1);

require_once __DIR__ . '/_show_database_test_helpers.php';

assertShowDatabaseFileContract('new_complete.php', ['MembersCreate::selectWhereRow' => 1]);

$template = file_get_contents(__DIR__ . '/../show/new_complete.php');
foreach (['pass1', 'pass2'] as $field) {
    preg_match('/<input\b[^>]*\bname="' . $field . '"[^>]*>/i', $template, $input);
    assertContains('type="password"', $input[0] ?? '', 'Mask the ' . $field . ' field during registration.');
    assertContains('autocomplete="new-password"', $input[0] ?? '', 'Mark ' . $field . ' as a new password.');
}

finishTest('show_new_complete_database.php');
