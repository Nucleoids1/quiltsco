<?php

function encodedImage(GdImage $image, string $mime): string
{
    ob_start();
    try {
        $ok = match ($mime) {
            'image/jpeg' => imagejpeg($image, null, 90),
            'image/png' => imagepng($image),
            'image/gif' => imagegif($image),
            default => throw new InvalidArgumentException('Unsupported image format'),
        };
        $bytes = ob_get_contents();
        if (!$ok || $bytes === false || $bytes === '') {
            throw new RuntimeException('Could not encode image');
        }
        return $bytes;
    } finally {
        ob_end_clean();
    }
}
