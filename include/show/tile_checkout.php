<?php
require_once('../include/functions/tile_get_sides.php');
require_once('../include/functions/tile_is_available.php');

$GLOBALS['highlight'] = 'quilts';


$_id = getInt('i');
$_x = getInt('x');
$_y = getInt('y');

$quiltsRow = (new \Databases\Quilts())->findMetadataById($_id);
if ($quiltsRow) {
    list($available, $display, $output) = tileIsAvailable($_id, $_x, $_y);
    if ($available) {
        (new \Databases\TilesPending())->checkoutTile(
            $_id,
            $_x,
            $_y,
            $GLOBALS['auth']['id'],
            $quiltsRow['timelimit'],
            tileGetSides($_id, $_x, $_y)
        );
    } else {
        header('Location: ./?s=quilt&i=' . $_id);
        die;
    }
} else {
    header('Location: ./?s=quilts');
    die;
}

include('../include/parts/header.php');
?>

<h1 class="header">Checkout</h1>

<div class="content">
    <table class="stack-layout" style="border-collapse: collapse; border-spacing: 0;" role="presentation">
        <tr>
            <td style="vertical-align: top;">
                <?php echo '<img src="' . safeUrl('?g=tile_sides&i=' . $_id . '&x=' . $_x . '&y=' . $_y) . '" alt="Checked out tile preview" style="width: ' . ($quiltsRow['tile_width'] + $quiltsRow['side_pixels'] * 2) . 'px; height: ' . ($quiltsRow['tile_height'] + $quiltsRow['side_pixels'] * 2) . 'px;">' . "\r\n"; ?>
            </td>
            <td style="padding-left: 10px; vertical-align: top;">
                You have checked out this tile.<br />
                <div style="padding: 10px 0px 0px 0px;"></div>
                To begin working on it, save the image to your hard drive, open it in your favorite art app, and go to work!<br />
                <div style="padding: 10px 0px 0px 0px;"></div>
                To upload your work or cancel this checkout, open <a href="?s=tiles_pending">Tiles Pending</a> or return to the quilt.<br />
                <div style="padding: 10px 0px 0px 0px;"></div>
                Save the full <?php echo ($quiltsRow['tile_width'] + 2 * $quiltsRow['side_pixels']) . ' × ' . ($quiltsRow['tile_height'] + 2 * $quiltsRow['side_pixels']); ?> image as a 24-bit PNG. Paint only the center and leave the <?php echo (int)$quiltsRow['side_pixels']; ?>-pixel border in place.<br />
                <div style="padding: 10px 0px 0px 0px;"></div>
                <?php echo 'Return To Quilt: ' . makeLink(safeUrl('?s=quilt&i=' . $_id), $quiltsRow['name']) . '<br />' . "\r\n"; ?>
            </td>
        </tr>
    </table>
</div>

<?php
include('../include/parts/footer.php');
