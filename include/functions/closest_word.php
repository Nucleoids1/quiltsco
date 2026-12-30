<?php
function closestWord($sentince, $chars = 250)
{
    if (mb_strlen($sentince, 'UTF-8') <= $chars) return $sentince;
    $prefix = mb_substr($sentince, 0, $chars + 1, 'UTF-8');
    $space = strrpos($prefix, ' ');
    if ($space === false) return $sentince;
    // The space gives us a safe byte boundary regardless of the preceding script.
    $short = preg_replace('/[^\p{L}\p{N}\p{M}\p{So}]+$/u', '', substr($prefix, 0, $space));
    return $short === null || $short === '' ? $sentince : $short . '...';
}
