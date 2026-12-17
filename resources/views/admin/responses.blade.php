@extends('layout')
@section('title', 'Ответы')
@section('content')
    <div class="page-head">
        <div>
            <h1>Ответы участников</h1>
            <p>{{ $poll->title }}{{ $poll->trashed()?' · Опрос удалён':'' }}</p>
        </div>
        <a class="button secondary" href="{{ url('/admin/polls/'.$poll->id.'/responses/export').'?'.http_build_query(request()->only(['link_id','from','to','suspicious'])) }}">↓ Экспорт CSV</a>
    </div>
    @include('admin.tabs')
    @include('admin.response-filters')
    @forelse($responses as $r)
        <article class="panel">
            <div class="page-head" style="margin-bottom:10px">
                <h2 style="margin:0">Прохождение #{{ $r->id }}</h2>
                <div class="row">
                    @if($r->suspicious)
                        <span class="badge red">Подозрительное</span>
                    @endif
                    @if($r->excluded)
                        <span class="badge">Исключено из статистики</span>
                    @endif
                </div>
            </div>
            <div class="response-meta">
                <span>{{ \App\Support\Time::display($r->created_at) }}</span>
                <span>Время: {{ sprintf('%02d:%02d',intdiv($r->duration,60),$r->duration%60) }}</span>
                <span>IP: {{ $r->ip }}</span>
                <span>{{ $r->link->name }} / {{ $r->link->code }}{{ $r->link->trashed()?' (ссылка удалена)':'' }}</span>
            </div>
            <p class="hint">{{ $r->user_agent }}</p>
            @foreach($r->answers->sortBy(fn($a)=>$a->snapshot['position']) as $a)
                <div class="answer">
                    <strong>{{ $a->question_text }}</strong>
                    <p>
                        @if(!$a->answered)
                            <span class="muted">Пропуск</span>
                        @elseif($a->scale_value!==null)
                            {{ $a->scale_value }}
                        @elseif($a->text_value!==null)
                            {{ $a->text_value }}
                        @else
                            {{ collect($a->snapshot['options'])->pluck('text')->implode(' | ') }}
                        @endif
                    </p>
                </div>
            @endforeach
            @if(!$poll->trashed())
                @can('manage',\App\Models\Poll::class)
                    <form method="post" action="/admin/polls/{{ $poll->id }}/responses/{{ $r->id }}/exclude" style="margin-top:18px">
                        @csrf
                        <input type="hidden" name="excluded" value="{{ $r->excluded?0:1 }}">
                        <button class="secondary small">{{ $r->excluded?'Вернуть в статистику':'Исключить из статистики' }}</button>
                    </form>
                @endcan
            @endif
        </article>
    @empty
        <div class="panel empty">По выбранным фильтрам ответов нет.</div>
    @endforelse
    {{ $responses->links() }}
@endsection
