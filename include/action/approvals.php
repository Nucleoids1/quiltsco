<?php
    require_once('../include/functions/create_quilt_image_cache.php');

    $_id = getInt('i');
    $_reason = trim(post('reason'));
    $_todo = post('todo');

    $tiles = new \Databases\Tiles();
    $tile = $tiles->findPendingById($_id);
    $moderatorId = $GLOBALS['auth']['id'];
    if ($tile && in_array($_todo, ['0', '1'], true)
        && (new \Databases\QuiltsPermissions())->hasPermissionByUserAndQuilt($moderatorId, $tile['quilt_id']))
    {
        $approve = $_todo === '1';
        if ($tiles->decidePendingTile($_id, $approve))
        {
            createQuiltImageCache($tile['quilt_id']);
            if ($_reason !== '' && $moderatorId != $tile['user_id'])
            {
                $subject = '[' . ($approve ? 'Approved' : 'Rejected') . '] About Tile #' . $_id;
                $comment = $tile['comment'] ?: 'No Comment';
                (new \Databases\Messages())->sendMessage(
                    $moderatorId, $tile['user_id'], $subject . ' With Comment: ' . $comment . "\r\n\r\n" . $_reason
                );
            }
        }
    }

    header('Location: ./?s=approvals');
    die;
