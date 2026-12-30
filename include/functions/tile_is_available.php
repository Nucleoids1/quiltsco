<?php
require_once __DIR__ . '/../classes/QuiltGrid.php';

function tileIsAvailable($id, $x, $y, $zoom = 1, $noadmin = 0, ?QuiltGrid $grid = null, bool $render = true)
{
    $viewerId = $GLOBALS['auth']['id'];
    if ($grid && $grid->imageOnly) {
        $noadmin = 1;
        $render = false;
    }
    if ($grid && ($grid->quilt['id'] != $id || $grid->viewerId != $viewerId)) {
        throw new InvalidArgumentException('Quilt or viewer does not match the loaded grid.');
    }
    $quiltsRow = $grid->quilt ?? (new \Databases\Quilts())->findMetadataById($id);
    if ($quiltsRow) {
        $admin = !$noadmin && ($grid->admin ?? (new \Databases\QuiltsPermissions())->hasActivePermissionByUserAndQuilt($viewerId, $id));
        $displayAvailable = 0;
        $displayHidden = 0;
        $displayNone = 0;
        $displayPending = 0;
        $displayPendingApproval = 0;
        $displayTile = 0;
        $displayUnavailable = 0;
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
        // The grid already has all neighbors. Standalone requests need at most nine metadata rows.
        if ($grid) {
            $tileAt = $grid->tileAt(...);
            $pendingAt = $grid->pendingAt(...);
        } else {
            $xs = [$xMinus, $x, $xPlus];
            $ys = [$yMinus, $y, $yPlus];
            $cells = (new \Databases\Tiles())->selectNeighborhood($id, $xs, $ys);
            $tileAt = static fn($x, $y) => $cells[$x][$y] ?? null;
            $pendingAt = static function ($x, $y) use ($id, $xs, $ys) {
                static $pending = null;
                $pending ??= (new \Databases\TilesPending())->selectNeighborhood($id, $xs, $ys);
                return $pending[$x][$y] ?? null;
            };
        }
        $tileMiddleCenter = $tileAt($x, $y);
        if ($y < 1 || $x < 1 || $x > $quiltsRow['quilt_width'] || $y > $quiltsRow['quilt_height']) {
            $displayNone = 1;
        } elseif ($quiltsRow['finished']) {
            if (!$tileMiddleCenter) {
                $displayUnavailable = 1;
            } elseif ($tileMiddleCenter['visibility'] == -1) {
                $displayPendingApproval = 1;
            } else {
                $displayTile = 1;
            }
        } else {
            $started = $grid
                ? $grid->started()
                : ($cells || (new \Databases\Tiles())->countByQuiltNotDeleted($id) || (new \Databases\TilesPending())->countByQuilt($id));
            if ($started) {
                //LOAD SURROUNDING TILES INTO MEMORY
                $tileTopCenter = $tileAt($x, $yMinus);
                $tileMiddleLeft = $tileAt($xMinus, $y);
                $tileMiddleRight = $tileAt($xPlus, $y);
                $tileBottomCenter = $tileAt($x, $yPlus);
                $pendingMiddleCenter = $tileMiddleCenter ? null : $pendingAt($x, $y);
                $canPreview = $tileMiddleCenter && !$noadmin && ($admin || $tileMiddleCenter['user_id'] == $viewerId);
                $pendingNeighbor = static fn() => $pendingAt($x, $yMinus) || $pendingAt($xMinus, $y)
                    || $pendingAt($xPlus, $y) || $pendingAt($x, $yPlus);
                //PROCESS EVERYTHING
                if ($tileMiddleCenter) {
                    if ($tileMiddleCenter['visibility'] == -1 && !$canPreview) {
                        $displayPendingApproval = 1;
                    } elseif ($canPreview || $tileMiddleCenter['visibility'] == 1 || $quiltsRow['show_all'] == 1) {
                        $displayTile = 1;
                    } elseif ($quiltsRow['show_all'] == 2) {
                        $displayHidden = 1;
                    } elseif ($pendingNeighbor()) {
                        $displayHidden = 1;
                    } elseif (($yMinus >= 1 && !$tileTopCenter) || ($xMinus >= 1 && !$tileMiddleLeft) || ($xPlus <= $quiltsRow['quilt_width'] && !$tileMiddleRight) || ($yPlus <= $quiltsRow['quilt_height'] && !$tileBottomCenter)) {
                        $displayHidden = 1;
                    } else {
                        $displayTile = 1;
                    }
                } elseif ($pendingMiddleCenter) {
                    $displayPending = 1;
                } else {
                    if ($pendingNeighbor()) {
                        $displayUnavailable = 1;
                    } elseif (isset($tileTopCenter['visibility']) && $tileTopCenter['visibility'] == -1) {
                        $displayUnavailable = 1;
                    } elseif (isset($tileMiddleLeft['visibility']) && $tileMiddleLeft['visibility'] == -1) {
                        $displayUnavailable = 1;
                    } elseif (isset($tileMiddleRight['visibility']) && $tileMiddleRight['visibility'] == -1) {
                        $displayUnavailable = 1;
                    } elseif (isset($tileBottomCenter['visibility']) && $tileBottomCenter['visibility'] == -1) {
                        $displayUnavailable = 1;
                    } else {
                        if ($quiltsRow['start_anywhere'] && $quiltsRow['work_on_all']) {
                            $displayAvailable = 1;
                        } elseif ($quiltsRow['start_anywhere']) {
                            if (($tileTopCenter && $tileTopCenter['user_id'] == $GLOBALS['auth']['id']) || ($tileMiddleLeft && $tileMiddleLeft['user_id'] == $GLOBALS['auth']['id']) || ($tileMiddleRight && $tileMiddleRight['user_id'] == $GLOBALS['auth']['id']) || ($tileBottomCenter && $tileBottomCenter['user_id'] == $GLOBALS['auth']['id'])) {
                                $displayUnavailable = 1;
                            } else {
                                $displayAvailable = 1;
                            }
                        } elseif ($quiltsRow['work_on_all']) {
                            if ($tileTopCenter || $tileMiddleLeft || $tileMiddleRight || $tileBottomCenter) {
                                $displayAvailable = 1;
                            } else {
                                $displayUnavailable = 1;
                            }
                        } else {
                            if ($tileTopCenter || $tileMiddleLeft || $tileMiddleRight || $tileBottomCenter) {
                                if (($tileTopCenter && $tileTopCenter['user_id'] == $GLOBALS['auth']['id']) || ($tileMiddleLeft && $tileMiddleLeft['user_id'] == $GLOBALS['auth']['id']) || ($tileMiddleRight && $tileMiddleRight['user_id'] == $GLOBALS['auth']['id']) || ($tileBottomCenter && $tileBottomCenter['user_id'] == $GLOBALS['auth']['id'])) {
                                    $displayUnavailable = 1;
                                } else {
                                    $displayAvailable = 1;
                                }
                            } else {
                                $displayUnavailable = 1;
                            }
                        }
                    }
                }
                if ($displayAvailable) {
                    //CHECK IF YOU HAVE USED BY THE MAXIMUM TILES YOU CAN WORK ON FOR THIS QUILT
                    $usedPending = $grid->viewerPendingCount ?? (new \Databases\TilesPending())->countByQuiltAndUser($id, $GLOBALS['auth']['id']);
                    if ($usedPending >= $quiltsRow['multiple']) {
                        $displayAvailable = 0;
                        $displayUnavailable = 1;
                    }
                }
            } else {
                $displayAvailable = 1;
            }
        }
        if (!$render) {
            return [(int)($displayAvailable && $viewerId), $displayTile, ''];
        }
        $temp = $x + $y;
        $color = ($temp % 2 == 0) ? '#2E3336' : '#303538';
        $textsize = round(12 * (1 * $zoom), 0);
        $textSizeRem = round($textsize / 12, 4);
        if ($displayTile || $displayHidden || $displayPendingApproval || $displayPending) {
            $userId = $displayPending ? $pendingMiddleCenter['user_id'] : $tileMiddleCenter['user_id'];
            $username = $grid ? $grid->username($userId) : getUsername($userId);
        }
        //RETURN THE RESULTS
        if ($displayAvailable) {
            if ($GLOBALS['auth']['id']) {
                return array(1, 0, '<td style="width: ' . round($quiltsRow['tile_width'] * (1 * $zoom), 0) . 'px; height: ' . round($quiltsRow['tile_height'] * (1 * $zoom), 0) . 'px; font-size: ' . $textSizeRem . 'rem; text-align: center; background: ' . $color . ';">' . makeLink('?s=tile_checkout&i=' . $id . '&x=' . $x . '&y=' . $y, 'Available') . '</td>');
            } else {
                return array(0, 0, '<td style="width: ' . round($quiltsRow['tile_width'] * (1 * $zoom), 0) . 'px; height: ' . round($quiltsRow['tile_height'] * (1 * $zoom), 0) . 'px; font-size: ' . $textSizeRem . 'rem; text-align: center; background: ' . $color . ';">Available</td>');
            }
        } elseif ($displayHidden) {
            return array(0, 0, '<td style="width: ' . round($quiltsRow['tile_width'] * (1 * $zoom), 0) . 'px; height: ' . round($quiltsRow['tile_height'] * (1 * $zoom), 0) . 'px; font-size: ' . $textSizeRem . 'rem; text-align: center; background: ' . $color . ';">Completed By<br />' . makeLink('?s=profile&u=' . $username, $username) . '<br />Hidden Until<br />Surrounding Tiles<br />Are Complete</td>');
        } elseif ($displayNone) {
            return array(0, 0, '<td></td>');
        } elseif ($displayPending) {
            return array(0, 0, '<td style="width: ' . round($quiltsRow['tile_width'] * (1 * $zoom), 0) . 'px; height: ' . round($quiltsRow['tile_height'] * (1 * $zoom), 0) . 'px; font-size: ' . $textSizeRem . 'rem; text-align: center; background: ' . $color . ';">In Use By<br />' . makeLink('?s=profile&u=' . $username, $username) . '</td>');
        } elseif ($displayPendingApproval) {
            return array(0, 0, '<td style="width: ' . round($quiltsRow['tile_width'] * (1 * $zoom), 0) . 'px; height: ' . round($quiltsRow['tile_height'] * (1 * $zoom), 0) . 'px; font-size: ' . $textSizeRem . 'rem; text-align: center; background: ' . $color . ';">Completed By<br />' . makeLink('?s=profile&u=' . $username, $username) . '<br />Pending<br />Approval<br /></td>');
        } elseif ($displayTile) {
            return array(0, 1, '<td style="width: ' . round($quiltsRow['tile_width'] * (1 * $zoom), 0) . 'px; height: ' . round($quiltsRow['tile_height'] * (1 * $zoom), 0) . 'px; font-size: ' . $textSizeRem . 'rem; text-align: center; background: ' . $color . '; padding: 0;"><a href="?s=tile&i=' . $tileMiddleCenter['tile_id'] . '"><img loading="lazy" decoding="async" src="?g=tile&i=' . $tileMiddleCenter['tile_id'] . '" title="' . safeAttr($username) . ': ' . safeAttr($tileMiddleCenter['comment']) . '" alt="" style="width: ' . round($quiltsRow['tile_width'] * (1 * $zoom), 0) . 'px; height: ' . round($quiltsRow['tile_height'] * (1 * $zoom), 0) . 'px; border: 0px; display: block;"></a></td>');
        } elseif ($displayUnavailable) {
            return array(0, 0, '<td style="width: ' . round($quiltsRow['tile_width'] * (1 * $zoom), 0) . 'px; height: ' . round($quiltsRow['tile_height'] * (1 * $zoom), 0) . 'px; font-size: ' . $textSizeRem . 'rem; text-align: center; background: ' . $color . ';">Unavailable</td>');
        } else {
            return array(0, 0, '<td style="width: ' . round($quiltsRow['tile_width'] * (1 * $zoom), 0) . 'px; height: ' . round($quiltsRow['tile_height'] * (1 * $zoom), 0) . 'px; font-size: ' . $textSizeRem . 'rem; text-align: center; background: ' . $color . ';">Error</td>');
        }
    } else {
        return array(0, 0, '<td style="width: 100px; height: 100px; text-align: center;">Error</td>');
    }
}
