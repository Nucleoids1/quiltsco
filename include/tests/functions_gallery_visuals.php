<?php

declare(strict_types=1);

require_once __DIR__ . '/_functions_test_helpers.php';
require_once __DIR__ . '/../functions/general.php';
require_once __DIR__ . '/../functions/member_portrait.php';
require_once __DIR__ . '/../functions/pages.php';
require_once __DIR__ . '/../functions/quilt_information.php';

$portrait = memberPortrait('QuiltCheck', 0, 80, 60);
assertContains('>QC</span>', $portrait, 'Mixed case names supply both initials.');
assertFalse(str_contains($portrait, '?g=thumb'), 'No blank thumbnail is requested.');
assertContains('>B</span>', memberPortrait('Blue', null, 80, 60), 'Single names supply an initial.');
assertContains('>BB</span>', memberPortrait('blue-bird', 0, 80, 60), 'Hyphens separate initials.');
assertContains('thumb&amp;i=9', memberPortrait('Blue', 9, 80, 60), 'Keep the uploaded portrait.');
assertContains('Blue &amp; Gold', memberPortrait('Blue & Gold', 9, 80, 60), 'Escape portrait labels.');

function renderGallery(bool $finished, int $page, int $pageCount = 2): string
{
    $GLOBALS['highlight'] = $finished ? 'finished' : 'quilts';
    $GLOBALS['auth'] = ['create_quilt' => false];
    $_page = $page;
    $quiltsRows = [[
        'id' => 7, 'name' => 'Stars & Stripes', 'quilt_width' => 3, 'quilt_height' => 2,
        'tile_width' => 160, 'tile_height' => 160, 'level' => 1, 'show_all' => 0,
        'side_pixels' => 15, 'work_on_all' => 1, 'photographs_allowed' => 0, 'start_anywhere' => 1,
        'edge_wrap' => 0, 'moderated' => 0, 'posted_on' => '2026-01-01 00:00:00', 'modified_on' => '2026-01-02 00:00:00',
        'stats' => ['completed' => $finished ? 6 : 3, 'pending' => $finished ? 0 : 1, 'seconds' => 7200, 'artists' => 1],
    ]];
    ob_start();
    include __DIR__ . '/../parts/quilt_gallery.php';
    return ob_get_clean();
}
$html = renderGallery(true, 1);
assertContains('gallery-pages', $html, 'Multiple pages offer navigation.');
assertFalse(str_contains(renderGallery(true, 1, 1), 'gallery-pages'), 'A single page needs no navigation.');
assertContains('Browse open quilts', $html, 'The landing page explains participation.');
assertContains('href="?s=quilts"', $html, 'The invitation goes to the pending quilts.');
assertContains('Stars &amp; Stripes', $html, 'Escape quilt titles.');
assertContains('value="6" max="6"', $html, 'The gallery shows actual completion.');
assertContains('Intermediate', $html, 'Show the difficulty.');
assertContains('1 artist', $html, 'Show an artist count.');
assertContains('quilt-rules-7', $html, 'Render rules inside the disclosure.');
assertFalse(str_contains(renderGallery(true, 2), 'gallery-intro'), 'Do not repeat the invitation on later pages.');
$active = renderGallery(false, 1);
assertContains('3 of 6 tiles', $active, 'Active quilts preserve partial progress.');
assertContains('1 tile checked out', $active, 'The reservation count remains visible.');
assertContains('50%', $active, 'Show the percentage.');
assertContains('href="?s=quilt&amp;i=7"', $active, 'The artwork opens its quilt.');
finishTest('functions_gallery_visuals.php');

