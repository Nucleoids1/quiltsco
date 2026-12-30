<?php
    namespace Databases;

    class ImagesHashes extends \DatabasesSchemes\PrimaryKeyComposite {

        protected string $database = 'quiltsco';
        protected array $fields = ['image_id', 'full_hash', 'full_size', 'thumb_hash', 'thumb_size', 'original_hash', 'original_size'];
        protected array $primaryKey = ['image_id'];
        protected string $tableName = 'images_hashes';

        /**
         * Update full image hash and size
         */
        public function updateFullHash(int $imageId, string $hash, int $size): void
        {
            $this->updateWhere(['full_hash' => $hash, 'full_size' => $size], ['image_id' => $imageId]);
        }

        /**
         * Update thumb image hash and size
         */
        public function updateThumbHash(int $imageId, string $hash, int $size): void
        {
            $this->updateWhere(['thumb_hash' => $hash, 'thumb_size' => $size], ['image_id' => $imageId]);
        }

        /**
         * Update original image hash and size
         */
        public function updateOriginalHash(int $imageId, string $hash, int $size): void
        {
            $this->updateWhere(['original_hash' => $hash, 'original_size' => $size], ['image_id' => $imageId]);
        }

        /**
         * Delete image hash data by image ID
         */
        public function deleteImageHash(int $imageId): void
        {
            $this->deleteWhere(['image_id' => $imageId]);
        }

        public function findDuplicate(string $hash, int $size): ?array
        {
            // Keep the previous preference for full images, then thumbnails, then originals.
            return $this->sqlReadRow(
                'SELECT image_id FROM (
                    SELECT image_id, 1 AS preference FROM images_hashes WHERE full_hash = ? AND full_size = ?
                    UNION ALL
                    SELECT image_id, 2 FROM images_hashes WHERE thumb_hash = ? AND thumb_size = ?
                    UNION ALL
                    SELECT image_id, 3 FROM images_hashes WHERE original_hash = ? AND original_size = ?
                 ) matches_by_size ORDER BY preference, image_id LIMIT 1',
                [$hash, $size, $hash, $size, $hash, $size]
            );
        }

        public function createRecord(int $imageId, string $fullHash, int $fullSize, string $originalHash, int $originalSize): void
        {
            $this->insertArray(['image_id' => $imageId, 'full_hash' => $fullHash, 'full_size' => $fullSize, 'original_hash' => $originalHash, 'original_size' => $originalSize]);
        }

    }
