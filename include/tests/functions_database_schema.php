<?php

declare(strict_types=1);

require_once __DIR__ . '/_functions_test_helpers.php';

spl_autoload_register(static function (string $class): void {
    $path = __DIR__ . '/../classes/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Check the allowed order columns without instantiating a database connection.
$schema = file_get_contents(__DIR__ . '/../classes/DatabasesSchemes/quiltsco.sql');
$checked = 0;
foreach (glob(__DIR__ . '/../classes/Databases/*.php') as $file) {
    $class = 'Databases\\' . basename($file, '.php');
    $properties = (new ReflectionClass($class))->getDefaultProperties();
    if (!isset($properties['tableName'], $properties['fields'])) {
        continue;
    }
    $table = $properties['tableName'];
    $pattern = '/CREATE TABLE IF NOT EXISTS \x60' . preg_quote($table, '/') . '\x60 \((.*?)\) ENGINE/s';
    if (!preg_match($pattern, $schema, $match)) {
        $failures[] = "Table $table for $class is absent from quiltsco.sql";
        continue;
    }
    preg_match_all('/^\s*\x60(\w+)\x60/m', $match[1], $matches);
    $columns = $matches[1];
    $fields = $properties['fields'];
    sort($columns);
    sort($fields);
    assertSameValue($columns, $fields, "$class fields match $table.");
    $checked++;
}
assertTrue($checked > 0, 'Database classes were checked.');
finishTest('functions_database_schema.php');
