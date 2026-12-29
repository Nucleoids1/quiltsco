<?php
    require_once('../include/functions/profile_work.php');

    renderProfileTiles(getInt('i'), max(1, getInt('p', 1)));
