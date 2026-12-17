@extends('layout')
@section('title', 'Категории')
@section('content')
    <div class="page-head">
        <div>
            <h1>Категории</h1>
            <p>Организуйте опросы по темам.</p>
        </div>
    </div>
    @can('manage',\App\Models\Poll::class)
        <form class="filters" method="post" action="/admin/categories">
            @csrf
            <label>
                Новая категория
                <input name="title" value="{{ old('title') }}" minlength="3" maxlength="255" required placeholder="Например, Образование">
            </label>
            <button>＋ Добавить</button>
        </form>
    @endcan
    <div class="panel table-panel">
        <table>
            <thead>
                <tr>
                    <th>Название</th>
                    <th>Опросов</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                @foreach($categories as $c)
                    <tr>
                        <td>
                            @can('manage',\App\Models\Poll::class)
                                <form id="category-{{ $c->id }}" action="/admin/categories/{{ $c->id }}/update" method="post">
                                    @csrf
                                    <input name="title" value="{{ $c->title }}" required minlength="3" maxlength="255" aria-label="Название категории">
                                </form>
                            @else
                                {{ $c->title }}
                            @endcan
                        </td>
                        <td>{{ $c->polls_count }}</td>
                        <td>
                            @can('manage',\App\Models\Poll::class)
                                <div class="row">
                                    <button class="secondary small" form="category-{{ $c->id }}">Сохранить</button>
                                    <form method="post" action="/admin/categories/{{ $c->id }}/delete">
                                        @csrf
                                        <button class="danger small">Удалить</button>
                                    </form>
                                </div>
                            @else
                                Только просмотр
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
