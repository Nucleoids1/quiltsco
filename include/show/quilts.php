<?php
require_once('../include/functions/pages.php');
require_once('../include/functions/quilt_information.php');

$GLOBALS['highlight'] = 'quilts';

$_page = max(1, getInt('p', 1));

include('../include/parts/header.php');

$quiltsCount = (new \Databases\Quilts())->countActive();
$pageCount = ceil($quiltsCount / 10);
$quiltsRows = (new \Databases\Quilts())->selectActivePage(10, ($_page - 1) * 10);
include('../include/parts/quilt_gallery.php');
include('../include/parts/footer.php');
