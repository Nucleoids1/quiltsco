<?php
function tileGetSides($id, $x, $y, $center = 0)
{
    $return = '';
    $quiltsRow = (new \Databases\Quilts())->findMetadataById($id);
    if ($quiltsRow) {
        //DO THE WRAP AROUND
        $xPlus = $x + 1;
        $xMinus = $x - 1;
        $yPlus = $y + 1;
        $yMinus = $y - 1;
        if ($quiltsRow['edge_wrap'] == 1 || $quiltsRow['edge_wrap'] == 3) {
            if ($xPlus > $quiltsRow['quilt_width']) {
                $xPlus = 1;
            }
            if ($xMinus < 1) {
                $xMinus = $quiltsRow['quilt_width'];
            }
        }
        if ($quiltsRow['edge_wrap'] == 2 || $quiltsRow['edge_wrap'] == 3) {
            if ($yPlus > $quiltsRow['quilt_height']) {
                $yPlus = 1;
            }
            if ($yMinus < 1) {
                $yMinus = $quiltsRow['quilt_height'];
            }
        }
        $xs = [$xMinus, $x, $xPlus];
        $ys = [$yMinus, $y, $yPlus];
        $cells = (new \Databases\Tiles())->selectNeighborhood($id, $xs, $ys);
        foreach ($ys as $row => $cellY) {
            foreach ($xs as $col => $cellX) {
                if (!$center && $row == 1 && $col == 1) {
                    continue;
                }
                if (($cells[$cellX][$cellY]['visibility'] ?? -1) >= 0) {
                    $return .= 'TMB'[$row] . 'LCR'[$col];
                }
            }
        }
    }
    return $return;
}
