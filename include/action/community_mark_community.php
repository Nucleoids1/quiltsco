<?php
    $_id = get('i');

    $communityRow = (new \Databases\Community())->findById($_id);
    if (!$communityRow)
    {
        header('Location: ./?s=communities');
        die;
    }

    $threads = (new \Databases\CommunityThreads())->selectRecentPointersByCommunity($communityRow['community_id'], COMMUNITY_THREADS_PER_PAGE * 2);
    (new \Databases\CommunityThreadsPointers())->markRead($GLOBALS['auth']['id'], $threads);

    header('Location: ./?s=community&i=' . $communityRow['community_id']);
    die;
