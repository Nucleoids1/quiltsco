<?php
    namespace Databases;

    class CommunityThreads extends \DatabasesSchemes\PrimaryKey {

        protected string $database = 'quiltsco';
        protected bool $autoincrement = true;
        protected array $fields = ['thread_id', 'forum_id', 'thread_user_id', 'thread_posted_on', 'thread_last_user_id', 'thread_last_posted_on', 'thread_title', 'thread_sticky', 'thread_locked', 'thread_views', 'thread_messages', 'thread_vote', 'thread_quilt', 'thread_tile', 'thread_first_message_id', 'thread_last_message_id', 'thread_deleted'];
        protected string $primaryKey = 'thread_id';
        protected string $tableName = 'community_threads';

        private const VIEWER_FIELDS = 'CASE WHEN p.message_id IS NULL THEN t.thread_messages ELSE
                            (SELECT COUNT(*) FROM community_messages m WHERE m.thread_id = t.thread_id AND m.message_id > p.message_id)
                        END AS unread,
                        EXISTS (SELECT 1 FROM community_messages m WHERE m.thread_id = t.thread_id AND m.message_user_id = ?) AS replied,
                        (SELECT m.message_user_id FROM community_messages m
                         WHERE m.thread_id = t.thread_id ORDER BY m.message_id DESC LIMIT 1) AS latest_author';

        /**
         * Load the display details and read state for one forum page.
         */
        public function selectPageByForum(int $forumId, int $offset, int $limit, int $viewerId): array
        {
            return $this->sqlRead(
                'SELECT t.*, tile.tile_id, tile.comment AS tile_comment, q.id AS quilt_id, q.name AS quilt_name,
                        ' . self::VIEWER_FIELDS . '
                 FROM community_threads t
                 LEFT JOIN community_threads_pointers p ON p.thread_id = t.thread_id AND p.user_id = ?
                 LEFT JOIN tiles tile ON tile.tile_id = t.thread_tile
                 LEFT JOIN quilts q ON q.id = t.thread_quilt
                 WHERE t.forum_id = ? ORDER BY t.thread_sticky DESC, t.thread_last_posted_on DESC'
                 . $this->buildLimitOffsetClause($limit, $offset),
                [$viewerId, $viewerId, $forumId]
            );
        }

        // Apply the per-forum limit before counting replies or loading author details.
        private function recentInCommunity(): string
        {
            return 'SELECT t.*, ROW_NUMBER() OVER (
                        PARTITION BY t.forum_id ORDER BY t.thread_sticky DESC, t.thread_last_posted_on DESC, t.thread_id
                    ) AS position_in_forum
                    FROM community_threads t JOIN community_forums f ON f.forum_id = t.forum_id
                    JOIN community_sections s ON s.section_id = f.section_id
                    WHERE s.community_id = ? AND s.section_deleted = 0 AND f.forum_deleted = 0';
        }

        public function selectRecentForViewer(int $communityId, int $userId, int $limit): array
        {
            return $this->sqlRead(
                'SELECT t.*,
                        ' . self::VIEWER_FIELDS . '
                 FROM (' . $this->recentInCommunity() . ') t
                 LEFT JOIN community_threads_pointers p ON p.thread_id = t.thread_id AND p.user_id = ?
                 WHERE t.position_in_forum <= CAST(? AS UNSIGNED) ORDER BY t.forum_id, t.position_in_forum',
                [$userId, $communityId, $userId, $limit]
            );
        }

        public function countUnreadByForum(int $communityId, int $userId, int $limit): array
        {
            return $this->sqlRead(
                'SELECT t.forum_id, SUM(CASE WHEN p.message_id IS NULL THEN t.thread_messages ELSE
                    (SELECT COUNT(*) FROM community_messages m WHERE m.thread_id = t.thread_id
                     AND m.message_id > p.message_id AND m.message_id <= t.thread_last_message_id) END) AS unread
                 FROM (' . $this->recentInCommunity() . ') t
                 LEFT JOIN community_threads_pointers p ON p.thread_id = t.thread_id AND p.user_id = ?
                 WHERE t.position_in_forum <= CAST(? AS UNSIGNED) GROUP BY t.forum_id',
                [$communityId, $userId, $limit], ['arrayKey' => 'forum_id', 'arrayValue' => 'unread']
            );
        }

        public function selectRecentPointersByCommunity(int $communityId, int $limit): array
        {
            return $this->sqlRead(
                'SELECT t.thread_id, t.thread_last_message_id FROM (' . $this->recentInCommunity() . ') t
                 WHERE t.position_in_forum <= CAST(? AS UNSIGNED)', [$communityId, $limit]
            );
        }

        public function findById(int $id): ?array
        {
            return $this->selectPrimaryKey($id);
        }

        public function selectRecentByForum(int $forumId, int $limit): array
        {
            return $this->selectWhere([
                'forum_id' => $forumId,
            ], 'thread_sticky DESC, thread_last_posted_on DESC', $limit);
        }

        public function findThreadContext(string $threadId): ?array
        {
            return $this->sqlReadRow(
                "SELECT *
                FROM community_threads
                INNER JOIN community_forums
                    ON community_threads.forum_id = community_forums.forum_id
                INNER JOIN community_sections
                    ON community_forums.section_id = community_sections.section_id
                INNER JOIN community
                    ON community_sections.community_id = community.community_id
                WHERE community_threads.thread_id = ?
                AND community_forums.forum_deleted = '0'
                AND community_sections.section_deleted = '0'",
                [$threadId]
            );
        }

        public function findThreadContextForDisplay(string $threadId): ?array
        {
            return $this->sqlReadRow(
                'SELECT * FROM community_threads, community_forums, community_sections, community WHERE community_threads.thread_id = ? AND community_threads.forum_id = community_forums.forum_id AND community_forums.section_id = community_sections.section_id AND community_sections.community_id = community.community_id',
                [$threadId]
            );
        }

        public function countByForum(string $forumId): int
        {
            return $this->count(['forum_id' => $forumId]);
        }

        /**
         * Sum all cached thread message counts for a forum.
         */
        public function sumMessagesByForum(string $forumId): int
        {
            $row = $this->sqlReadRow(
                'SELECT SUM(thread_messages) AS sum FROM community_threads WHERE forum_id = ?',
                [$forumId]
            );

            return (int)($row['sum'] ?? 0);
        }

        public function createThread(int $forumId, int $userId, string $title, int $firstMessageId): int
        {
            $now = date('Y-m-d H:i:s', server('REQUEST_TIME'));
            return $this->insertArray([
                'forum_id' => $forumId,
                'thread_user_id' => $userId,
                'thread_posted_on' => $now,
                'thread_last_user_id' => $userId,
                'thread_last_posted_on' => $now,
                'thread_title' => $title,
                'thread_first_message_id' => $firstMessageId,
                'thread_last_message_id' => $firstMessageId
            ]);
        }

        public function incrementViews(int $threadId): void
        {
            $this->sqlWrite('UPDATE community_threads SET thread_views = thread_views + 1 WHERE thread_id = ?', [$threadId]);
        }

        public function setLocked(int $threadId, int $locked): void
        {
            $this->updateWhere(['thread_locked' => $locked], ['thread_id' => $threadId]);
        }

        public function setSticky(int $threadId, int $sticky): void
        {
            $this->updateWhere(['thread_sticky' => $sticky], ['thread_id' => $threadId]);
        }

        public function moveForum(int $threadId, int $forumId): void
        {
            $this->updateWhere(['forum_id' => $forumId], ['thread_id' => $threadId]);
        }

        public function updateTitle(int $threadId, string $title): void
        {
            $this->updateWhere(['thread_title' => $title], ['thread_id' => $threadId]);
        }

        public function updateLastMessage(int $threadId, int $lastUserId, string $lastPostedOn, int $messageCount, int $lastMessageId): void
        {
            $this->updateWhere([
                'thread_last_user_id' => $lastUserId,
                'thread_last_posted_on' => $lastPostedOn,
                'thread_messages' => $messageCount,
                'thread_last_message_id' => $lastMessageId,
            ], ['thread_id' => $threadId]);
        }

        public function deleteByThreadId(int $threadId): void
        {
            $this->deleteWhere(['thread_id' => $threadId]);
        }

        /**
         * Update thread replies count only
         */
        /**
         * Update thread first post ID
         */
        /**
         * Update thread last post ID
         */
        public function countByUserId(int $userId): int
        {
            return $this->count(['thread_user_id' => $userId]);
        }

        public function refreshMessageStats(?int $threadId, string $todo = 'ABC'): void
        {
            $updates = [];
            if (str_contains($todo, 'A')) {
                $updates[] = 'thread_messages = (SELECT COUNT(*) FROM community_messages m WHERE m.thread_id = t.thread_id)';
            }
            if (str_contains($todo, 'B')) {
                $updates[] = 'thread_first_message_id = (SELECT COALESCE(MIN(m.message_id), 0) FROM community_messages m WHERE m.thread_id = t.thread_id)';
            }
            if (str_contains($todo, 'C')) {
                $updates[] = 'thread_last_message_id = (SELECT COALESCE(MAX(m.message_id), 0) FROM community_messages m WHERE m.thread_id = t.thread_id)';
            }
            if ($updates) {
                $sql = 'UPDATE community_threads AS t SET ' . implode(', ', $updates);
                $this->sqlWrite($sql . ($threadId === null ? '' : ' WHERE t.thread_id = ?'), $threadId === null ? [] : [$threadId]);
            }
        }
    }
