<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
<html lang="<?php echo language() == 'french' ? 'fr' : 'en'; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="verify-v1" content="5N9IQ+Rztg6+uhSHy3OKNEW1gBEmNurJL3pVZpEiz/A=" />
<title>Quilts Community</title>
<link rel="stylesheet" href="styles/quiltsco.css?v=<?php echo filemtime(__DIR__ . '/../../website/styles/quiltsco.css'); ?>">
<script>var csrfToken = '<?php echo csrfGetToken(); ?>';</script>
<script defer src="javascript/jquery-3.7.1.min.js"></script>
<script defer src="javascript/quiltsco.js?v=<?php echo filemtime(__DIR__ . '/../../website/javascript/quiltsco.js'); ?>"></script>
</head>
<body>
<?php echo makeLink('#main-content', 'Skip to main content', 'skip-link') ?>
<header role="banner">
<div class="top <?php echo $GLOBALS['auth']['id'] ? 'signed-in' : 'guest'; ?>">
<table role="presentation" style="width: 100%; height: 35px; background-color: #101316; border-spacing: 0;"><tr>
<td class="account-links" style="text-align: left; padding-left: 20px; padding-right: 20px; padding-top: 2px; padding-bottom: 2px; white-space: nowrap;">
<?php
    if ($GLOBALS['auth']['id'])
    {
        $navigationCounts = (new \Databases\Members())->navigationCounts($GLOBALS['auth']['id']);
        $messagesCount = $navigationCounts['unread'];
        $headerLinks = '<b>' . $GLOBALS['auth']['username'] . '</b> [ ' . makeLink('?s=messages', $messagesCount . ' New Messages') . ' ]';
        if ((int) $GLOBALS['auth']['id'] === 1)
        {
            $headerLinks .= ' [ ' . makePostLink('?a=test_email&b=' . encodeUrlPath(server('QUERY_STRING')), 'Test Email') . ' ]';
        }
        $headerLinks .= ' [ ' . makePostLink('?a=logoff&b=' . encodeUrlPath(server('QUERY_STRING')), 'Logoff') . ' ]';
        echo $headerLinks;
    }
    else
    {
        echo '<b>Anonymous</b> [ ' . makeLink('?s=new', 'New Account') . ' ] [ ' . makeLink('?s=password', 'Forgot Password') . ' ]';
    }
?>
<button type="button" class="compact-toggle" aria-controls="account-panel" aria-expanded="false" hidden>
    <?php echo $GLOBALS['auth']['id'] ? 'My activity (' . (int)$navigationCounts['pending'] . ' pending)' : 'Login'; ?>
