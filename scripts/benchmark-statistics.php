<?php
require dirname(__DIR__).'/vendor/autoload.php';
$app=require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!str_ends_with(config('database.connections.mysql.database'),'_benchmark'))throw new RuntimeException('Use a dedicated *_benchmark database');
$questions=[];
for($i=0;$i<5;$i++){
    $questions[]=['type'=>'single','text'=>'Single question '.$i,'required'=>true,'options'=>[['text'=>'One'],['text'=>'Two'],['text'=>'Three']]];
    $questions[]=['type'=>'multiple','text'=>'Multiple question '.$i,'required'=>true,'min_choices'=>1,'max_choices'=>2,'options'=>[['text'=>'One'],['text'=>'Two']]];
    $questions[]=['type'=>'scale','text'=>'Scale question '.$i,'required'=>true,'scale_max'=>10];
    $questions[]=['type'=>'text','text'=>'Text question '.$i,'required'=>false];
}
$poll=app(App\Services\PollService::class)->save(['title'=>'Statistics benchmark','description'=>'20 questions and 10000 responses','category_id'=>App\Models\Category::firstOrFail()->id,'questions'=>$questions]);
app(App\Services\PollService::class)->transition($poll,'published');
app(App\Services\FakeResponseService::class)->generate($poll,10000);
Illuminate\Support\Facades\DB::enableQueryLog();
$started=microtime(true);$stats=app(App\Services\StatisticsService::class)->get($poll);$seconds=microtime(true)-$started;
$queries=count(Illuminate\Support\Facades\DB::getQueryLog());
Illuminate\Support\Facades\DB::disableQueryLog();
echo json_encode(['poll_id'=>$poll->id,'questions'=>count($stats['questions']),'responses'=>$stats['poll']['responses_count'],'answered_values'=>array_sum(array_column($stats['questions'],'answered')),'queries'=>$queries,'seconds'=>round($seconds,3),'peak_memory_bytes'=>memory_get_peak_usage(true)],JSON_PRETTY_PRINT).PHP_EOL;
