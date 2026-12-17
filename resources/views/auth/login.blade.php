@extends('layout')
@section('title', 'Вход')
@section('content')
    <section class="panel login">
        <a class="brand" href="/admin"><span class="brand-icon">P</span>Pollspace.</a>
        <h1>С возвращением</h1>
        <p class="muted">Войдите, чтобы управлять опросами.</p>
        <form method="post" action="/admin/login">
            @csrf
            <label>
                Логин
                <input name="login" value="{{ old('login') }}" autocomplete="username" required autofocus>
            </label>
            <label>
                Пароль
                <input name="password" type="password" autocomplete="current-password" required>
            </label>
            <button style="width:100%">Войти в систему →</button>
        </form>
    </section>
@endsection
