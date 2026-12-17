@extends('layout')
@section('title', 'Статистика')
@section('content')
    <div class="page-head">
        <div>
            <h1>Статистика опроса</h1>
            <p>{{ $poll->title }}</p>
        </div>
    </div>
    @include('admin.tabs')
    @include('admin.response-filters')
    <div class="stat-grid">
        <div class="metric">
            <span>ПРОХОЖДЕНИЙ В ВЫБОРКЕ</span>
            <strong>{{ $stats['poll']['responses_count'] }}</strong>
        </div>
        <div class="metric">
            <span>ВОПРОСОВ</span>
            <strong>{{ count($stats['questions']) }}</strong>
        </div>
        <div class="metric">
            <span>ИСКЛЮЧЁННЫЕ ПРОХОЖДЕНИЯ</span>
            <strong style="font-size:18px">Не учитываются</strong>
        </div>
    </div>
    @foreach($stats['questions'] as $i=>$q)
        <section class="panel">
            <span class="eyebrow" style="margin:0">
                ВОПРОС {{ $i+1 }} · {{ ['single'=>'ОДИН ВАРИАНТ','multiple'=>'НЕСКОЛЬКО ВАРИАНТОВ','scale'=>'ШКАЛА','text'=>'СВОБОДНЫЙ ОТВЕТ'][$q['type']] }}
            </span>
            <h2 style="margin:10px 0">{{ $q['text'] }}</h2>
            <p class="hint">
                {{ $q['answered'] }} {{ \App\Services\StatisticsService::responsesWord($q['answered']) }}
                @if(isset($q['skipped']))
                    · Пропусков: {{ $q['skipped'] }}
                @endif
            </p>
            @if(isset($q['options']))
                @if($q['type']==='multiple')
                    <p class="hint">Процент от ответивших на вопрос. Сумма процентов может превышать 100 %.</p>
                @endif
                @foreach($q['options'] as $o)
                    <div class="bar-row">
                        <span>{{ $o['text'] }}</span>
                        <div class="bar"><i style="width:{{ $o['percent'] }}%"></i></div>
                        <span>{{ $o['count'] }} · {{ $o['percent'] }} %</span>
                    </div>
                @endforeach
            @elseif($q['type']==='scale')
                <p>
                    Среднее: <strong>{{ $q['average']===null?'—':number_format($q['average'],2,',','') }}</strong>
                    · Медиана: <strong>{{ $q['median']??'—' }}</strong>
                </p>
                @foreach($q['distribution'] as $value=>$count)
                    <div class="bar-row">
                        <span>{{ $value }}</span>
                        <div class="bar"><i style="width:{{ $q['answered']?round($count*100/$q['answered']):0 }}%"></i></div>
                        <span>{{ $count }}</span>
                    </div>
                @endforeach
            @else
                <p class="hint">10 последних ответов</p>
                @forelse($q['latest'] as $text)
                    <div class="answer">
                        <p>{{ $text }}</p>
                    </div>
                @empty
                    <p class="muted">Ответов пока нет.</p>
                @endforelse
            @endif
        </section>
    @endforeach
@endsection
