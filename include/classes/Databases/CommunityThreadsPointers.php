<?php
    namespace Databases;

    class CommunityThreadsPointers extends \DatabasesSchemes\PrimaryKeyComposite {

        protected string $database = 'quiltsco';
        protected array $fields = ['thread_id', 'user_id', 'message_id'];
        protected array $primaryKey = ['user_id', 'thread_id'];
        protected string $tableName = 'community_threads_pointers';

        public function findByUserAndThread(int $userId, int $threadId): ?array
        {
            return $this->selectWhereRow([
                'user_id' => $userId,
                'thread_id' => $threadId,
            ]);
        }

        public function updateReadPointer(int $threadId, int $userId, int $messageId): void
        {
            $this->insertArrayUpdateRow(
                [
                    'thread_id' => $threadId,
                    'user_id' => $userId,
                    'message_id' => $messageId
                ],
                ['message_id' => $messageId]
            );
        }

        public function markRead(int $userId, array $threads): void
        {
            foreach (array_chunk($threads, 250) as $batch) {
                $params = [];
                foreach ($batch as $thread) {
                    array_push($params, $thread['thread_id'], $userId, $thread['thread_last_message_id']);
                }
                $values = implode(', ', array_fill(0, count($batch), '(?, ?, ?)'));
                $this->sqlWrite(
                    "INSERT INTO community_threads_pointers (thread_id, user_id, message_id) VALUES $values AS incoming
                     ON DUPLICATE KEY UPDATE message_id = GREATEST(community_threads_pointers.message_id, incoming.message_id)",
                    $params
                );
            }
        }

        public function upsertPointer(int $threadId, int $userId, int $messageId): void
        {
            $this->replaceArray([
                'thread_id' => $threadId,
                'user_id' => $userId,
                'message_id' => $messageId,
            ]);
        }

        public function deleteByThreadId(int $threadId): void
        {
            $this->deleteWhere(['thread_id' => $threadId]);
        }

    }
