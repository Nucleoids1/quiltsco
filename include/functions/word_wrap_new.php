<?php
function wordWrapNew($sentince, $nl2br = 0, $chars = 50)
{
    $return = '';
    while (strstr($sentince, '  ')) {
        $sentince = str_replace('  ', ' ', $sentince);
    }
    if ($nl2br) {
        $sentince = str_replace("\r", '', str_replace("\n", ' [CRLF] ', ' ' . $sentince . ' '));
    } else {
        $sentince = str_replace("\r", '', str_replace("\n", ' ', ' ' . $sentince . ' '));
    }
    $words = explode(' ', $sentince);
    foreach ($words as $word) {
        if ($word === '') {
            continue;
        }

        $return .= $return === '' ? '' : ' ';
        $isEmail = filter_var($word, FILTER_VALIDATE_EMAIL) !== false;
        $hasScheme = preg_match('~^https?://~i', $word);
        $isDomain = preg_match('~^[a-z0-9.-]+\.(?:com|org|net)(?:[/?#:]|$)~i', $word);
        if (!$isEmail && !$hasScheme && !$isDomain) {
            $return .= wordwrap($word, $chars, ' ', true);
            continue;
        }

        // Callers pass HTML-escaped message text. Escape attribute values exactly once.
        $url = $isEmail ? 'mailto:' . $word : ($hasScheme ? $word : 'https://' . $word);
        $href = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        if (strlen($word) > 40) {
            $return .= '[<a href="' . $href . '">' . ($isEmail ? 'email' : 'link') . '</a>]';
        } else {
            $return .= '<a href="' . $href . '">' . ($isEmail ? $word : $href) . '</a>';
        }
    }
    if ($nl2br) {
        $return = str_replace('[CRLF]', "\r\n", $return);
    }
    return trim($return);
}
