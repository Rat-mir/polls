<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PollResponse;
use App\Models\ShortLink;
use App\Services\LinkService;
use App\Services\ParticipationService;
use App\Services\PollService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    private function race(bool $quota): void
    {
        $category = Category::create(['title' => 'Concurrency', 'normalized_title' => 'concurrency']);
        $poll = app(PollService::class)->save(['title' => 'Concurrent poll', 'description' => 'Parallel writes', 'category_id' => $category->id, 'questions' => [['type' => 'single', 'text' => 'Choose one', 'required' => true, 'options' => [['text' => 'One', 'quota' => $quota ? 1 : null], ['text' => 'Two']]]]]);
        app(PollService::class)->transition($poll, 'published');
        $link = app(LinkService::class)->create($poll, ['name' => 'Parallel', 'limit' => $quota ? null : 1]);
        $other = $quota ? app(LinkService::class)->create($poll, ['name' => 'Other link']) : $link;
        $q = $poll->questions()->with('options')->first();
        $gate = storage_path('framework/testing/race-'.bin2hex(random_bytes(8)));
        $paths = [];
        $workers = [];
        $connection = config('database.connections.mysql');
        try {
            foreach ([$link, $other] as $i => $l) {
                $browser = hash('sha256', 'worker-'.$i);
                $form = app(ParticipationService::class)->open($l->code, $browser);
                $path = $gate.'-'.$i.'.json';
                $paths[] = $path;
                file_put_contents($path, json_encode(['gate' => $gate, 'link_id' => $l->id, 'browser' => $browser, 'data' => ['form_token' => $form['token'], 'answers' => [$q->id => $q->options->first()->id]]]));
                $worker = new Process([PHP_BINARY, base_path('tests/Support/submit-worker.php'), $path], base_path(), ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_HOST' => $connection['host'], 'DB_PORT' => (string) $connection['port'], 'DB_DATABASE' => $connection['database'], 'DB_USERNAME' => $connection['username'], 'DB_PASSWORD' => $connection['password'], 'CACHE_STORE' => 'array']);
                $worker->setTimeout(20);
                $worker->start();
                $workers[] = $worker;
            }
            $deadline = microtime(true) + 10;
            while (! is_file($paths[0].'.ready') || ! is_file($paths[1].'.ready')) {
                if (microtime(true) > $deadline) {
                    $this->fail('Workers did not become ready');
                }usleep(10000);
            }
            file_put_contents($gate, 'start');
            $codes = [];
            foreach ($workers as $worker) {
                $worker->wait();
                $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput().$worker->getOutput());
                $codes[] = trim($worker->getOutput());
            }
            sort($codes);
            $expected = ['201', $quota ? '422' : '403'];
            sort($expected);
            $this->assertSame($expected, $codes);
            $this->assertSame(1, PollResponse::count());
            $this->assertSame(1, (int) ShortLink::sum('completed'));
            $this->assertSame(1, $q->options->first()->fresh()->used);
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
            foreach (array_merge([$gate], $paths, array_map(fn ($p) => $p.'.ready', $paths)) as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
    }

    public function test_concurrent_requests_cannot_exceed_link_limit(): void
    {
        $this->race(false);
    }

    public function test_concurrent_requests_across_links_cannot_exceed_option_quota(): void
    {
        $this->race(true);
    }
}
