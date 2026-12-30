<?php
/** Render the supplied photo or a local monogram without a request for image zero. */
function memberPortrait(string $name, ?int $imageId, int $width = THUMB_WIDTH, int $height = THUMB_HEIGHT): string
{
    $label = safeAttr($name);
    if ($imageId > 0) {
        return '<img class="member-portrait" loading="lazy" decoding="async" src="?g=thumb&amp;i=' . $imageId
            . '" alt="Profile photo of ' . $label . '" width="' . $width . '" height="' . $height . '">';
    }
    // Split names like Blue-Bird and BlueBird without changing the displayed handle.
    $parts = preg_split('/[^a-zA-Z0-9]+|(?<=[a-z])(?=[A-Z])/', $name, -1, PREG_SPLIT_NO_EMPTY);
    $initials = $parts[0][0] ?? '?';
    if (count($parts) > 1) {
        $initials .= end($parts)[0];
    }
    $tone = crc32(strtolower($name)) % 6;
    return '<span role="img" aria-label="' . $label . '" class="member-portrait monogram tone-' . $tone
        . '" style="width:' . $width . 'px;aspect-ratio:' . $width . '/' . $height . ';font-size:' . round($height * 0.34)
        . 'px">' . strtoupper($initials) . '</span>';
}
