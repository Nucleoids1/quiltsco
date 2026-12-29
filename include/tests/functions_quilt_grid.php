<?php

declare(strict_types=1);

// Exercise the real grid queries with a counting database double. Any other read
// during the render (including a lookup for an empty cell or a name) is an error.
namespace DatabasesSchemes {
    class PrimaryKey
    {
        public static array $rows = [];
        public static array $reads = [];

        public function sqlRead(string $sql, array $params): array
        {
            self::$reads[] = $this->tableName;
            \assertSameValue([12], $params, 'Grid rows are restricted to the requested quilt.');
            \assertFalse(str_contains($sql, '*') || str_contains($sql, 'data_tile'), 'Grid reads exclude image bytes.');
            \assertContains('LEFT JOIN members', $sql, 'Grid rows include names and retain missing authors.');
            if ($this->tableName === 'tiles') {
                \assertContains('t.deleted = 0', $sql, 'Deleted tiles are not part of the grid.');
            }
            return self::$rows[$this->tableName];
        }

        public function count(array $filters): int
        {
            self::$reads[] = $this->tableName;
            \assertSameValue('quilts_permissions', $this->tableName, 'Only the active permission check needs a count.');
            return $filters['user_id'] === 7 && $filters['quilt_id'] === 12 && $filters['active'] == 1 ? 1 : 0;
        }
    }

    class PrimaryKeyComposite extends PrimaryKey {}
}

namespace {
    use DatabasesSchemes\PrimaryKey;

    require_once __DIR__ . '/_functions_test_helpers.php';
    require_once __DIR__ . '/../classes/Databases/Tiles.php';
    require_once __DIR__ . '/../classes/Databases/TilesPending.php';
    require_once __DIR__ . '/../classes/Databases/QuiltsPermissions.php';
    require_once __DIR__ . '/../functions/general.php';
    require_once __DIR__ . '/../functions/output.php';
    require_once __DIR__ . '/../functions/tile_is_available.php';

    $GLOBALS['auth'] = ['id' => 7];
    $quilt = [
        'id' => 12, 'quilt_width' => 15, 'quilt_height' => 15, 'tile_width' => 100, 'tile_height' => 100,
        'finished' => 0, 'edge_wrap' => 0, 'show_all' => 0, 'multiple' => 1, 'start_anywhere' => 0, 'work_on_all' => 1,
    ];
    $tile = [
        'tile_id' => 1, 'matrix_x' => 1, 'matrix_y' => 1, 'user_id' => 8, 'username' => 'artist',
        'seconds' => 30, 'comment' => '', 'visibility' => 1,
    ];
    foreach ([0, 1, 225] as $count) {
        PrimaryKey::$reads = [];
        PrimaryKey::$rows = ['tiles' => [], 'tiles_pending' => []];
        for ($i = 0; $i < $count; $i++) {
            PrimaryKey::$rows['tiles'][] = [
                'tile_id' => $i + 1, 'matrix_x' => $i % 15 + 1, 'matrix_y' => intdiv($i, 15) + 1,
                'user_id' => 8 + $i, 'username' => 'artist' . $i,
            ] + $tile;
        }
        $grid = new QuiltGrid($quilt, 7);
        $visible = $available = 0;
        for ($y = 1; $y <= 15; $y++) {
            for ($x = 1; $x <= 15; $x++) {
                [$free, $display] = tileIsAvailable(12, $x, $y, 1, 0, $grid);
                $visible += $display;
                $available += $free;
            }
        }
        assertSameValue($count, $visible, 'All visible tiles render.');
        assertSameValue([0 => 225, 1 => 2, 225 => 0][$count], $available, 'Only eligible cells can be checked out.');
        assertSameValue(['quilts_permissions', 'tiles', 'tiles_pending'], PrimaryKey::$reads, '225 cells require only three reads after loading quilt metadata.');
    }

    PrimaryKey::$rows = [
        'tiles' => [$tile, ['tile_id' => 2, 'matrix_x' => 4, 'visibility' => -1, 'username' => null, 'user_id' => 9] + $tile],
        'tiles_pending' => [['matrix_x' => 9, 'matrix_y' => 9, 'user_id' => 7, 'username' => 'viewer']],
    ];
    $grid = new QuiltGrid($quilt, 7);
    assertSameValue(['completed' => 1, 'seconds' => 30, 'artists' => 1, 'pending' => 1], $grid->statistics(), 'Approval and checkout counts remain distinct.');
    assertSameValue(0, tileIsAvailable(12, 2, 1, 1, 0, $grid)[0], 'The viewer has reached the checkout limit.');
    assertSameValue(1, tileIsAvailable(12, 4, 1, 1, 0, $grid)[1], 'An active moderator can preview unapproved work.');
    assertSameValue(0, tileIsAvailable(12, 4, 1, 1, 1, $grid)[1], 'Shared images exclude moderator previews.');
    assertContains('System', tileIsAvailable(12, 4, 1, 1, 1, $grid)[2], 'Missing members retain the fallback name.');
    assertContains('Viewer', tileIsAvailable(12, 9, 9, 1, 0, $grid)[2], 'The checkout includes its artist.');
    $GLOBALS['auth']['id'] = 10;
    assertThrows(fn() => tileIsAvailable(12, 4, 1, 1, 0, $grid), InvalidArgumentException::class, 'A snapshot belongs to one viewer.');
    $grid = new QuiltGrid(['edge_wrap' => 3] + $quilt, 10);
    assertSameValue(0, tileIsAvailable(12, 4, 1, 1, 0, $grid)[1], 'Ordinary viewers cannot preview unapproved work.');
    assertSameValue(1, tileIsAvailable(12, 15, 1, 1, 0, $grid)[0], 'Horizontal wrapping uses the first column.');
    assertSameValue(1, tileIsAvailable(12, 1, 15, 1, 0, $grid)[0], 'Vertical wrapping uses the first row.');
    finishTest('functions_quilt_grid.php');
}
