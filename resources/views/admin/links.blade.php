@extends('layout')
@section('title', 'Короткие ссылки')
@section('content')
    <div class="page-head">
        <div>
            <h1>Короткие ссылки</h1>
            <p>{{ $poll->title }}</p>
        </div>
    </div>
    @include('admin.tabs')
    @can('manage',\App\Models\Poll::class)
        <form class="panel" method="post" action="/admin/polls/{{ $poll->id }}/links">
            @csrf
            <h2>Новая ссылка</h2>
            <div class="grid">
                <label>
                    Название
                    <input name="name" value="{{ old('name') }}" maxlength="64" required placeholder="Например, Рассылка в Telegram">
                </label>
                <label>
                    Лимит прохождений
                    <input name="limit" type="number" min="1" value="{{ old('limit') }}" placeholder="Без ограничения">
                </label>
            </div>
            <label>
                Срок действия (Екатеринбург)
                <input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}">
            </label>
            <button>＋ Создать ссылку</button>
        </form>
    @endcan
    <div class="panel table-panel">
        <table>
            <thead>
                <tr>
                    <th>Ссылка</th>
                    <th>Переходы / ответы</th>
                    <th>Конверсия</th>
                    <th>Остаток</th>
                    <th>Статус</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                @forelse($links as $link)
                    <tr>
                        <td>
                            <strong>{{ $link->name }}</strong><br>
                            <a href="/{{ $link->code }}" target="_blank" rel="noopener">{{ url('/'.$link->code) }}</a>
                            <small class="muted" style="display:block">До: {{ \App\Support\Time::display($link->expires_at) }}</small>
                        </td>
                        <td>{{ $link->visits }} / {{ $link->completed }}</td>
                        <td>{{ $link->visits?number_format($link->completed*100/$link->visits,1,',','').' %':'—' }}</td>
                        <td>{{ $link->limit===null?'∞':max(0,$link->limit-$link->completed) }}</td>
                        <td>
                            <span class="badge {{ $link->state==='активна'?'published':'closed' }}">{{ $link->state }}</span>
                        </td>
                        <td>
                            @can('manage',\App\Models\Poll::class)
                                <div class="row">
                                    <form method="post" action="/admin/polls/{{ $poll->id }}/links/{{ $link->id }}/toggle">
                                        @csrf
                                        <input type="hidden" name="active" value="{{ $link->active?0:1 }}">
                                        <button class="secondary small">{{ $link->active?'Отключить':'Включить' }}</button>
                                    </form>
                                    <form method="post" action="/admin/polls/{{ $poll->id }}/links/{{ $link->id }}/delete" onsubmit="return confirm('Удалить ссылку навсегда?')">
                                        @csrf
                                        <button class="danger small">Удалить</button>
                                    </form>
                                </div>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty">Создайте ссылку, чтобы пригласить участников.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
