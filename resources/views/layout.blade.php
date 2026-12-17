<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title','Admin Polls') · Опросы</title>
    <link rel="stylesheet" href="/app.css">
</head>
<body class="{{ request()->is('admin*') && auth()->check() ? 'admin-shell' : 'public-shell' }}">
    @if(request()->is('admin*') && auth()->check())
        <aside class="sidebar">
            <a class="brand" href="/admin/polls"><span class="brand-icon">P</span> Pollspace<span class="brand-dot">.</span></a>
            <span class="eyebrow">УПРАВЛЕНИЕ ОПРОСАМИ</span>
            <nav>
                <a class="{{ request()->is('admin/polls*') && !request()->is('admin/polls/deleted')?'selected':'' }}" href="/admin/polls">▤ <span>Опросы</span></a>
                <a class="{{ request()->is('admin/categories*')?'selected':'' }}" href="/admin/categories">▦ <span>Категории</span></a>
                <a class="{{ request()->is('admin/polls/deleted')?'selected':'' }}" href="/admin/polls/deleted">◷ <span>Удалённые опросы</span></a>
                <a class="{{ request()->is('admin/audit*')?'selected':'' }}" href="/admin/audit">≡ <span>Журнал действий</span></a>
                @can('manage',\App\Models\Poll::class)
                    <a class="{{ request()->is('admin/tokens*')?'selected':'' }}" href="/admin/tokens">⌘ <span>API-токены</span></a>
                @endcan
            </nav>
            <div class="sidebar-bottom">
                <div class="avatar">{{ mb_substr(auth()->user()->name,0,1) }}</div>
                <div>
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>{{ auth()->user()->role==='admin'?'Администратор':'Аналитик' }}</small>
                </div>
                <form action="/admin/logout" method="post">
                    @csrf
                    <button class="logout" title="Выйти">↗</button>
                </form>
            </div>
        </aside>
    @endif
    <main>
        <header class="topbar">
            <span>РАБОЧЕЕ ПРОСТРАНСТВО <span class="slash">/</span> @yield('title','Опросы')</span>
            <span class="zone">Asia/Yekaterinburg · UTC+5</span>
        </header>
        <div class="content">
            @if(session('success'))
                <div class="notice" role="status">✓ {{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="error-summary" role="alert">
                    <strong>Проверьте введённые данные</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </div>
        <footer>Pollspace · Вариант 5E <span>Все даты показаны по Екатеринбургу</span></footer>
    </main>
    @stack('scripts')
</body>
</html>
