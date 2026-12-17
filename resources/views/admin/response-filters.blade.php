<form class="filters" method="get">
    <label>
        Короткая ссылка
        <select name="link_id">
            <option value="">Все ссылки</option>
            @foreach($links as $link)
                <option value="{{ $link->id }}" @selected(request('link_id')==$link->id)>
                    {{ $link->name }} · {{ $link->code }}{{ $link->trashed()?' (удалена)':'' }}
                </option>
            @endforeach
        </select>
    </label>
    <label>
        С даты
        <input type="date" name="from" value="{{ request('from') }}">
    </label>
    <label>
        По дату включительно
        <input type="date" name="to" value="{{ request('to') }}">
    </label>
    @if(request()->is('*/responses'))
        <label class="check">
            <input type="checkbox" name="suspicious" value="1" @checked(request('suspicious'))>
            Только подозрительные
        </label>
    @endif
    <button>Применить</button>
    <a href="{{ url()->current() }}">Сбросить</a>
</form>
