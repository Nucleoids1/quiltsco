<?php
    namespace Databases;

    class StatsIps extends \DatabasesSchemes\PrimaryKeyComposite {

        protected string $database = 'quiltsco';
        protected array $fields = ['ip', 'user_id', 'country', 'used_on'];
        protected array $primaryKey = ['ip', 'user_id'];
        protected string $tableName = 'stats_ips';



        public function selectForBannedUsers(int $communityId): array
        {
            $rows = $this->sqlRead(
                'SELECT s.user_id, s.ip FROM stats_ips s JOIN community_banned_users b ON b.user_id = s.user_id
                 WHERE b.community_id = ? ORDER BY s.ip', [$communityId]
            );
            $grouped = [];
            foreach ($rows as $row) {
                $grouped[$row['user_id']][] = $row;
            }
            return $grouped;
        }

        public function selectForBannedIps(int $communityId): array
        {
            $rows = $this->sqlRead(
                'SELECT s.ip, m.username FROM stats_ips s JOIN community_banned_ips b ON b.ip = s.ip
                 LEFT JOIN members m ON m.id = s.user_id WHERE b.community_id = ? AND s.user_id > 0', [$communityId]
            );
            $grouped = [];
            foreach ($rows as $row) {
                $grouped[$row['ip']][] = $row;
            }
            return $grouped;
        }

        public function selectByUserOrderedIp(int $userId): array
        {
            return $this->selectWhere([
                'user_id' => $userId,
            ], 'ip');
        }

        public function selectByIpWithKnownUsers(string $ip): array
        {
            return $this->selectWhere([
                'ip' => $ip,
                'user_id >' => 0,
            ]);
        }

    }
