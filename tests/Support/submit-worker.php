<?php

use App\Models\ShortLink;
use App\Services\ParticipationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$input = json_decode(file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
file_put_contents($argv[1].'.ready', '1');
$deadline = microtime(true) + 10;
while (! is_file($input['gate'])) {
    if (microtime(true) > $deadline) {
        exit(2);
    }usleep(1000);
}
try {
    $link = ShortLink::findOrFail($input['link_id']);
    app(ParticipationService::class)->submit($link, $input['browser'], $input['data'], '127.0.0.1', 'Concurrent worker');
    echo '201';
} catch (ValidationException $e) {
    echo '422';
} catch (HttpExceptionInterface $e) {
    echo $e->getStatusCode();
}