</button>
</td>
<td id="account-panel" style="text-align: right; white-space: nowrap; padding-left: 10px; <?php echo (!$GLOBALS['auth']['id'] ? ' padding-right: 10px;' : '') ?>padding-top: 2px; padding-bottom: 2px;">
<?php
    if ($GLOBALS['auth']['id'])
    {
        $countTilesApprovals = $navigationCounts['approvals'];
        $countTilesPending = $navigationCounts['pending'];
        $countTiles = $navigationCounts['completed'];
        $countGalleryImages = $navigationCounts['gallery'];
        $countQuiltsPermissions = $navigationCounts['quilts'];
        $countFriends = $navigationCounts['friends'];
        echo '<span style="padding-top: 11px; padding-bottom: 11px; padding-left: 20px; padding-right: 20px; background: ' . ($GLOBALS['highlight'] == 'approvals' ? '#202326' : '#101316') . ';"><b>Approvals:</b> ' . makeLink('?s=approvals', $countTilesApprovals) . '</span>';
        echo '<span style="padding-top: 11px; padding-bottom: 11px; padding-left: 20px; padding-right: 20px; background: ' . ($GLOBALS['highlight'] == 'tiles_pending' ? '#202326' : '#101316') . ';"><b>Tiles Pending:</b> ' . makeLink('?s=tiles_pending', $countTilesPending) . '</span>';
        echo '<span style="padding-top: 11px; padding-bottom: 11px; padding-left: 20px; padding-right: 20px; background: ' . ($GLOBALS['highlight'] == 'tiles_completed' ? '#202326' : '#101316') . ';"><b>Tiles Completed:</b> ' . makeLink('?s=tiles_completed', $countTiles) . '</span>';
        echo '<span style="padding-top: 11px; padding-bottom: 11px; padding-left: 20px; padding-right: 20px; background: ' . ($GLOBALS['highlight'] == 'upload_image' ? '#202326' : '#101316') . ';"><b>Graphix:</b> ' . makeLink('?s=upload_image', $countGalleryImages) . '</span>';
        echo '<span style="padding-top: 11px; padding-bottom: 11px; padding-left: 20px; padding-right: 20px; background: ' . ($GLOBALS['highlight'] == 'quilts_moderate' ? '#202326' : '#101316') . ';"><b>Quilts:</b> ' . makeLink('?s=quilts_moderate', $countQuiltsPermissions) . '</span>';
        echo '<span style="padding-top: 11px; padding-bottom: 11px; padding-left: 20px; padding-right: 20px; background: ' . ($GLOBALS['highlight'] == 'friends' ? '#202326' : '#101316') . ';"><b>Friends:</b> ' . makeLink('?s=friends', $countFriends, 'friends') . '</span>';
    }
    else
    {
        echo '<form method="post" action="?' . server('QUERY_STRING') . '" style="margin: 0px;">' . "\r\n";
        echo '<label for="login_email"><b>Email:</b></label> <input type="text" name="login_email" autocomplete="username" id="login_email" aria-required="true" class="input_text" style="width: 200px;">' . "\r\n";
        echo '<label for="login_password"><b>Password:</b></label> <input type="password" name="login_password" autocomplete="current-password" id="login_password" aria-required="true" class="input_text" style="width: 200px;">' . "\r\n";
        echo '<input type="submit" value="Login" class="input_submit">' . "\r\n";
        echo '</form>' . "\r\n";
    }
?>
</td>
</tr></table>
<div>
<div class="navigation">
<table role="presentation" style="width: 100%; border-spacing: 0;"><tr>
<td class="logo" style="background: #202326; padding: 10px;">
    <a href="?s=finished"><img src="images/quiltsco_logo_gloss.png" style="width: 326px; height: 127px;" alt="Quilts Community Logo"></a>
</td>
<td style="background: #202326; text-align: right; padding-left: 20px; padding-right: 20px;">
    <nav role="navigation" aria-label="Main navigation">
    <ul class="main_navigation">
        <li class="<?php echo $GLOBALS['highlight'] == 'quilts' ? 'active' : '' ?>"><?php echo makeLink('?s=quilts', 'Pending Quilts') ?></li>
        <li class="<?php echo $GLOBALS['highlight'] == 'finished' ? 'active' : '' ?>"><?php echo makeLink('?s=finished', 'Finished Quilts') ?></li>
        <li class="<?php echo $GLOBALS['highlight'] == 'graphix' ? 'active' : '' ?>"><?php echo makeLink('?s=graphix', 'Graphix') ?></li>
        <li class="<?php echo $GLOBALS['highlight'] == 'members' ? 'active' : '' ?>"><?php echo makeLink('?s=members', 'Members') ?></li>
        <li class="<?php echo $GLOBALS['highlight'] == 'forum' ? 'active' : '' ?>"><?php echo makeLink('?s=community&i=1', 'Forum') ?></li>
        <?php
            if ($GLOBALS['auth']['id'])
            {
                echo '<li class="' . ($GLOBALS['highlight'] == 'userinfo' ? 'active' : '') . '">' . makeLink('?s=userinfo', 'Userinfo') . '</li>';
            }
        ?>
    </ul>
    </nav>
</td>
</tr></table>
</div>
<div style="background: #282C2F; padding: 3px 0px 0px 0px;"></div>
</header>
<main role="main" id="main-content">
<div class="major_fill">
<div class="minor_fill">
<div class="fixup_fill">
<?php
    if (isset($_notice) && $_notice)
    {
        $noticeClass = in_array($_notice, ['Login Successful', 'Tile Uploaded'], true) ? 'notice_good' : 'notice_error';
        echo '<div class="header" role="status"><div class="' . $noticeClass . '">';
        echo $_notice;
        echo '</div></div>';
    }
    if (isset($errors) && $errors)
    {
        echo '<div class="header"><div class="notice_error">';
        echo $errors;
        echo '</div></div>';
    }
