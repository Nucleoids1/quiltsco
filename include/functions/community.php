<?php
function updateCommunityThread($id, $todo = 'ABC')
{
    (new \Databases\CommunityThreads())->refreshMessageStats((int)$id, $todo);
}

function updateCommunitySection($community, $section, $todo = 'ABCD')
{
    (new \Databases\CommunityForums())->refreshForumStats(null, $todo, (int)$community, (int)$section);
}

function updateCommunityForum($id, $todo = 'ABCD')
{
    (new \Databases\CommunityForums())->refreshForumStats((int)$id, $todo);
}

function updateAllCommunity()
{
    (new \Databases\CommunityThreads())->refreshMessageStats(null);
    (new \Databases\CommunityForums())->refreshForumStats(null);
}
