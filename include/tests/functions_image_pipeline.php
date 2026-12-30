<?php

declare(strict_types=1);

namespace Databases {
    class ImagesBinaries
    {
        public static string $full;
        public static string $thumb;
        public function updateFullImageData(int $id, string $bytes): void { self::$full = $bytes; }
        public function updateThumbImageData(int $id, string $bytes): void { self::$thumb = $bytes; }
    }
    class ImagesHashes
    {
        public static int $checks = 0;
        public function findDuplicate(string $hash, int $size): array
        {
            self::$checks++;
            return ['image_id' => 42];
        }
        public function updateFullHash(int $id, string $hash, int $size): void {}
        public function updateThumbHash(int $id, string $hash, int $size): void {}
    }
}

namespace {
    require_once __DIR__ . '/_functions_test_helpers.php';
    chdir(dirname(__DIR__, 2) . '/website');
    require_once __DIR__ . '/../functions/general.php';
    require_once __DIR__ . '/../functions/image_upload.php';
    define('THUMB_WIDTH', 100);
    define('THUMB_HEIGHT', 75);

    $level = ob_get_level();
    $im = imagecreatetruecolor(300, 1200);
    foreach (['image/png', 'image/jpeg', 'image/gif'] as $mime) {
        $dims = shrinkImage($im, '', $mime, 400, 300, 1);
        assertSameValue([75, 300], $dims, 'Portrait fits inside both limits.');
        $info = getimagesizefromstring(\Databases\ImagesBinaries::$full);
        assertSameValue($dims, [$info[0], $info[1]], 'Stored dimensions match encoded image.');
        assertSameValue($mime, $info['mime'], 'Full image retains its format.');
        thumbImage($im, $mime, 100, 75, 1);
        $info = getimagesizefromstring(\Databases\ImagesBinaries::$thumb);
        assertSameValue([100, 75, $mime], [$info[0], $info[1], $info['mime']], 'Thumbnail dimensions and format.');
    }
    assertThrows(fn() => encodedImage($im, 'unknown'), InvalidArgumentException::class, 'Reject an unknown image format.');
    assertSameValue($level, ob_get_level(), 'Encoding preserves outer response buffers.');

    $file = tempnam(sys_get_temp_dir(), 'quilt-image-');
    try {
        imagepng($im, $file);
        $_FILES['picture'] = ['name' => 'sample.png', 'tmp_name' => $file, 'size' => filesize($file)];
        assertSameValue(42, processUploads()[1], 'Detect duplicates in the normal upload path.');
        assertSameValue(42, processFile($file)[1], 'Detect duplicates from the ZIP processing path.');
        assertSameValue(2, \Databases\ImagesHashes::$checks, 'Use one lookup per upload.');
    } finally {
        unlink($file);
    }
    finishTest('functions_image_pipeline.php');
}
