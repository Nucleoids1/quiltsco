<?php
    require_once('../include/functions/create_quilt_image_cache.php');

    $_id = getInt('i');

    if ((new \Databases\QuiltsPermissions())->hasRootPermissionByUserAndQuilt($GLOBALS['auth']['id'], $_id))
    {
        $quilts = new \Databases\Quilts();
        $quilt = $quilts->findUnfinishedById($_id);
        if ($quilt && !(new \Databases\TilesPending())->countByQuilt($_id)
            && (new \Databases\Tiles())->hasCompleteGrid($_id, $quilt['quilt_width'], $quilt['quilt_height']))
        {
            $quilts->markFinished($_id);
            createQuiltImageCache($_id);
        }
        elseif ($quilt)
        {
            makeCookie('notice', 'All tiles must be checked in and approved before finishing a quilt.');
        }
    }

    header('Location: ./?s=quilts_moderate');
    die;
