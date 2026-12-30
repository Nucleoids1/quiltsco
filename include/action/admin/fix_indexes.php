<?php
    set_time_limit(0);

    (new \Databases\MessagesIndex())->rebuildFromMessages();
