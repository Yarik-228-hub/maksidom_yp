@extends('layout.app')
@section('title','Вход')
@section('content')
<div class="breadcrumbs"><a href="{{ route('home') }}">Главная</a> / Личный кабинет / Вход</div>
<div class="auth-wrap">
    <form class="card form-card auth-card" method="post" action="{{ route('login.post') }}">
        @csrf
        <div class="eyebrow">С возвращением</div><h1>Войти в МастерДом</h1>
        <p class="muted">Введите логин и пароль от вашего аккаунта.</p>
        <label>Логин<input type="text" name="login" value="{{ old('login') }}" autocomplete="username" required></label>
        <label>Пароль<input type="password" name="password" autocomplete="current-password" required></label>
        <label class="check"><input type="checkbox" name="remember" value="1"> <span>Запомнить меня</span></label>
        <button class="btn btn-green btn-block" type="submit">Войти</button>
        <p class="muted center">Нет аккаунта? <a class="link-green" href="{{ route('register') }}">Зарегистрироваться</a></p>
    </form>
</div>
@endsection
