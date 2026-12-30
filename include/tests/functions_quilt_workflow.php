<?php

declare(strict_types=1);

// Exercise the real grid and border checks without connecting to MySQL.
namespace DatabasesSchemes {
    class PrimaryKey
    {
        public static array $tiles = [];

        public function sqlRead(string $sql, array $params): array
        {
            return self::$tiles;
        }

        public function count(array $filters): int
        {
            return count(self::$tiles);
        }

        public function selectWhereRow(array $filters): ?array
        {
            foreach (self::$tiles as $row) {
                if ($row['matrix_x'] == $filters['matrix_x'] && $row['matrix_y'] == $filters['matrix_y']
                    && $row['visibility'] >= ($filters['visibility >='] ?? -1)) {
                    return $row;
                }
            }
            return null;
        }
    }
}

namespace Databases {
    class Quilts
    {
        public static bool $finished = false;
        public function findMetadataById(int $id): array
        {
            return [
                'quilt_width' => 3, 'quilt_height' => 3, 'tile_width' => 100, 'tile_height' => 100,
                'finished' => self::$finished, 'edge_wrap' => 2, 'show_all' => 1,
                'start_anywhere' => 0, 'work_on_all' => 1, 'multiple' => 1,
            ];
        }
    }

    class TilesPending
    {
        public function countByQuilt(int $id): int { return 0; }
        public function countByQuiltAndUser(int $id, int $userId): int { return 0; }
        public static int $loads = 0;
        public static array $pending = [];
        public function selectNeighborhood(int $id, array $xs, array $ys): array
        {
            self::$loads++;
            return self::$pending;
        }
    }

    class QuiltsPermissions
    {
        public function hasActivePermissionByUserAndQuilt(int $userId, int $id): bool { return true; }
    }
}

namespace {
    use Databases\Quilts;
    use Databases\Tiles;

    require_once __DIR__ . '/_functions_test_helpers.php';
    require_once __DIR__ . '/../classes/Databases/Tiles.php';
    require_once __DIR__ . '/../functions/tile_get_sides.php';
    require_once __DIR__ . '/../functions/tile_is_available.php';
    require_once __DIR__ . '/../functions/output.php';

    function getUsername(int $id): string { return 'Test artist'; }
    function safeAttr(string $value): string { return $value; }

    $GLOBALS['auth'] = ['id' => 7];
    $tiles = new Tiles();
    $first = ['matrix_x' => 1, 'matrix_y' => 1, 'visibility' => 0, 'user_id' => 7, 'tile_id' => 1, 'comment' => ''];
    $second = ['matrix_x' => 2, 'tile_id' => 2] + $first;
    Tiles::$tiles = [$first, $second];
    assertTrue($tiles->hasCompleteGrid(1, 2, 1), 'Two distinct approved positions complete a two-cell quilt.');
    Tiles::$tiles = [$first, $first];
    assertFalse($tiles->hasCompleteGrid(1, 2, 1), 'Duplicate positions cannot substitute for a missing tile.');
    Tiles::$tiles = [$first, ['visibility' => -1] + $second];
    assertFalse($tiles->hasCompleteGrid(1, 2, 1), 'An unapproved tile cannot finish a quilt.');
    assertSameValue(0, tileIsAvailable(1, 2, 1, 1, 1)[1], 'Instant display never publishes a pending tile in the shared image.');
    assertSameValue(1, tileIsAvailable(1, 2, 1)[1], 'Moderators retain the preview.');

    Tiles::$tiles = [['matrix_y' => 3] + $second];
    assertSameValue('TC', tileGetSides(1, 2, 1), 'Bottom row supplies the top border.');
    assertSameValue(1, tileIsAvailable(1, 2, 1)[0], 'Wrapped adjacency allows checkout.');
    assertSameValue(1, \Databases\TilesPending::$loads, 'Center and neighbor checks share a single lookup.');
    \Databases\TilesPending::$pending = [2 => [3 => ['user_id' => 8]]];
    assertSameValue(0, tileIsAvailable(1, 2, 1)[0], 'An active wrapped checkout blocks adjacency.');
    assertSameValue(2, \Databases\TilesPending::$loads, 'A separate lookup sees changes to checkouts.');
    Quilts::$finished = true;
    assertSameValue([0, 0], array_slice(tileIsAvailable(1, 1, 1), 0, 2), 'A missing cell in a finished quilt is unavailable.');
    finishTest('functions_quilt_workflow.php');
}
