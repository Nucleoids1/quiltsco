<?php
    require_once('../include/functions/image_directory.php');

    $_id = getInt('i');

    if ($_id && (new \Databases\Images())->findById($_id))
    {
        $binariesDatabase = new \Databases\ImagesBinaries(binariesPath($_id));
        $binariesRow = $binariesDatabase->findByImageIdWithFields($_id, 'image_id, full');
        if (!empty($binariesRow['full']))
        {
            (new \Databases\Images())->incrementViews($binariesRow['image_id']);
            header('content-type: image/jpeg');
            header('content-disposition: inline; filename="full_' . $binariesRow['image_id'] . '.jpg"');
            echo $binariesRow['full'];
        }
        else
        {
            displayEmptyImage();
        }
    }
    else
    {
        displayEmptyImage();
    }

    function displayEmptyImage()
    {
        $handle = imagecreatetruecolor(THUMB_WIDTH, THUMB_HEIGHT);
        imagefill($handle, 0, 0, imagecolorallocate($handle, 48, 53, 56));
        $label = 'No image';
        $x = (int)((THUMB_WIDTH - imagefontwidth(3) * strlen($label)) / 2);
        $y = (int)((THUMB_HEIGHT - imagefontheight(3)) / 2);
        imagestring($handle, 3, $x, $y, $label, imagecolorallocate($handle, 204, 204, 204));
        header('Content-Type: image/jpeg');
        header('Content-Disposition: inline; filename="empty.jpg"');
        imagejpeg($handle, null, 90);
    }
