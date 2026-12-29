<?php
    namespace Databases;

    class QuiltsPermissions extends \DatabasesSchemes\PrimaryKeyComposite {

        protected string $database = 'quiltsco';
        protected array $fields = ['user_id', 'quilt_id', 'permission', 'active'];
        protected array $primaryKey = ['user_id', 'quilt_id'];
        protected string $tableName = 'quilts_permissions';


        public function hasPermissionByUserAndQuilt(int $userId, int $quiltId): bool
        {
            return (bool)$this->count([
                'user_id' => $userId,
                'quilt_id' => $quiltId,
            ]);
        }

        public function hasRootPermissionByUserAndQuilt(int $userId, int $quiltId): bool
        {
            return (bool)$this->count([
                'user_id' => $userId,
                'quilt_id' => $quiltId,
                'permission' => 'root',
            ]);
        }

        public function hasActivePermissionByUserAndQuilt(int $userId, int $quiltId): bool
        {
            return (bool)$this->count([
                'user_id' => $userId,
                'quilt_id' => $quiltId,
                'active' => '1',
            ]);
        }

        public function selectWithMembersByQuilt(int $quiltId): array
        {
            return $this->sqlRead(
                'SELECT * FROM quilts_permissions INNER JOIN members ON quilts_permissions.user_id = members.id WHERE quilts_permissions.quilt_id = ? ORDER BY quilts_permissions.permission DESC, members.username',
                [$quiltId]
            );
        }

        public function grantPermission(int $userId, int $quiltId, string $permission): void
        {
            $inserted = $this->insertArray([
                'user_id' => $userId,
                'quilt_id' => $quiltId,
                'permission' => $permission,
                'active' => $permission === 'root' ? 1 : 0,
            ]);
            if (!$inserted) {
                throw new \RuntimeException('Could not grant quilt permission.');
            }
        }

        public function findByUserAndQuilt(int $userId, int $quiltId): ?array
        {
            return $this->selectWhereRow(['user_id' => $userId, 'quilt_id' => $quiltId]);
        }

        public function findRootByUserAndQuilt(int $userId, int $quiltId): ?array
        {
            return $this->selectWhereRow(['user_id' => $userId, 'quilt_id' => $quiltId, 'permission' => 'root']);
        }

        public function activate(int $userId, int $quiltId): void
        {
            $this->updateWhere(['active' => '1'], ['user_id' => $userId, 'quilt_id' => $quiltId]);
        }

        public function deactivate(int $userId, int $quiltId): void
        {
            $this->updateWhere(['active' => '0'], ['user_id' => $userId, 'quilt_id' => $quiltId]);
        }

        public function deleteByUserAndQuilt(int $userId, int $quiltId): void
        {
            $this->deleteWhere(['user_id' => $userId, 'quilt_id' => $quiltId]);
        }

        public function countByUser(int $userId): int
        {
            return $this->count(['user_id' => $userId]);
        }

        public function countRootByUserAndQuilt(int $userId, int $quiltId): int
        {
            return $this->count(['user_id' => $userId, 'quilt_id' => $quiltId, 'permission' => 'root']);
        }

        public function selectByUserAndQuilt(int $userId, int $quiltId): array
        {
            return $this->selectWhere(['user_id' => $userId, 'quilt_id' => $quiltId]);
        }

        public function selectModerationByUser(int $userId): array
        {
            return $this->sqlRead(
                'SELECT p.quilt_id, p.permission, p.active, q.id, q.name, q.quilt_width, q.quilt_height,
                        q.tile_width, q.tile_height, q.posted_on, q.modified_on, q.finished,
                        (SELECT COUNT(*) FROM tiles t WHERE t.quilt_id = q.id) AS tile_count,
                        (SELECT COUNT(*) FROM tiles_pending t WHERE t.quilt_id = q.id) AS pending_count,
                        (SELECT COUNT(*) FROM tiles t WHERE t.quilt_id = q.id AND t.deleted = 0) AS current_count,
                        (SELECT COUNT(DISTINCT (t.matrix_y - 1) * q.quilt_width + t.matrix_x)
                           FROM tiles t WHERE t.quilt_id = q.id AND t.deleted = 0 AND t.visibility >= 0
                             AND t.matrix_x BETWEEN 1 AND q.quilt_width AND t.matrix_y BETWEEN 1 AND q.quilt_height) AS approved_positions
                 FROM quilts_permissions p JOIN quilts q ON q.id = p.quilt_id
                 WHERE p.user_id = ? ORDER BY p.quilt_id DESC',
                [$userId]
            );
        }

    }
