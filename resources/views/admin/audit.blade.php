@extends('layout')
@section('title', 'Журнал действий')
@section('content')
    <div class="page-head">
        <div>
            <h1>Журнал действий</h1>
            <p>История изменений. Записи доступны только для чтения.</p>
        </div>
    </div>
    <form class="filters" method="get">
        <label>
            Сотрудник
            <select name="user_id">
                <option value="">Все сотрудники</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </label>
        <label>
            Сущность
            <select name="entity">
                <option value="">Все сущности</option>
                @foreach(['polls', 'questions', 'options', 'categories', 'short_links', 'responses', 'api_tokens'] as $entity)
                    <option @selected(request('entity') === $entity)>{{ $entity }}</option>
                @endforeach
            </select>
        </label>
        <label>
            С даты
            <input type="date" name="from" value="{{ request('from') }}">
        </label>
        <label>
            По дату
            <input type="date" name="to" value="{{ request('to') }}">
        </label>
        <button>Применить</button>
    </form>
    <div class="panel table-panel">
        <table>
            <thead>
                <tr>
                    <th>Когда / Кто</th>
                    <th>Действие</th>
                    <th>Изменённые значения</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>
                            {{ \App\Support\Time::display($log->created_at) }}<br>
                            {{ $log->user?->name ?? 'system' }}<br>
                            <small>{{ $log->ip }}</small>
                        </td>
                        <td>
                            {{ $log->action }}<br>
                            {{ $log->entity }} #{{ $log->entity_id }}
                        </td>
                        <td>
                            <details>
                                <summary>Показать изменения</summary>
                                <strong>Было</strong>
                                <pre>{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                <strong>Стало</strong>
                                <pre>{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="empty">Изменений пока нет.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
@endsection
