<?php
    require_once('../include/functions/profile_work.php');

    renderProfileGraphix(getInt('i'), max(1, getInt('p', 1)));
