<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$expected = json_decode(file_get_contents(base_path('schema.json')), true, 512, JSON_THROW_ON_ERROR);
$connection = DB::connection();
$database = $connection->getDatabaseName();
$actual = $connection->select('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME', [$database]);
$names = array_map(fn ($t) => $t->TABLE_NAME, $actual);
$want = array_keys($expected['tables']);
sort($want);
if ($names !== $want) {
    throw new RuntimeException('Table list differs');
}
foreach ($names as $name) {
    $columns = $connection->select('SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? ORDER BY ORDINAL_POSITION', [$database, $name]);
    if (json_decode(json_encode($columns), true) !== $expected['tables'][$name]['columns']) {
        throw new RuntimeException('Column mismatch: '.$name);
    }
    $indexes = $connection->select('SHOW INDEX FROM `'.str_replace('`', '``', $name).'`');
    $normalize = function ($rows) {
        $result = [];
        foreach ($rows as $row) {
            $row = (array) $row;
            $result[] = $row['Key_name'].'|'.$row['Seq_in_index'].'|'.$row['Column_name'].'|'.$row['Non_unique'];
        }sort($result);

        return $result;
    };
    if ($normalize($indexes) !== $normalize($expected['tables'][$name]['indexes'])) {
        throw new RuntimeException('Index mismatch: '.$name);
    }
}
$foreign = $connection->select('SELECT k.TABLE_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME, r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME WHERE k.TABLE_SCHEMA=? AND k.REFERENCED_TABLE_NAME IS NOT NULL', [$database]);
$normalize = function ($rows) {
    $result = [];
    foreach ($rows as $row) {
        $result[] = implode('|', (array) $row);
    }sort($result);

    return $result;
};
if ($normalize($foreign) !== $normalize($expected['foreign_keys'])) {
    throw new RuntimeException('Foreign key mismatch');
}
echo count($names).' tables, '.count($foreign).' foreign keys: columns, indexes and ON DELETE match schema.json'.PHP_EOL;
