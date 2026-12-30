<?php
    require_once __DIR__ . '/../include/functions/diagnostics.php';
    set_error_handler('myErrorHandler');
    if (PHP_SAPI !== 'cli') {
        ini_set('default_charset', 'UTF-8');
        set_exception_handler('quiltscoExceptionHandler');
        header('Cache-Control: no-store, private');
    }

    define('INDEX.PHP', 1);

    date_default_timezone_set('America/Montreal');

    require_once('../include/config.php');
    require_once('../include/functions/csrf.php');
    require_once('../include/functions/general.php');
    require_once('../include/functions/ip_decode.php');
    require_once('../include/functions/ip_encode.php');
    require_once('../include/functions/login.php');
    require_once('../include/functions/maxmind.php');
    require_once('../include/functions/output.php');

    if (hasForwardedHostHeader())
    {
        http_response_code(400);
        die;
    }

    spl_autoload_register(function ($class)
    {
        $prefixes = [
            'Databases\\' => '../include/classes/Databases/',
            'DatabasesSchemes\\' => '../include/classes/DatabasesSchemes/',
            'DatabasesLocation\\' => '../include/classes/DatabasesLocation/',
            'Connectors\\' => '../include/classes/Connectors/'
        ];

        foreach ($prefixes as $prefix => $baseDir)
        {
            if (strpos($class, $prefix) === 0)
            {
                $relativeClass = substr($class, strlen($prefix));
                $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
                if (is_file($file))
                {
                    require_once($file);
                }
                return;
            }
        }
    });

    $_loadFileName = '';
    if (get('a'))
    {
        $_loadFileName = 'action/' . get('a');
    }
    elseif (get('aa'))
    {
        $_loadFileName = 'action/admin/' . get('aa');
    }
    elseif (get('am'))
    {
        $_loadFileName = 'action/member/' . get('am');
    }
    elseif (get('g'))
    {
        $_loadFileName = 'graphic/' . get('g');
    }
    elseif (get('j'))
    {
        $_loadFileName = 'ajax/' . get('j');
    }
    elseif (get('s'))
    {
        $_loadFileName = 'show/' . get('s');
    }
    elseif (get('sa'))
    {
        $_loadFileName = 'show/admin/' . get('sa');
    }
    elseif (get('sm'))
    {
        $_loadFileName = 'show/member/' . get('sm');
    }
    elseif (get('jm'))
    {
        $_loadFileName = 'ajax/member/' . get('jm');
    }
    elseif (get('ja'))
    {
        $_loadFileName = 'ajax/admin/' . get('ja');
    }

    elseif (get('t') && php_sapi_name() === 'cli')
    {
        $testFile = get('t');
        if (preg_match('/^(test|functions|show|action|graphic)_[a-z0-9_]+$/i', $testFile))
        {
            $_loadFileName = 'tests/' . $testFile;
        }
    }

    // Use the resolved route so mixed query strings retain the normal action priority.
    $imageRead = !$_POST && in_array(server('REQUEST_METHOD'), ['GET', 'HEAD'], true)
        && in_array($_loadFileName, ['graphic/full', 'graphic/thumb', 'graphic/quilt_thumb',
            'graphic/quilt_full', 'graphic/tile', 'graphic/tile_sides'], true)
        && !($_loadFileName === 'graphic/quilt_full' && getInt('force'));
    // Public images never use the viewer. Tile handlers resolve the viewer only
    // when the requested image depends on the session or preview permissions.
    $membersRow = $imageRead ? ['id' => 0] : loadRequestViewer(false);
    $GLOBALS['auth'] = $membersRow;

    $_notice = '';
    if (!$imageRead) {
        foreach (['login_email', 'login_password'] as $oldCookie) {
            if (cookie($oldCookie)) {
                killCookie($oldCookie);
                unset($_COOKIE[$oldCookie]);
            }
        }
        $_notice = cookie('notice');
        if ($_notice) {
            killCookie('notice');
        }
        if ($GLOBALS['auth']['id']) {
            (new \Databases\MembersLaston())->replaceArray(['user_id' => $GLOBALS['auth']['id']]);
            (new \Databases\StatsIps())->replaceArray([
                'user_id' => $GLOBALS['auth']['id'],
                'ip' => server('REMOTE_ADDR'),
                'country' => ip2country(),
            ]);
        }
    }

    $include = '';
    if ($_loadFileName && preg_match('/^[a-z0-9_\/-]+$/i', $_loadFileName) && strpos($_loadFileName, '..') === false)
    {
        if (is_file('../include/' . $_loadFileName . '.php'))
        {
            if (strpos($_loadFileName, '/admin/') !== false && !$GLOBALS['auth']['sysop'])
            {
                //NOTHING
            }
            elseif (strpos($_loadFileName, '/member/') !== false && !$GLOBALS['auth']['id'])
            {
                //NOTHING
            }
            else
            {
                $include = '../include/' . $_loadFileName . '.php';
            }
        }
        else
        {
            $include = '../include/show/error.php';
        }
    }

    if ($include == '')
    {
        header('Location: ./?s=finished');
        die;
    }

    if ($_loadFileName && strpos($_loadFileName, 'action/') === 0)
    {
        csrfCheck();
    }

    if ($_loadFileName && strpos($_loadFileName, 'ajax/') === 0)
    {
        csrfCheck();
    }

    if (!$imageRead) {
        (new \Databases\TilesPending())->deleteExpired();
    }

    if ($include)
    {
        include($include);
    }

    function loadRequestViewer(bool $imageRead): array
    {
        $viewer = loadAuthMember(!$imageRead);
        if ($imageRead && !cookie('emulate')) {
            return $viewer;
        }
        $viewer = setPermissions($viewer);
        if (!empty($viewer['emulate']) && cookie('emulate')) {
            $emulated = (new \Databases\Members())->selectWhereRow(['email' => cookie('emulate')]);
            if ($emulated) {
                return setPermissions($emulated);
            }
        }
        return $viewer;
    }

    function setPermissions($user)
    {
        $sysop = false;
        $rows = (new \Databases\Permissions())->selectForViewer($user['id']);
        foreach ($rows as $row) {
            $granted = $user['id'] && $row['user_id'] !== null
                && ($row['ip'] == '' || $row['ip'] == server('REMOTE_ADDR'));
            $user[$row['permission']] = $granted;
            if ($granted) {
                $sysop = true;
            }
        }
        $user['sysop'] = $sysop;
        return $user;
    }
