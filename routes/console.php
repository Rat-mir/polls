<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('polls:fake-responses {poll} {count}', function () {
    $poll=\App\Models\Poll::findOrFail($this->argument('poll'));
    $count=filter_var($this->argument('count'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000000]]);
    if (!$count) { $this->error('count должен быть целым числом от 1 до 1 000 000');return 1; }
    $bar=$this->output->createProgressBar($count);$bar->start();
    app(\App\Services\FakeResponseService::class)->generate($poll,$count,fn($n)=>$bar->advance($n));
    $bar->finish();$this->newLine();$this->info('Ответы созданы');
})->purpose('Generate valid responses in bounded batches, respecting option quotas');
