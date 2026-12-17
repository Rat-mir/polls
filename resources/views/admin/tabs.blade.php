<nav class="tabs">
    @if(!$poll->trashed())
        @can('manage',\App\Models\Poll::class)
            <a class="{{ request()->is('*/edit')?'active':'' }}" href="/admin/polls/{{ $poll->id }}/edit">Редактор</a>
        @endcan
        <a class="{{ request()->is('*/links')?'active':'' }}" href="/admin/polls/{{ $poll->id }}/links">Короткие ссылки</a>
    @endif
    <a class="{{ request()->is('*/responses')?'active':'' }}" href="/admin/polls/{{ $poll->id }}/responses">Ответы</a>
    <a class="{{ request()->is('*/stats')?'active':'' }}" href="/admin/polls/{{ $poll->id }}/stats">Статистика</a>
</nav>
