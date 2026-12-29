<?php
    $_id = get('i');

    $communityForumsRow = (new \Databases\CommunityForums())->findActiveForumContext($_id);
    if (!$communityForumsRow)
    {
        header('Location: ./?s=communities');
        die;
    }

    $threads = (new \Databases\CommunityThreads())->selectRecentByForum($communityForumsRow['forum_id'], COMMUNITY_THREADS_PER_PAGE * 2);
    (new \Databases\CommunityThreadsPointers())->markRead($GLOBALS['auth']['id'], $threads);

    header('Location: ./?s=community&i=' . $communityForumsRow['community_id']);
    die;
