<?php

declare(strict_types=1);

namespace DatabasesSchemes {
    class PrimaryKey
    {
        public array $queries = [];
        public function sqlReadRow(string $sql, array $args): array
        {
            $this->queries[] = $sql;
            \assertSameValue(substr_count($sql, '?'), count($args), 'The query binds every parameter.');
            return ['parameters' => $args];
        }
    }
    class PrimaryKeyComposite extends PrimaryKey {}
}

namespace {
    require_once __DIR__ . '/_functions_test_helpers.php';
    require_once __DIR__ . '/../classes/Databases/Members.php';
    require_once __DIR__ . '/../classes/Databases/ImagesHashes.php';
    $members = new \Databases\Members();
    $result = $members->navigationCounts(12);
    assertSameValue(array_fill(0, 7, 12), $result['parameters'], 'All navigation counts refer to this viewer.');
    assertSameValue(1, count($members->queries), 'Navigation requires one database round trip.');
    $duplicates = new \Databases\ImagesHashes();
    $duplicates->findDuplicate('test', 15);
    assertSameValue(1, count($duplicates->queries), 'Check all three stored formats in one request.');
    foreach (['full_hash', 'original_hash', 'thumb_hash'] as $field) {
        assertContains($field, $duplicates->queries[0], 'Check ' . $field . ' for duplicate images.');
    }
    $header = file_get_contents(__DIR__ . '/../parts/header.php');
    assertSameValue(1, substr_count($header, '->navigationCounts('), 'The page header uses the combined query.');
    assertFalse(str_contains($header, '<style>'), 'The common stylesheet can be cached separately.');
    assertContains('csrfGetToken()', $header, 'The CSRF token stays in the dynamic page.');
    foreach (['styles/quiltsco.css', 'javascript/quiltsco.js'] as $asset) {
        assertTrue(is_file(dirname(__DIR__, 2) . '/website/' . $asset), 'Static asset exists on disk.');
        assertContains($asset . '?v=', $header, 'Updated assets have a new URL.');
    }
    // Render the guest header to exercise the mobile controls and actual notice markup.
    function language(): string { return 'english'; }
    function server(string $key): string { return ''; }
    function csrfGetToken(): string { return 'test'; }
    function makeLink(string $url, string $label, string $class = ''): string { return $label; }
    $GLOBALS['auth'] = ['id' => 0];
    $GLOBALS['highlight'] = 'finished';
    foreach (['Login Successful' => 'notice_good', 'Tile Uploaded' => 'notice_good', 'Login Failed' => 'notice_error'] as $_notice => $style) {
        ob_start();
        include __DIR__ . '/../parts/header.php';
        $html = ob_get_clean();
        assertContains('width=device-width', $html, 'Use the device viewport.');
        assertContains('aria-controls="account-panel"', $html, 'The mobile login toggle points to its panel.');
        assertContains('id="account-panel"', $html, 'The login panel is present.');
        assertContains('class="' . $style . '">' . $_notice, $html, 'Distinguish successful actions from errors.');
    }
    finishTest('functions_request_performance.php');
}
