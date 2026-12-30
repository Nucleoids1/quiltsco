<?php
function quiltInformation(array $quiltsRow, array $stats)
{
    $tilesCount = $stats['completed'];
    $secondsCount = $stats['seconds'];
    $distinctCount = $stats['artists'];
    $tilesPendingCount = $stats['pending'];
    echo '<span class="quilt-dates">Started ' . niceDate($quiltsRow['posted_on'], 'F j, Y') . ' and last modified on ' .  niceDate($quiltsRow['modified_on'], 'F j, Y') . '</span><br />' . "\r\n";
    echo 'Dimensions: (' . $quiltsRow['quilt_width'] . ' x ' . $quiltsRow['quilt_height'] . ') tiles @ (' . $quiltsRow['tile_width'] . ' x ' . $quiltsRow['tile_height'] . ') pixels.<br /><br />' . "\r\n";
    $rulesId = 'quilt-rules-' . (int)$quiltsRow['id'];
    echo '<button class="compact-toggle" type="button" aria-controls="' . $rulesId . '" aria-expanded="false" hidden>Quilt rules</button>';
    quiltRuleTable($quiltsRow, $rulesId);
    echo '<br />';
    echo $tilesCount . ' of ' . $quiltsRow['quilt_width'] * $quiltsRow['quilt_height'] . ' (' . round($tilesCount / ($quiltsRow['quilt_width'] * $quiltsRow['quilt_height']) * 100, 2) . '%) tiles completed, representing ' . round($secondsCount / 3600, 2) . ' hours of work by ' . $distinctCount . ($distinctCount == 1 ? ' artist.' : ' artists.') . "\r\n";
    if ($quiltsRow['finished'] == 0) {
        echo 'There ' . ($tilesPendingCount != 1 ? 'are' : 'is') . ' currently ' . $tilesPendingCount . ' tile' . ($tilesPendingCount != 1 ? 's' : '') . ' checked out.';
    }
}

function quiltLevelLabel(int $level): string
{
    return ['Beginner', 'Intermediate', 'Advanced'][$level] ?? 'All levels';
}

function quiltRuleTable(array $quiltsRow, string $rulesId): void
{
    echo '<table class="quilt-rules" id="' . $rulesId . '" style="border-collapse: collapse; border-spacing: 0;">';
    echo '<tr>';
    echo '<td style="width: 200px; padding-right: 5px; text-align: right; white-space: nowrap;">Quilt Level:</td><td style="width: 180px">';
    echo quiltLevelLabel((int)$quiltsRow['level']);
    echo '</td>';
    echo '<td style="width: 200px; padding-right: 5px; text-align: right; white-space: nowrap;">Tiles Visible:</td><td style="width: 300px">';
    echo $quiltsRow['show_all'] == 0 ? 'When Neighbours Are Finished' : '';
    echo $quiltsRow['show_all'] == 1 ? 'Instantly' : '';
    echo $quiltsRow['show_all'] == 2 ? 'When Whole Quilt Is Complete' : '';
    echo '</td>';
    echo '</tr>';
    echo '<tr>';
    echo '<td style="width: 200px; padding-right: 5px; text-align: right; white-space: nowrap;">Side Pixels To Display:</td><td style="width: 180px">' . $quiltsRow['side_pixels'] . '</td>';
    echo '<td style="width: 200px; padding-right: 5px; text-align: right; white-space: nowrap;">Can Work On Tiles:</td><td style="width: 220px;">' . ($quiltsRow['work_on_all'] ? 'Even Ones Next To Your Own' : 'Not Next To Your Own') . '</td>';
    echo '</tr>';
    echo '<tr>';
    echo '<td style="width: 200px; padding-right: 5px; text-align: right; white-space: nowrap;">Photographs Allowed:</td><td style="width: 180px;">' . ($quiltsRow['photographs_allowed'] ? 'Yes' : 'No') . '</td>';
    echo '<td style="width: 200px; padding-right: 5px; text-align: right; white-space: nowrap;">Checkout Tile:</td><td style="width: 220px;">' . ($quiltsRow['start_anywhere'] ? 'Anywhere That\'s Available' : 'Only Next To An Existing Tile') . '</td>';
    echo '</tr>';
    echo '<tr>';
    echo '<td style="width: 200px; padding-right: 5px; text-align: right; white-space: nowrap;">Edge Wrap:</td><td style="width: 180px;">';
    echo $quiltsRow['edge_wrap'] == 0 ? 'No' : '';
    echo $quiltsRow['edge_wrap'] == 1 ? 'Horizontal' : '';
    echo $quiltsRow['edge_wrap'] == 2 ? 'Vertical' : '';
    echo $quiltsRow['edge_wrap'] == 3 ? 'All Edges' : '';
    echo '</td>';
    echo '<td style="width: 200px; padding-right: 5px; text-align: right; white-space: nowrap;">Moderated:</td><td style="width: 220px;">' . ($quiltsRow['moderated'] ? 'Yes' : 'No') . '</td>';
    echo '</tr>';
    echo '</table>' . "\r\n";
}

// Descriptions are text, except for the simple links used by existing quilts.
// Escape first so a literal angle bracket or quote remains visible.
function quiltDescriptionHtml(string $description): string
{
    $text = safeHtml($description);
    return preg_replace(
        '~&lt;a\s+href=(?:&quot;|&#039;)(https?://[^\s]+?)(?:&quot;|&#039;)&gt;(.+?)&lt;/a&gt;~is',
        '<a href="$1">$2</a>',
        $text
    ) ?? $text;
}
