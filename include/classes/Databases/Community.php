<?php
    namespace Databases;

    class Community extends \DatabasesSchemes\PrimaryKey {

        protected string $database = 'quiltsco';
        protected bool $autoincrement = true;
        protected array $fields = ['community_id', 'community_name', 'community_creator', 'community_created_on', 'community_deleted'];
        protected string $primaryKey = 'community_id';
        protected string $tableName = 'community';

        public function createCommunity(string $name, int $creatorId): int
        {
            return $this->insertArray([
                'community_name' => $name,
                'community_creator' => $creatorId,
                'community_created_on' => date('Y-m-d H:i:s', server('REQUEST_TIME')),
            ]);
        }

        public function findById(int $id): ?array
        {
            return $this->selectPrimaryKey($id);
        }

        public function selectAllWithStats(): array
        {
            return $this->sqlRead(
                'SELECT c.*, COALESCE(t.threads, 0) AS forum_threads, COALESCE(t.messages, 0) AS forum_messages
                 FROM community c LEFT JOIN (
                     SELECT s.community_id, SUM(f.forum_threads) AS threads, SUM(f.forum_messages) AS messages
                     FROM community_sections s JOIN community_forums f ON f.section_id = s.section_id
                     GROUP BY s.community_id
                 ) t ON t.community_id = c.community_id ORDER BY c.community_id'
            );
        }

        public function selectAllOrderedById(): array
        {
            return $this->selectWhere([], 'community_id');
        }

        public function updateName(int $communityId, string $name): void
        {
            $this->updateWhere([
                'community_name' => $name,
            ], [
                'community_id' => $communityId,
            ]);
        }

    }
