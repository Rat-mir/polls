@extends('layout')
@section('title', 'Доступ ограничен')
@section('content')
    <div class="panel">
        <h1>Доступ ограничен</h1>
        <p>{{ $exception->getMessage()?:'Недостаточно прав для этого действия' }}</p>
    </div>
@endsection
