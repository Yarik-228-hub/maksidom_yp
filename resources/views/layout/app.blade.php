<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'МастерДом') — МастерДом</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/masterdom.css') }}">
    @stack('styles')
</head>
<body class="@yield('body-class')">
@include('layout.navbar')

<main class="container page">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-error">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
    @auth
        @if(auth()->user()->is_blocked)
            <div class="alert alert-error">Ваш аккаунт заблокирован. Действия, изменяющие данные, недоступны. Обратитесь в поддержку.</div>
        @endif
    @endauth
    @yield('content')
</main>

<footer class="footer">
    <div class="container footer-in">
        <div>
            <a class="logo" href="{{ route('home') }}"><span class="logo-ico">⌂</span><span>мастер<b>дом</b></span></a>
            <p>Помогаем находить специалистов для вашего дома.</p>
        </div>
        <div class="footer-links">
            <a href="{{ route('how') }}">О сервисе</a>
            <a href="{{ route('contacts') }}">Поддержка</a>
            <a href="{{ route('contacts') }}">Контакты</a>
        </div>
    </div>
</footer>
@stack('scripts')
</body>
</html>
