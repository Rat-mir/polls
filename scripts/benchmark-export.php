<?php

use App\Models\Poll;
use App\Services\CsvService;
use Illuminate\Contracts\Console\Kernel;

// Run against a disposable database with at least 50,000 responses.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$poll = Poll::findOrFail($argv[1] ?? 1);
$target = $argv[2] ?? storage_path('app/benchmark.csv');
$out = fopen($target, 'wb');
if (! $out) {
    throw new RuntimeException('Cannot open export target');
}
$started = microtime(true);
ob_start(function ($chunk) use ($out) {
    fwrite($out, $chunk);

    return '';
}, 8192);
app(CsvService::class)->stream($poll, [])->sendContent();
ob_end_flush();
fclose($out);
$rows = 0;
$csv = fopen($target, 'rb');
while (fgetcsv($csv, null, ';', '"', '') !== false) {
    $rows++;
}
fclose($csv);
echo json_encode(['responses' => $poll->responses()->count(), 'csv_data_rows' => $rows - 1, 'bytes' => filesize($target), 'peak_memory_bytes' => memory_get_peak_usage(true), 'memory_limit' => ini_get('memory_limit'), 'seconds' => round(microtime(true) - $started, 3)], JSON_PRETTY_PRINT).PHP_EOL;
