@extends('layout')
@section('title', $deleted?'Удалённые опросы':'Опросы')
@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $deleted?'Удалённые опросы':'Ваши опросы' }}</h1>
            <p>{{ $deleted?'Ответы и статистика сохранены для просмотра.':'Создавайте опросы, собирайте ответы и находите закономерности.' }}</p>
        </div>
        @if(!$deleted)
            @can('manage',\App\Models\Poll::class)
                <a class="button" href="/admin/polls/create">＋ Создать опрос</a>
            @endcan
        @endif
    </div>
    <form class="filters" method="get">
        <label>
            Поиск
            <input name="search" placeholder="Название опроса…" value="{{ request('search') }}">
        </label>
        <label>
            Категория
            <select name="category_id">
                <option value="">Все категории</option>
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" @selected(request('category_id')==$c->id)>{{ $c->title }}</option>
                @endforeach
            </select>
        </label>
        <label>
            Статус
            <select name="status">
                <option value="">Все статусы</option>
                @foreach(['draft'=>'Черновик','published'=>'Опубликован','closed'=>'Закрыт'] as $k=>$v)
                    <option value="{{ $k }}" @selected(request('status')===$k)>{{ $v }}</option>
                @endforeach
            </select>
        </label>
        <label>
            Сортировка
            <select name="sort">
                @foreach(['newest'=>'Сначала новые','oldest'=>'Сначала старые','responses'=>'По числу ответов'] as $k=>$v)
                    <option value="{{ $k }}" @selected(request('sort','newest')===$k)>{{ $v }}</option>
                @endforeach
            </select>
        </label>
        <button>Найти</button>
        <a href="{{ url()->current() }}">Сбросить</a>
    </form>
    <div class="panel table-panel">
        <table>
            <thead>
                <tr>
                    <th>Название опроса</th>
                    <th>Статус</th>
                    <th>Ответы</th>
                    <th>Создан</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                @forelse($polls as $p)
                    <tr>
                        <td class="title-cell">
                            {{ $p->title }}
                            <small>{{ $p->category->title }}</small>
                        </td>
                        <td>
                            <span class="badge {{ $p->status }}">
                                {{ ['draft'=>'Черновик','published'=>'Опубликован','closed'=>'Закрыт'][$p->status] }}
                            </span>
                        </td>
                        <td>{{ $p->responses_count }}</td>
                        <td class="muted nowrap">{{ \App\Support\Time::display($p->created_at) }}</td>
                        <td>
                            <div class="actions">
                                <a href="/admin/polls/{{ $p->id }}/responses">Ответы</a>
                                <a href="/admin/polls/{{ $p->id }}/stats">Статистика</a>
                                @if(!$deleted)
                                    <a href="/admin/polls/{{ $p->id }}/links">Ссылки</a>
                                    @can('manage',\App\Models\Poll::class)
                                        <a href="/admin/polls/{{ $p->id }}/edit">Изменить →</a>
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty">Опросов пока нет. Попробуйте изменить фильтры или создать первый опрос.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $polls->links() }}
@endsection
