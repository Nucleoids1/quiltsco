<?php
require_once __DIR__ . '/../functions/member_portrait.php';
require_once('../include/functions/pages.php');

$GLOBALS['highlight'] = 'members';


$_display = get('d');
$_page = getInt('p', 1);

include('../include/parts/header.php');

if (!$_display) {
    $_display = 'all';
} elseif ($_display !== 'all' && !preg_match('/^[A-Za-z]$/', $_display)) {
    $_display = 'all';
}
$_display = strtolower($_display);
if ($_display == 'all') {
    $imageCount = (new \Databases\Members())->countAll();
} else {
    $imageCount = (new \Databases\Members())->countByUsernamePrefix($_display);
}
$pageCount = ceil($imageCount / 100);
$pages = '<span class="pages">Page: ' . pages('?s=members' . ($_display ? '&d=' . $_display : ''), $_page, $pageCount) . '</span>';
?>

<h1 class="header">Members<?php echo $imageCount ? '<br />' . $pages : '' ?></h1>
<div class="content">
    <h2 class="header" style="margin-bottom: 0px;">
        <?php
        echo makeLink('?s=members', 'All') . ' : ';
        for ($i = 65; $i <= 90; $i++) {
            echo makeLink('?s=members&d=' . strtolower(chr($i)), chr($i)) . ' ';
        }
        ?>
    </h2>
    <?php
    if ($_display == 'all') {
        $membersRows = (new \Databases\Members())->selectPageByUsername((($_page - 1) * 100), 100);
    } else {
        $membersRows = (new \Databases\Members())->selectPageByUsernamePrefix($_display, (($_page - 1) * 100), 100);
    }
    if ($membersRows) {
        echo '<div class="member-directory">';
        foreach ($membersRows as $membersRow) {
            $username = capitalize($membersRow['username']);
            echo '<a class="member-entry" href="' . safeUrl('?s=profile&u=' . rawurlencode($username)) . '">'
                . memberPortrait($username, $membersRow['main_image_id'])
                . '<span class="member-name">' . safeHtml($username) . '</span></a>';
        }
        echo '</div>';
    } else {
        echo '<div style="padding: 5px 0px 0px 0px;"></div>No members to show...';
    }
    ?>
</div>
<?php
if ($imageCount) {
    echo '<div class="header">' . $pages  . '</div>';
}

include('../include/parts/footer.php');
