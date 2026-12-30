<?php
    namespace Databases;

    class Members extends \DatabasesSchemes\PrimaryKey {

        protected string $database = 'quiltsco';
        protected bool $autoincrement = true;
        protected array $fields = ['id', 'username', 'email', 'password', 'main_image_id', 'deleted', 'created_on'];
        protected string $primaryKey = 'id';
        protected string $tableName = 'members';

        public function navigationCounts(int $userId): array
        {
            return $this->sqlReadRow(
                'SELECT
                    (SELECT COUNT(*) FROM messages WHERE recipiant_id = ? AND viewed = 0) AS unread,
                    (SELECT COUNT(*) FROM tiles t JOIN quilts_permissions p ON p.quilt_id = t.quilt_id
                     WHERE p.user_id = ? AND t.visibility = -1 AND t.deleted = 0) AS approvals,
                    (SELECT COUNT(*) FROM tiles_pending WHERE user_id = ?) AS pending,
                    (SELECT COUNT(*) FROM tiles WHERE user_id = ? AND deleted = 0) AS completed,
                    (SELECT COUNT(*) FROM gallery_images WHERE user_id = ?) AS gallery,
                    (SELECT COUNT(*) FROM quilts_permissions WHERE user_id = ?) AS quilts,
                    (SELECT COUNT(*) FROM friends WHERE user_id = ?) AS friends',
                array_fill(0, 7, $userId)
            );
        }

        public function selectDisplayByIds(array $userIds): array
        {
            $ids = array_values(array_unique($userIds));
            if (!$ids) {
                return [];
            }
            $in = implode(',', array_fill(0, count($ids), '?'));
            return $this->sqlRead(
                "SELECT m.id, m.username, m.main_image_id, l.laston FROM members m
                 LEFT JOIN members_laston l ON l.user_id = m.id WHERE m.id IN ($in)",
                $ids, ['arrayKey' => 'id']
            );
        }

        public function findByUsernameExcludingUserId(string $username, int $excludeUserId): ?array
        {
            return $this->selectWhereRow([
                'username' => $username,
                'id !=' => $excludeUserId,
            ]);
        }

        public function findActiveByEmailOrUsername(string $emailOrUsername): ?array
        {
            return $this->sqlReadRow(
                "SELECT * FROM members WHERE (email = ? OR username = ?) AND deleted = '0'",
                [$emailOrUsername, $emailOrUsername]
            );
        }

        public function countByUsernamePrefix(string $prefix): int
        {
            $row = $this->sqlReadRow(
                'SELECT COUNT(*) AS num FROM members WHERE username LIKE ?',
                [$prefix . '%']
            );

            return (int)($row['num'] ?? 0);
        }

        public function selectPageByUsername(int $offset, int $limit): array
        {
            return $this->sqlRead(
                'SELECT id, username, main_image_id FROM members ORDER BY username' . $this->buildLimitOffsetClause($limit, $offset)
            );
        }

        public function selectPageByUsernamePrefix(string $prefix, int $offset, int $limit): array
        {
            return $this->sqlRead(
                'SELECT id, username, main_image_id FROM members WHERE username LIKE ? ORDER BY username' . $this->buildLimitOffsetClause($limit, $offset),
                [$prefix . '%']
            );
        }

        public function createMember(string $username, string $password, string $email): int
        {
            return $this->insertArray([
                'username' => $username,
                'password' => $password,
                'email' => $email,
                'created_on' => date('Y-m-d H:i:s', server('REQUEST_TIME')),
            ]);
        }

        public function findById(int $id): ?array
        {
            return $this->selectPrimaryKey($id);
        }

        public function findByUsername(string $username): ?array
        {
            return $this->selectWhereRow(['username' => $username]);
        }

        public function findByEmail(string $email): ?array
        {
            return $this->selectWhereRow(['email' => $email]);
        }

        public function findActiveById(int $id): ?array
        {
            return $this->selectWhereRow(['id' => $id, 'deleted' => '0']);
        }

        public function countAll(): int
        {
            return $this->count([]);
        }

        public function countByUsername(string $username): int
        {
            return $this->count(['username' => $username]);
        }

        public function countByEmail(string $email): int
        {
            return $this->count(['email' => $email]);
        }

        public function updateUsername(int $id, string $username): void
        {
            $this->updateWhere(['username' => $username], ['id' => $id]);
        }

        public function updatePassword(int $id, string $password): void
        {
            $this->updateWhere(['password' => $password], ['id' => $id]);
        }

        public function updatePasswordByEmail(string $email, string $password): void
        {
            $this->updateWhere(['password' => $password], ['email' => $email]);
        }

        public function updateEmail(int $id, string $email): void
        {
            $this->updateWhere(['email' => $email], ['id' => $id]);
        }

        public function setMainImage(int $userId, int $imageId): void
        {
            $this->updateWhere(['main_image_id' => $imageId], ['id' => $userId]);
        }


    }
