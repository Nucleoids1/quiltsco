<?php
require_once __DIR__ . '/../functions/member_portrait.php';
require_once('../include/functions/comments.php');
require_once('../include/functions/horoscope.php');
require_once('../include/functions/pages.php');
require_once('../include/functions/profile_work.php');
require_once('../include/functions/tile_is_available.php');

$GLOBALS['highlight'] = 'members';


$_user = get('u');

$membersRow = (new \Databases\Members())->findByUsername($_user);
if ($membersRow) {
    $membersExtrasRow = (new \Databases\MembersExtras())->findByUserId($membersRow['id']);
    $membersLastonRow = (new \Databases\MembersLaston())->findByUserId($membersRow['id']);
} else {
    header('Location: ./?s=members');
    die;
}

include('../include/parts/header.php');

if ($GLOBALS['auth']['id'] && $GLOBALS['auth']['id'] != $membersRow['id']) {
?>
    <script>
        function makeFriend() {
            ajaxJson('index.php?j=friend&i=<?php echo safeJs($membersRow['id']) ?>&w=make');
        }

        function removeFriend() {
            ajaxJson('index.php?j=friend&i=<?php echo safeJs($membersRow['id']) ?>&w=remove');
        }
    </script>
<?php
}
?>

<script>
    function tilesCompleted(page) {
        ajaxPost('index.php?j=profile_tiles_completed&i=<?php echo safeJs($membersRow['id']) ?>&p=' + page, 'tilesCompleted');
    }

    function graphixCompleted(page) {
        ajaxPost('index.php?j=profile_graphix_completed&i=<?php echo safeJs($membersRow['id']) ?>&p=' + page, 'graphixCompleted');
    }
</script>

<h1 class="header"><?php echo makeLink(safeUrl('?s=members&d=' . strtolower(substr($membersRow['username'], 0, 1))), 'Members') ?> - User Information</h1>
<div class="content">
    <table class="stack-layout" style="width: 100%; border-collapse: collapse; border-spacing: 0;" role="presentation">
        <tr>
            <td style="vertical-align: top;">
                <table style="width: 100%;" role="presentation">
                    <?php
                    echo '<tr><td class="form_label_cell">Username:</td><td class="form_input_cell">';
                    echo $membersRow['username'];
                    if ($membersExtrasRow['birthday'] && $membersExtrasRow['birthday'] != '0000-00-00 00:00:00') {
                        $age = date('Y') - substr($membersExtrasRow['birthday'], 0, 4);
                        if (substr($membersExtrasRow['birthday'], 5, 2) >= date('m')) {
                            $age--;
                            if (substr($membersExtrasRow['birthday'], 5, 2) == date('m') && substr($membersExtrasRow['birthday'], 8, 2) <= date('d')) {
                                $age++;
                            }
                        }
                        if ($age < 100) {
                            echo ', ' . $age;
                        }
                    }
                    if ($membersExtrasRow['gender']) {
                        echo $membersExtrasRow['gender'] == 1 ? ', Male' : ', Female';
                    }
                    if ($membersExtrasRow['birthday'] && $membersExtrasRow['birthday'] != '0000-00-00') {
                        if ($sign = getHoroscopeSign($membersExtrasRow['birthday'])) {
                            echo ' (' . $sign . ')';
                        }
                    }
                    if ($GLOBALS['auth']['id']) {
                        echo ' [ ' . makeLink(safeUrl('?s=messages&u=' . $membersRow['username']), 'Send Message') . ' ]';
                        if ($GLOBALS['auth']['id'] != $membersRow['id']) {
                            $friendsRow = (new \Databases\Friends())->findByUserIdAndFriendId($GLOBALS['auth']['id'], $membersRow['id']);
                            if ($friendsRow) {
                                echo ' [ <span id="friend">' . makeLink('javascript: removeFriend();', 'Remove Friend') . '</span> ]';
                            } else {
                                echo ' [ <span id="friend">' . makeLink('javascript: makeFriend();', 'Make Friend') . '</span> ]';
                            }
                        }
                    }
                    echo '</td></tr>';
                    if ($membersExtrasRow['country']) {
                        echo '<tr><td class="form_label_cell">Location:</td><td class="form_input_cell">';
                        if ($membersExtrasRow['country']) {
                            echo $membersExtrasRow['country'];
                        }
                        if ($membersExtrasRow['region']) {
                            echo ', ' . $membersExtrasRow['region'];
                        }
                        if ($membersExtrasRow['city']) {
                            echo ', ' . $membersExtrasRow['city'];
                        }
                        echo '</td></tr>';
                    }
                    if ($membersLastonRow && $membersLastonRow['laston'] != '0000-00-00 00:00:00') {
                        echo '<tr><td class="form_label_cell">Laston:</td><td class="form_input_cell">' . niceDate($membersLastonRow['laston']) . '</td></tr>';
                    }
                    if ($membersExtrasRow['fullname']) {
                        echo '<tr><td class="form_label_cell">Full Name:</td><td class="form_input_cell">' . safeHtml($membersExtrasRow['fullname']) . '</td></tr>';
                    }
                    if ($membersExtrasRow['website']) {
                        echo '<tr><td class="form_label_cell">Website:</td><td class="form_input_cell">';
                        $website = trim($membersExtrasRow['website']);
                        if (strpos(strtolower($website), 'http://') === 0) {
                            $website = 'https://' . substr($website, 7);
                        }
                        if (!preg_match('/^https?:\/\//i', $website)) {
                            $website = 'https://' . $website;
                        }
                        echo makeLink(safeUrl($website), safeAttr($website));
                        echo '</td></tr>';
                    }
                    $tilesCount = (new \Databases\Tiles())->countVisibleByUser($membersRow['id']);
                    $tilesSeconds = (new \Databases\Tiles())->sumVisibleSecondsByUser($membersRow['id']);
                    if ($tilesCount) {
                        echo '<tr><td class="form_label_cell">Average Checkin Time:</td><td class="form_input_cell">' . round($tilesSeconds / $tilesCount / 60, 2) . ' minutes</td></tr>';
                    }
                    ?>
                </table>
            </td>
            <td style="text-align: right; vertical-align: top;">
                <?php
                echo memberPortrait($membersRow['username'], $membersRow['main_image_id']);
                ?>
            </td>
        </tr>
    </table>
    <?php
    echo '</div>';

    echo '<div id="tilesCompleted">';
    renderProfileTiles($membersRow['id'], 1);
    echo '</div>';

    echo '<div id="graphixCompleted">';
    renderProfileGraphix($membersRow['id'], 1);
    ?>
</div>
</div>
<?php
comments($membersRow['id'], 'members_comments');

include('../include/parts/footer.php');
