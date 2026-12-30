<?php
require_once('../include/functions/pages.php');
require_once('../include/functions/quilt_information.php');

$GLOBALS['highlight'] = 'finished';

$_page = max(1, getInt('p', 1));

include('../include/parts/header.php');

$quiltsCount = (new \Databases\Quilts())->countFinished();
$perPage = 20;
$pageCount = max(1, (int)ceil($quiltsCount / $perPage));
$_page = min($_page, $pageCount);
$quiltsRows = (new \Databases\Quilts())->selectFinishedPage($perPage, ($_page - 1) * $perPage);
include('../include/parts/quilt_gallery.php');
include('../include/parts/footer.php');
