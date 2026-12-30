<?php

declare(strict_types=1);

require_once __DIR__ . '/_functions_test_helpers.php';
require_once __DIR__ . '/../classes/DatabasesLocation/ImportsLocationCsv.php';

class LocationBatchTest
{
    use \DatabasesLocation\ImportsLocationCsv;
    private array $fields = ['ip_from', 'ip_to', 'country', 'country_name'];
    private string $tableName = 'ip2location';
    public array $batches = [];
    public int $swaps = 0;
    public bool $fail = false;
    public function createReplaceTableLikeMain(): void {}
    public function truncateReplaceTable(): void {}
    public function sqlWrite(string $query, array $params = []): int
    {
        if (str_starts_with($query, 'RENAME TABLE')) {
            $this->swaps++;
            return 0;
        }
        assertSameValue(count($params), substr_count($query, '?'), 'Each value has a placeholder.');
        assertSameValue('Example, name', $params[3], 'CSV quoting is respected.');
        $this->batches[] = count($params) / 4;
        return $this->fail ? 0 : intdiv(count($params), 4);
    }
}

$loader = new LocationBatchTest();
$path = tempnam(sys_get_temp_dir(), 'quilt-locations-');
$progress = static function (string $message): void {};
try {
    $csv = '';
    for ($i = 0; $i < 501; $i++) {
        $csv .= $i . ',' . $i . ',XX,"Example, name"' . "\n";
    }
    file_put_contents($path, $csv);
    $loader->importCsv($path, $progress);
    assertSameValue([250, 250, 1], $loader->batches, 'Batch full and partial writes.');
    assertSameValue(1, $loader->swaps, 'Only publish a complete replacement.');
    $loader->fail = true;
    assertThrows(fn() => $loader->importCsv($path, $progress), RuntimeException::class, 'Stop on a short batch write.');
    file_put_contents($path, '');
    assertThrows(fn() => $loader->importCsv($path, $progress), RuntimeException::class, 'Never publish an empty import.');
    assertSameValue(1, $loader->swaps, 'Failed loads leave the previous table in place.');
} finally {
    unlink($path);
}
finishTest('functions_location_import.php');
