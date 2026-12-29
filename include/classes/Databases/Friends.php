<?php
    namespace Databases;

    class Friends extends \DatabasesSchemes\PrimaryKeyComposite {

        protected string $database = 'quiltsco';
        protected array $fields = ['user_id', 'friend_id'];
        protected array $primaryKey = ['user_id', 'friend_id'];
        protected string $tableName = 'friends';

        public function addFriend(int $userId, int $friendId): void
        {
            $this->replaceArray([
                'user_id' => $userId,
                'friend_id' => $friendId,
            ]);
        }

        public function findByUserIdPage(int $userId, int $limit, int $offset): array
        {
            return $this->sqlRead(
                'SELECT f.friend_id, m.username, m.main_image_id FROM friends f LEFT JOIN members m ON m.id = f.friend_id
                 WHERE f.user_id = ? ORDER BY f.friend_id' . $this->buildLimitOffsetClause($limit, $offset),
                [$userId]
            );
        }

        public function deleteByUserIdAndFriendId(int $userId, int $friendId): void
        {
            $this->deleteWhere(['user_id' => $userId, 'friend_id' => $friendId]);
        }

        public function findByUserIdAndFriendId(int $userId, int $friendId): ?array
        {
            return $this->selectWhereRow(['user_id' => $userId, 'friend_id' => $friendId]);
        }

        public function countByUserId(int $userId): int
        {
            return $this->count(['user_id' => $userId]);
        }

        public function countByFriendId(int $userId): int
        {
            return $this->count(['friend_id' => $userId]);
        }

        public function countAll(): int
        {
            return $this->count([]);
        }

    }
