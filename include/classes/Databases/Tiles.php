<?php
    namespace Databases;

    class Tiles extends \DatabasesSchemes\PrimaryKey {

        protected string $database = 'quiltsco';
        protected bool $autoincrement = true;
        protected array $fields = ['tile_id', 'quilt_id', 'matrix_x', 'matrix_y', 'user_id', 'comment', 'started_on', 'posted_on', 'seconds', 'borders', 'visibility', 'deleted', 'views', 'cache_display', 'data_tile'];
        protected string $primaryKey = 'tile_id';
        protected string $tableName = 'tiles';

        public function selectGridByQuilt(int $quiltId, bool $imageOnly = false): array
        {
            if ($imageOnly) {
                return $this->sqlRead(
                    'SELECT matrix_x, matrix_y, tile_id, visibility, user_id, cache_display
                     FROM tiles WHERE quilt_id = ? AND deleted = 0 ORDER BY tile_id',
                    [$quiltId]
                );
            }
            return $this->sqlRead(
                'SELECT t.matrix_x, t.matrix_y, t.user_id, t.tile_id, t.visibility, t.comment, t.seconds, t.cache_display, m.username
                 FROM tiles t LEFT JOIN members m ON m.id = t.user_id
                 WHERE t.quilt_id = ? AND t.deleted = 0 ORDER BY t.tile_id',
                [$quiltId]
            );
        }

        // Both axes include the adjacent coordinates after applying the quilt's wrap rules.
        public function selectNeighborhood(int $id, array $xs, array $ys, bool $images = false): array
        {
            $fields = 'matrix_x, matrix_y, tile_id, visibility, user_id, comment' . ($images ? ', data_tile' : '');
            $rows = $this->sqlRead(
                "SELECT $fields FROM tiles WHERE quilt_id = ? AND deleted = 0
                 AND matrix_x IN (?, ?, ?) AND matrix_y IN (?, ?, ?) ORDER BY tile_id",
                [$id, ...$xs, ...$ys]
            );
            $cells = [];
            foreach ($rows as $row) {
                $cells[$row['matrix_x']][$row['matrix_y']] ??= $row;
            }
            return $cells;
        }

        public function findByQuiltAndMatrixNotDeleted(int $quiltId, int $x, int $y): ?array
        {
            return $this->selectWhereRow([
                'quilt_id' => $quiltId,
                'matrix_x' => $x,
                'matrix_y' => $y,
                'deleted' => 0,
            ]);
        }

        public function countByQuilt(int $quiltId): int
        {
            return $this->count([
                'quilt_id' => $quiltId,
            ]);
        }

        public function countByQuiltNotDeleted(int $quiltId): int
        {
            return $this->count([
                'quilt_id' => $quiltId,
                'deleted' => 0,
            ]);
        }

        public function hasCompleteGrid(int $quiltId, int $width, int $height): bool
        {
            // Each in-bounds position must have exactly one approved submission.
            $rows = $this->sqlRead(
                'SELECT matrix_x, matrix_y, visibility FROM tiles WHERE quilt_id = ? AND deleted = 0',
                [$quiltId]
            );
            if ($width < 1 || $height < 1 || count($rows) !== $width * $height) {
                return false;
            }
            $seen = [];
            foreach ($rows as $row) {
                $x = $row['matrix_x'];
                $y = $row['matrix_y'];
                if ($row['visibility'] < 0 || $x < 1 || $x > $width || $y < 1 || $y > $height || isset($seen[$x][$y])) {
                    return false;
                }
                $seen[$x][$y] = true;
            }
            return true;
        }

        public function findMetadataById(int $id): ?array
        {
            $fields = implode(', ', array_diff($this->fields, ['data_tile']));
            return $this->selectWhereRow(['tile_id' => $id], '', ['fields' => $fields]);
        }

        public function selectImagesByIds(int $quiltId, array $ids): array
        {
            if (!$ids) {
                return [];
            }
            $in = implode(',', array_fill(0, count($ids), '?'));
            return $this->sqlRead(
                "SELECT tile_id, matrix_x, matrix_y, data_tile FROM tiles WHERE quilt_id = ? AND deleted = 0 AND tile_id IN ($in)",
                [$quiltId, ...$ids]
            );
        }

        public function selectDistinctUserIdsByQuilt(int $quiltId): array
        {
            return $this->sqlRead(
                'SELECT DISTINCT(user_id) AS user_id FROM tiles WHERE quilt_id = ? AND deleted = ?',
                [$quiltId, 0]
            );
        }

        public function selectPendingApprovalsByUser(int $userId, int $offset, int $limit): array
        {
            return $this->sqlRead(
                "SELECT tile_id, quilt_id, matrix_x, matrix_y, user_id, comment FROM tiles WHERE quilt_id IN (SELECT quilt_id FROM quilts_permissions WHERE user_id = ?) AND visibility = '-1' AND deleted = 0 ORDER BY tile_id DESC" . $this->buildLimitOffsetClause($limit, $offset),
                [$userId]
            );
        }


        public function sumVisibleSecondsByQuilt(int $quiltId): int
        {
            $row = $this->sqlReadRow(
                'SELECT SUM(seconds) AS count FROM tiles WHERE quilt_id = ? AND visibility >= ? AND deleted = ?',
                [$quiltId, '0', '0']
            );

            return (int)($row['count'] ?? 0);
        }

        public function countDistinctVisibleUsersByQuilt(int $quiltId): int
        {
            $row = $this->sqlReadRow(
                'SELECT COUNT(DISTINCT(user_id)) AS count FROM tiles WHERE quilt_id = ? AND visibility >= ? AND deleted = ?',
                [$quiltId, '0', '0']
            );

            return (int)($row['count'] ?? 0);
        }

        public function sumVisibleSecondsByUser(int $userId): int
        {
            $row = $this->sqlReadRow(
                'SELECT SUM(seconds) AS count FROM tiles WHERE user_id = ? AND deleted = ? AND visibility >= ?',
                [$userId, '0', '0']
            );

            return (int)($row['count'] ?? 0);
        }

        public function countPendingApprovalsByUser(int $userId): int
        {
            $row = $this->sqlReadRow(
                "SELECT COUNT(*) AS count FROM tiles WHERE quilt_id IN (SELECT quilt_id FROM quilts_permissions WHERE user_id = ?) AND visibility = '-1' AND deleted = 0",
                [$userId]
            );

            return (int)($row['count'] ?? 0);
        }

        public function submitTile(
            int $quiltId,
            int $x,
            int $y,
            int $userId,
            string $comment,
            string $startedOn,
            int $seconds,
            string $borders,
            int $visibility,
            string $dataTile
        ): int {
            return $this->insertArray([
                'quilt_id' => $quiltId,
                'matrix_x' => $x,
                'matrix_y' => $y,
                'user_id' => $userId,
                'comment' => $comment,
                'started_on' => $startedOn,
                'posted_on' => date('Y-m-d H:i:s', server('REQUEST_TIME')),
                'seconds' => $seconds,
                'borders' => $borders,
                'visibility' => $visibility,
                'data_tile' => $dataTile,
            ]);
        }

        public function findForImage(int $tileId): ?array
        {
            return $this->sqlReadRow(
                'SELECT t.tile_id, t.quilt_id, t.matrix_x, t.matrix_y, t.visibility, t.data_tile,
                        q.finished, q.show_all
                 FROM tiles t JOIN quilts q ON q.id = t.quilt_id
                 WHERE t.tile_id = ? AND t.deleted = 0
                   AND t.matrix_x BETWEEN 1 AND q.quilt_width AND t.matrix_y BETWEEN 1 AND q.quilt_height',
                [$tileId]
            );
        }

        public function findById(int $id): ?array
        {
            return $this->selectPrimaryKey($id);
        }

        public function findPendingById(int $tileId): ?array
        {
            return $this->selectWhereRow([
                'tile_id' => $tileId,
                'visibility' => '-1',
                'deleted' => 0,
            ], '', ['fields' => 'quilt_id, user_id, comment']);
        }

        public function findByTileIdAndUserId(int $tileId, int $userId): ?array
        {
            return $this->selectWhereRow([
                'tile_id' => $tileId,
                'user_id' => $userId,
            ]);
        }

        public function findByQuiltAndMatrixVisible(int $quiltId, int $x, int $y): ?array
        {
            return $this->selectWhereRow([
                'quilt_id' => $quiltId,
                'matrix_x' => $x,
                'matrix_y' => $y,
                'visibility >=' => 0,
                'deleted' => 0,
            ]);
        }

        public function countVisibleByQuilt(int $quiltId): int
        {
            return $this->count([
                'quilt_id' => $quiltId,
                'visibility >=' => '0',
                'deleted' => '0',
            ]);
        }

        public function countByUserNotDeleted(int $userId): int
        {
            return $this->count([
                'user_id' => $userId,
                'deleted' => 0,
            ]);
        }

        public function countVisibleByUser(int $userId): int
        {
            return $this->count([
                'user_id' => $userId,
                'deleted' => '0',
                'visibility >=' => '0',
            ]);
        }

        public function countByQuiltAndUserNotDeleted(int $quiltId, int $userId): int
        {
            return $this->count([
                'quilt_id' => $quiltId,
                'user_id' => $userId,
                'deleted' => 0,
            ]);
        }

        public function decidePendingTile(int $tileId, bool $approve): bool
        {
            // Ignore a stale form if another moderator already handled the tile.
            return $this->updateWhere(
                ['visibility' => 0, 'deleted' => $approve ? 0 : 1, 'cache_display' => 0],
                ['tile_id' => $tileId, 'visibility' => -1, 'deleted' => 0]
            ) === 1;
        }

        public function updateComment(int $tileId, string $comment): void
        {
            $this->updateWhere(['comment' => $comment], ['tile_id' => $tileId]);
        }

        public function softDelete(int $tileId): void
        {
            $this->updateWhere(['deleted' => '1'], ['tile_id' => $tileId]);
        }

        public function setVisibility(int $tileId, int $visibility): void
        {
            $this->updateWhere(['visibility' => $visibility], ['tile_id' => $tileId]);
        }

        public function setCacheDisplayForTiles(int $quiltId, array $ids, int $display): void
        {
            if ($ids) {
                $in = implode(',', array_fill(0, count($ids), '?'));
                $this->sqlWrite("UPDATE tiles SET cache_display = ? WHERE quilt_id = ? AND deleted = 0 AND tile_id IN ($in)",
                    [$display, $quiltId, ...$ids]);
            }
        }

        public function countCachedByUser(int $userId): int
        {
            return $this->count(['user_id' => $userId, 'deleted' => 0, 'visibility >=' => 0, 'cache_display' => 1]);
        }

        public function countNonCachedByUser(int $userId): int
        {
            return $this->count(['user_id' => $userId, 'deleted' => 0, 'cache_display' => 0]);
        }

        public function selectTilePageByUser(int $userId, int $limit, int $offset, bool $cachedOnly = false): array
        {
            $sql = 'SELECT t.tile_id, t.user_id, t.quilt_id, t.comment, q.tile_width, q.tile_height, m.username
                    FROM tiles t LEFT JOIN quilts q ON q.id = t.quilt_id LEFT JOIN members m ON m.id = t.user_id
                    WHERE t.user_id = ? AND t.deleted = 0';
            if ($cachedOnly) {
                $sql .= ' AND t.visibility >= 0 AND t.cache_display = 1';
            }
            return $this->sqlRead($sql . ' ORDER BY t.tile_id DESC' . $this->buildLimitOffsetClause($limit, $offset), [$userId]);
        }

        public function incrementViews(int $tileId): void
        {
            $this->sqlWrite('UPDATE tiles SET views = views + 1 WHERE tile_id = ?', [$tileId]);
        }


    }
