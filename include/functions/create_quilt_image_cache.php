<?php
require_once('../include/functions/tile_is_available.php');

function createQuiltImageCache($id)
{
    $quiltsRow = (new \Databases\Quilts())->findMetadataById($id);
    if ($quiltsRow) {
        $imDest = imagecreatetruecolor($quiltsRow['quilt_width'] * $quiltsRow['tile_width'], $quiltsRow['quilt_height'] * $quiltsRow['tile_height']);
        $transColor = imagecolorallocate($imDest, 0, 0, 1);
        imagefill($imDest, 0, 0, $transColor);
        $grid = new QuiltGrid($quiltsRow, $GLOBALS['auth']['id']);
        $tiles = new \Databases\Tiles();
        $visible = [];
        $changes = [[], []];
        for ($y = 1; $y <= $quiltsRow['quilt_height']; $y++) {
            for ($x = 1; $x <= $quiltsRow['quilt_width']; $x++) {
                $row = $grid->tileAt($x, $y);
                if (!$row) {
                    continue;
                }
                // Shared images must never include a private owner or moderator preview.
                $display = tileIsAvailable($id, $x, $y, 1, 1, $grid)[1];
                if ($display) {
                    $visible[] = $row['tile_id'];
                }
                if ($display != $row['cache_display']) {
                    $changes[$display][] = $row['tile_id'];
                }
            }
        }
        // Keep only a small batch of binary images in memory at a time.
        foreach (array_chunk($visible, 16) as $ids) {
            foreach ($tiles->selectImagesByIds($id, $ids) as $row) {
                $imSrc = imagecreatefromstring($row['data_tile']);
                imagecopy($imDest, $imSrc, ($row['matrix_x'] - 1) * $quiltsRow['tile_width'],
                    ($row['matrix_y'] - 1) * $quiltsRow['tile_height'], 0, 0, $quiltsRow['tile_width'], $quiltsRow['tile_height']);
            }
        }
        foreach ($changes as $display => $ids) {
            $tiles->setCacheDisplayForTiles($id, $ids, $display);
        }
        $temp = makeCacheCode();
        imagejpeg($imDest, '../temp/' . $temp, 90);
        $imgData = file_get_contents('../temp/' . $temp);
        unlink('../temp/' . $temp);
        (new \Databases\Quilts())->saveFullJpg($id, $imgData);
        $temp = makeCacheCode();
        imagepng($imDest, '../temp/' . $temp);
        $imgData = file_get_contents('../temp/' . $temp);
        unlink('../temp/' . $temp);
        (new \Databases\Quilts())->saveFullPng($id, $imgData);
        $widthOrig = $quiltsRow['quilt_width'] * $quiltsRow['tile_width'];
        $heightOrig = $quiltsRow['quilt_height'] * $quiltsRow['tile_height'];
        $width = 300;
        $height = 300;
        if ($width > $quiltsRow['quilt_width'] * $quiltsRow['tile_width']) {
            $width = $quiltsRow['quilt_width'] * $quiltsRow['tile_width'];
        }
        if ($height > $quiltsRow['quilt_height'] * $quiltsRow['tile_height']) {
            $height = $quiltsRow['quilt_height'] * $quiltsRow['tile_height'];
        }
        if ($width && ($widthOrig < $heightOrig)) {
            $width = ($height / $heightOrig) * $widthOrig;
        } else {
            $height = ($width / $widthOrig) * $heightOrig;
        }
        $width = max(1, (int)round($width));
        $height = max(1, (int)round($height));
        $imageP = imagecreatetruecolor($width, $height);
        imagecopyresampled($imageP, $imDest, 0, 0, 0, 0, $width, $height, $widthOrig, $heightOrig);
        imagecolortransparent($imageP, $transColor);
        $temp = makeCacheCode();
        imagepng($imageP, '../temp/' . $temp);
        $imgData = file_get_contents('../temp/' . $temp);
        unlink('../temp/' . $temp);
        (new \Databases\Quilts())->saveThumbnail($id, $imgData);
    }
}
