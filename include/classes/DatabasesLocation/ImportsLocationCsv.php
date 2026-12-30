<?php
namespace DatabasesLocation;

trait ImportsLocationCsv
{
    public function importCsv(string $path, callable $progress): void
    {
        $file = fopen($path, 'rb');
        if (!$file) {
            throw new \RuntimeException('Could not read the location CSV.');
        }
        $count = 0;
        try {
            $size = fstat($file)['size'];
            $this->createReplaceTableLikeMain();
            $this->truncateReplaceTable();
            $batch = [];
            $lastPercent = -1;
            while (($row = fgetcsv($file, 0, ',', '"', '')) !== false) {
                if (!is_numeric($row[0] ?? '')) {
                    continue;
                }
                if (count($row) < count($this->fields) || !is_numeric($row[1])) {
                    throw new \UnexpectedValueException('Incomplete location record.');
                }
                $batch[] = array_slice($row, 0, count($this->fields));
                $count++;
                if (count($batch) === 250) {
                    $this->insertBatch($batch);
                    $batch = [];
                    $percent = (int)(ftell($file) * 100 / max(1, $size));
                    if ($percent !== $lastPercent && $percent < 100) {
                        $progress('Completed ' . $percent . '%');
                        $lastPercent = $percent;
                    }
                }
            }
            if (!$count || !feof($file)) {
                throw new \RuntimeException('No complete location import was available.');
            }
            if ($batch) {
                $this->insertBatch($batch);
            }
            // Publish only after every batch succeeds, with no gap in the live table name.
            $table = $this->tableName;
            $swap = "RENAME TABLE {$table} TO {$table}_previous, {$table}_replace TO {$table}, {$table}_previous TO {$table}_replace";
            if ($this->sqlWrite($swap) === false) {
                throw new \RuntimeException('Could not publish the location import.');
            }
            $progress('Completed 100%');
        } finally {
            fclose($file);
        }
    }

    private function insertBatch(array $rows): void
    {
        $columns = implode(', ', $this->fields);
        $values = '(' . implode(', ', array_fill(0, count($this->fields), '?')) . ')';
        $sql = "INSERT INTO {$this->tableName}_replace ($columns) VALUES " . implode(', ', array_fill(0, count($rows), $values));
        if ($this->sqlWrite($sql, array_merge(...$rows)) !== count($rows)) {
            throw new \RuntimeException('Could not insert the location batch.');
        }
    }
}
