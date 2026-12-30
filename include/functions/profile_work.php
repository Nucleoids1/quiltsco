<?php
require_once __DIR__ . '/pages.php';

function renderProfileTiles(int $memberId, int $page): void
{
    $tilesPending = 0;
    $tilesNone = 0;
    $tilesCount = (new \Databases\Tiles())->countCachedByUser($memberId);
    if (!$tilesCount) {
        $tilesPending = (new \Databases\Tiles())->countNonCachedByUser($memberId) > 0;
        $tilesNone = !$tilesPending;
    }

    $tilesPageCount = max(1, intval(ceil($tilesCount / 25)));
    echo '<div class="header">Tiles Completed<br />Page: ' . pagesAjax("javascript:tilesCompleted(%%PAGE%%);", $page, $tilesPageCount) . '</div>';
    echo '<div class="content" style="padding: 0px 5px 5px 5px;">';
    if ($tilesPending == 1)
    {
        echo '<div style="padding: 5px 0px 0px 0px;"></div>This member has completed some tiles but none of them are set to display...';
    }
    elseif ($tilesNone == 1)
    {
        echo '<div style="padding: 5px 0px 0px 0px;"></div>This member has not completed any tiles...';
    }
    else
    {
        echo '<table role="presentation" style="width: 100%; border-spacing: 0;"><tr><td style="padding: 0;">';
        $tilesRows = (new \Databases\Tiles())->selectTilePageByUser($memberId, 25, ($page - 1) * 25, true);
        foreach ($tilesRows as $tilesRow)
        {
            $username = isset($tilesRow['username']) ? capitalize($tilesRow['username']) : 'System';
            if (isset($tilesRow['tile_width']))
            {
                if ($tilesRow['tile_width'] > 100)
                {
                    $newWidth = 100;
                    $newHeight = $tilesRow['tile_height'] / ($tilesRow['tile_width'] / 100);
                    if ($newHeight > 100)
                    {
                        $newWidth = $tilesRow['tile_width'] / ($tilesRow['tile_height'] / 100);
                        $newHeight = 100;
                    }
                }
                elseif ($tilesRow['tile_height'] > 100)
                {
                    $newHeight = 100;
                    $newWidth = $tilesRow['tile_width'] / ($tilesRow['tile_height'] / 100);
                    if ($newHeight > 100)
                    {
                        $newHeight = $tilesRow['tile_height'] / ($tilesRow['tile_width'] / 100);
                        $newWidth = 100;
                    }
                }
                else
                {
                    $newWidth = $tilesRow['tile_width'];
                    $newHeight = $tilesRow['tile_height'];
                }
                echo boxImageTop();
                echo '<table role="presentation" style="width: 100px; height: 100px; border-spacing: 0;"><tr><td style="padding: 0; vertical-align: top;">';
                echo '<a href="?s=tile&i=' . $tilesRow['tile_id'] . '"><img loading="lazy" decoding="async" src="?g=tile&i=' . $tilesRow['tile_id'] . '" title="' . safeAttr($username) . ': ' . safeAttr($tilesRow['comment']) . '" alt="Tile by ' . safeAttr($username) . ': ' . safeAttr($tilesRow['comment'] ?: 'No comment') . '" style="width: ' . $newWidth . 'px; height: ' . $newHeight . 'px; border: solid 0px black;"></a><br />';
                echo '</td></tr></table>';
                echo boxImageBottom();
            }
        }
        echo '</td></tr></table>';
    }
    echo '</div>';
}

function renderProfileGraphix(int $memberId, int $page): void
{
    $galleryImagesCount = (new \Databases\GalleryImages())->countByUserId($memberId);
    $galleryImagesPageCount = max(1, intval(ceil($galleryImagesCount / 25)));

    echo '<div class="header">Graphix Completed<br />Page: ' . pagesAjax('javascript:graphixCompleted(%%PAGE%%);', $page, $galleryImagesPageCount) . '</div>';
    echo '<div class="content" style="padding: 0px 5px 5px 5px;">';

    $galleryImagesRows = (new \Databases\GalleryImages())->findPageByUserId($memberId, 25, ($page - 1) * 25);
    if (count($galleryImagesRows))
    {
        echo '<table role="presentation" style="width: 100%; border-spacing: 0;"><tr><td style="padding: 0;">';
        foreach ($galleryImagesRows as $galleryImagesRow)
        {
            $imagesCommentsCount = $galleryImagesRow['comments'];
            echo boxImageTop();
            echo '<table role="presentation" style="width: ' . THUMB_WIDTH . 'px; height: ' . THUMB_HEIGHT . 'px; border-spacing: 0;"><tr><td style="padding: 0; text-align: center; vertical-align: top;">';
            echo '<a href="?s=image&i=' . $galleryImagesRow['image_id'] . '"><img loading="lazy" decoding="async" src="?g=thumb&i=' . $galleryImagesRow['image_id'] . '" alt="Gallery image by ' . safeAttr((isset($galleryImagesRow['username']) ? capitalize($galleryImagesRow['username']) : 'System')) . '" style="width: ' . THUMB_WIDTH . 'px; height: ' . THUMB_HEIGHT . 'px; border: 0px;"></a><br />';
            echo '<div style="padding: 4px 0px 0px 0px;"></div>';
            echo '<b>' . $imagesCommentsCount . '</b> Comments<br />';
            echo '</td></tr></table>';
            echo boxImageBottom();
        }
        echo '</td></tr></table>';
    }
    else
    {
        echo '<div style="padding: 5px 0px 0px 0px;"></div>This member has not completed any graphix...';
    }
    echo '</div>';
}
