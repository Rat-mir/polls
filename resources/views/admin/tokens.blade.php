@extends('layout')
@section('title', 'API-токены')
@section('content')
    <div class="page-head">
        <div>
            <h1>API-токены</h1>
            <p>Доступ к статистике для интеграций.</p>
        </div>
    </div>
    @if(session('token'))
        <div class="notice">
            <strong>Сохраните токен:</strong>
            <p><code>{{ session('token') }}</code></p>
        </div>
    @endif
    <form class="filters" action="/admin/tokens" method="post">
        @csrf
        <label>
            Название токена
            <input name="name" required maxlength="64" placeholder="Например, Учебная интеграция">
        </label>
        <button>Создать токен</button>
    </form>
    <div class="panel">
        <p>Запрос: <code>GET /api/polls/{id}/stats</code></p>
        <p class="hint">Заголовок: Authorization: Bearer &lt;токен&gt;. Лимит — 60 запросов в минуту на токен.</p>
        <table>
            <thead>
                <tr>
                    <th>Название</th>
                    <th>Создан</th>
                    <th>Статус</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($tokens as $t)
                    <tr>
                        <td>{{ $t->name }}</td>
                        <td>{{ \App\Support\Time::display($t->created_at) }}</td>
                        <td>{{ $t->revoked_at?'Отозван':'Активен' }}</td>
                        <td>
                            @if(!$t->revoked_at)
                                <form method="post" action="/admin/tokens/{{ $t->id }}/revoke">
                                    @csrf
                                    <button class="danger small">Отозвать</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
