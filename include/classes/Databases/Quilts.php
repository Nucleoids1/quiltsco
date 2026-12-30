<?php
    namespace Databases;

    class Quilts extends \DatabasesSchemes\PrimaryKey {

        protected string $database = 'quiltsco';
        protected bool $autoincrement = true;
        protected array $fields = ['id', 'name', 'description', 'quilt_width', 'quilt_height', 'tile_width', 'tile_height', 'score_minimum', 'score_maximum', 'timelimit', 'side_pixels', 'level', 'show_all', 'work_on_all', 'start_anywhere', 'multiple', 'photographs_allowed', 'edge_wrap', 'moderated', 'active', 'finished', 'posted_on', 'modified_on', 'data_thumb', 'data_full_jpg', 'data_full_png'];
        protected string $primaryKey = 'id';
        protected string $tableName = 'quilts';

        private function metadataFields(): string
        {
            return implode(', ', array_diff($this->fields, ['data_thumb', 'data_full_jpg', 'data_full_png']));
        }

        public function findMetadataById(int $id): ?array
        {
            return $this->selectWhereRow(['id' => $id], '', ['fields' => $this->metadataFields()]);
        }

        public function findCachedImage(int $id, string $field): ?array
        {
            if (!in_array($field, ['data_thumb', 'data_full_jpg', 'data_full_png'], true)) {
                throw new \InvalidArgumentException('Unknown quilt image format');
            }
            return $this->selectWhereRow(['id' => $id], '', ['fields' => 'id, ' . $field]);
        }

        public function findUnfinishedById(int $quiltId): ?array
        {
            return $this->selectWhereRow([
                'id' => $quiltId,
                'finished' => '0',
            ], '', ['fields' => $this->metadataFields()]);
        }

        public function createQuilt(
            string $name,
            string $description,
            int $quiltWidth,
            int $quiltHeight,
            int $tileWidth,
            int $tileHeight,
            int $timelimit,
            int $sidePixels,
            int $level,
            int $showAll,
            int $workOnAll,
            int $multiple,
            int $moderated,
            int $edgeWrap,
            int $photographsAllowed,
            int $startAnywhere,
            int $ownerId
        ): int {
            $now = date('Y-m-d H:i:s', server('REQUEST_TIME'));
            $values = [
                'name' => $name,
                'description' => $description,
                'quilt_width' => $quiltWidth,
                'quilt_height' => $quiltHeight,
                'tile_width' => $tileWidth,
                'tile_height' => $tileHeight,
                'timelimit' => $timelimit,
                'side_pixels' => $sidePixels,
                'level' => $level,
                'show_all' => $showAll,
                'work_on_all' => $workOnAll,
                'multiple' => $multiple,
                'moderated' => $moderated,
                'edge_wrap' => $edgeWrap,
                'photographs_allowed' => $photographsAllowed,
                'start_anywhere' => $startAnywhere,
                'score_minimum' => 0,
                'score_maximum' => 0,
                'active' => 1,
                'finished' => 0,
                'data_thumb' => '',
                'data_full_jpg' => '',
                'data_full_png' => '',
                'posted_on' => $now,
                'modified_on' => $now,
            ];

            // Both records use the same database and master connection.
            $connection = $this->sql->connect('master');
            if (!$connection->begin_transaction()) {
                throw new \RuntimeException('Unable to start quilt creation.');
            }
            try {
                $id = $this->insertArray($values);
                if (!$id) {
                    throw new \RuntimeException('Could not save quilt.');
                }
                (new QuiltsPermissions())->grantPermission($ownerId, $id, 'root');
                if (!$connection->commit()) {
                    throw new \RuntimeException('Could not commit quilt creation.');
                }
                return $id;
            } catch (\Throwable $error) {
                $connection->rollback();
                throw $error;
            }
        }

        public function findById(int $id): ?array
        {
            return $this->selectPrimaryKey($id);
        }

        public function countActive(): int
        {
            return $this->count(['finished' => '0']);
        }

        public function countFinished(): int
        {
            return $this->count(['finished' => 1]);
        }

        public function selectActivePage(int $limit, int $offset): array
        {
            return $this->selectPageWithStats(0, $limit, $offset);
        }

        public function selectFinishedPage(int $limit, int $offset): array
        {
            return $this->selectPageWithStats(1, $limit, $offset);
        }

        private function selectPageWithStats(int $finished, int $limit, int $offset): array
        {
            $rows = $this->selectWhere(['finished' => $finished], 'modified_on DESC, id DESC', $limit,
                ['offset' => $offset, 'fields' => $this->metadataFields()]);
            if (!$rows) {
                return [];
            }

            // Restrict aggregation to this page. Joining pending rows to tiles would multiply the totals.
            $ids = array_column($rows, 'id');
            $in = implode(',', array_fill(0, count($ids), '?'));
            $totals = $this->sqlRead(
                "SELECT quilt_id, COUNT(*) AS completed, SUM(seconds) AS seconds, COUNT(DISTINCT user_id) AS artists
                 FROM tiles WHERE quilt_id IN ($in) AND deleted = 0 AND visibility >= 0 GROUP BY quilt_id",
                $ids, ['arrayKey' => 'quilt_id']
            );
            $pending = $finished ? [] : $this->sqlRead(
                "SELECT quilt_id, COUNT(*) AS pending FROM tiles_pending WHERE quilt_id IN ($in) GROUP BY quilt_id",
                $ids, ['arrayKey' => 'quilt_id', 'arrayValue' => 'pending']
            );
            foreach ($rows as $index => $row) {
                $id = $row['id'];
                $rows[$index]['stats'] = ($totals[$id] ?? ['completed' => 0, 'seconds' => 0, 'artists' => 0])
                    + ['pending' => $pending[$id] ?? 0];
            }
            return $rows;
        }

        public function selectAllOrderedById(?int $id = null): array
        {
            return $this->selectWhere($id ? ['id' => $id] : [], 'id', 0, ['fields' => 'id, name']);
        }

        public function saveFullJpg(int $id, string $data): void
        {
            $this->updateWhere(['data_full_jpg' => $data], ['id' => $id]);
        }

        public function saveFullPng(int $id, string $data): void
        {
            $this->updateWhere(['data_full_png' => $data], ['id' => $id]);
        }

        public function saveThumbnail(int $id, string $data): void
        {
            $this->updateWhere(['data_thumb' => $data], ['id' => $id]);
        }

        public function touch(int $id): void
        {
            $this->updateWhere(['modified_on' => date('Y-m-d H:i:s', server('REQUEST_TIME'))], ['id' => $id]);
        }

        public function deleteById(int $id): void
        {
            $this->deletePrimaryKey($id);
        }

        public function update(
            int $id,
            string $name,
            string $description,
            int $timelimit,
            int $sidePixels,
            int $level,
            int $showAll,
            int $workOnAll,
            int $multiple,
            int $startAnywhere,
            int $moderated,
            int $photographsAllowed
        ): void {
            $this->updateWhere([
                'photographs_allowed' => $photographsAllowed,
                'name' => $name,
                'description' => $description,
                'timelimit' => $timelimit,
                'side_pixels' => $sidePixels,
                'level' => $level,
                'show_all' => $showAll,
                'work_on_all' => $workOnAll,
                'multiple' => $multiple,
                'start_anywhere' => $startAnywhere,
                'moderated' => $moderated,
            ], ['id' => $id]);
        }

        public function markFinished(int $id): void
        {
            $this->updateWhere(['finished' => '1'], ['id' => $id]);
        }

    }
