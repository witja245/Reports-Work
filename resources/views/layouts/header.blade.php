{{-- Шаблон шапки: <head> с общими стилями, верхняя панель и открытие <main>. --}}
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'КИТ Финанс · Отчёты' }}</title>
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}?v={{ filemtime(public_path('css/layout.css')) }}">
    @foreach($css ?? [] as $file)
        <link rel="stylesheet" href="{{ asset('css/' . $file) }}?v={{ filemtime(public_path('css/' . $file)) }}">
    @endforeach
</head>
<body>
<header>
    <b>КИТ Финанс · Отчёты</b>
    @isset($tag)
        <span class="tag" @isset($tagId) id="{{ $tagId }}" @endisset>{{ $tag }}</span>
    @endisset
    <nav class="nav">
        @if(!empty($showAdminNav))
            <a href="{{ route('reports.lk-users.probe') }}">Проверить соединение</a>
            <a href="{{ route('settings.edit') }}">Настройки</a>
        @endif
        @if(!empty($backUrl))
            <a href="{{ $backUrl }}">← К отчёту</a>
        @endif
    </nav>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="logout-btn">Выйти</button>
    </form>
</header>
<main>
