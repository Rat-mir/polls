@extends('layout')
@section('title', $poll->exists?'Редактор опроса':'Новый опрос')
@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $poll->exists?'Редактор опроса':'Новый опрос' }}</h1>
            <p>{{ $poll->exists?'Настройте содержание и параметры опроса.':'Начните с темы, затем добавьте вопросы.' }}</p>
        </div>
        <a href="/admin/polls">← К списку</a>
    </div>
    @if($poll->exists)
        @include('admin.tabs')
        <p class="hint">
            Статус: {{ ['draft'=>'Черновик','published'=>'Опубликован','closed'=>'Закрыт'][$poll->status] }}.
            @if($poll->status!=='draft')
                Структура защищена; после получения ответов также защищены категория и порядок.
            @endif
        </p>
    @endif
    <form method="post" action="{{ $poll->exists?'/admin/polls/'.$poll->id.'/update':'/admin/polls' }}" id="poll-editor">
        @csrf
        <div class="panel">
            <h2>01 / Основная информация</h2>
            <label>
                Название опроса
                <input name="title" value="{{ old('title',$poll->title) }}" minlength="3" maxlength="255" required>
            </label>
            <label>
                Описание
                <textarea name="description" maxlength="2000" required>{{ old('description',$poll->description) }}</textarea>
            </label>
            <label>
                Категория
                <select name="category_id" required>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id',$poll->category_id)==$c->id)>{{ $c->title }}</option>
                    @endforeach
                </select>
            </label>
            <div class="grid">
                <label>
                    Начало (Екатеринбург)
                    <input type="datetime-local" name="starts_at" value="{{ old('starts_at',\App\Support\Time::input($poll->starts_at)) }}">
                </label>
                <label>
                    Окончание (Екатеринбург)
                    <input type="datetime-local" name="ends_at" value="{{ old('ends_at',\App\Support\Time::input($poll->ends_at)) }}">
                </label>
            </div>
        </div>
        <h2>02 / Вопросы опроса</h2>
        <div id="questions"></div>
        <div class="row">
            @if(!$poll->exists || $poll->status==='draft')
                <button type="button" class="secondary" id="add-question">＋ Добавить вопрос</button>
            @endif
            <button>Сохранить опрос</button>
        </div>
    </form>
    @if($poll->exists)
        <div class="panel" style="margin-top:30px">
            <h2>Управление опросом</h2>
            <div class="row">
                @if($poll->status!=='published')
                    <form method="post" action="/admin/polls/{{ $poll->id }}/status">
                        @csrf
                        <input type="hidden" name="status" value="published">
                        <button>Опубликовать</button>
                    </form>
                @else
                    <form method="post" action="/admin/polls/{{ $poll->id }}/status">
                        @csrf
                        <input type="hidden" name="status" value="closed">
                        <button class="secondary">Закрыть опрос</button>
                    </form>
                @endif
                <form method="post" action="/admin/polls/{{ $poll->id }}/copy">
                    @csrf
                    <button class="secondary">Создать копию</button>
                </form>
                <form method="post" action="/admin/polls/{{ $poll->id }}/delete" onsubmit="return confirm('Удалить опрос? Короткие ссылки перестанут работать.')">
                    @csrf
                    <button class="danger">Удалить опрос</button>
                </form>
            </div>
        </div>
    @endif
@endsection
@push('scripts')
    <script>
        window.pollEditorData={questions:{{ \Illuminate\Support\Js::from(old('questions',$poll->exists?$poll->questions->toArray():[])) }},errors:{{ \Illuminate\Support\Js::from($errors->messages()) }},locked:{{ $poll->exists && $poll->status!=='draft'?'true':'false' }},answered:{{ $poll->exists && $poll->responses()->exists()?'true':'false' }}};
    </script>
    <script src="/editor.js" defer></script>
@endpush
