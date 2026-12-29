<?php
function communityPermissions($community, $section = 0, $forum = 0)
{
    $access = new \Databases\CommunityPermissions();
    $viewer = (int)$GLOBALS['auth']['id'];
    $root = $viewer && $access->hasPermissionByCommunityAndUser($community, $viewer, 'administrator');
    $granted = $viewer && !$root
        ? array_fill_keys($access->selectGrantedPermissions($viewer, $community, (int)$section, (int)$forum), true)
        : [];
    foreach ($access->selectDistinctPermissions() as $row) {
        $permission = $row['permission'];
        $GLOBALS['auth']['community'][$permission] = $root || isset($granted[$permission]);
    }
}
