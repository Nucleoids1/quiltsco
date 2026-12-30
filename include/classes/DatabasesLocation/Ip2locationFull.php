<?php
    namespace DatabasesLocation;

    class Ip2locationFull extends \DatabasesSchemes\PrimaryKeyComposite {

        use ImportsLocationCsv;

        protected string $database = 'location';
        protected array $fields = ['ip_from', 'ip_to', 'country', 'country_name', 'region', 'city', 'latitude', 'longitude', 'zip', 'timezone'];
        protected array $primaryKey = ['ip_from', 'ip_to'];
        protected string $tableName = 'ip2location_full';

        public function createReplaceTableLikeMain(): void
        {
            $this->sqlWrite('CREATE TABLE IF NOT EXISTS ip2location_full_replace LIKE ip2location_full');
        }

        public function truncateReplaceTable(): void
        {
            $this->sqlWrite('TRUNCATE TABLE ip2location_full_replace');
        }
    }
