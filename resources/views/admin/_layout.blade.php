@extends('layout.app')
@section('body-class','admin-body')
@section('content')
<div class="admin">
    <aside class="admin-side">
        <a class="logo" href="{{ route('admin.dashboard') }}"><span class="logo-ico">⌂</span><span>мастер<b>дом</b></span></a>
        <div class="admin-role">Администратор: {{ auth()->user()->login }}</div>
        <nav>
            <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Статистика</a>
            <a class="{{ request()->routeIs('admin.moderation') ? 'active' : '' }}" href="{{ route('admin.moderation') }}">Модерация исполнителей</a>
            <a class="{{ request()->routeIs('admin.content-moderation*') ? 'active' : '' }}" href="{{ route('admin.content-moderation') }}">Модерация услуг и портфолио</a>
            <a class="{{ request()->routeIs('admin.users*') ? 'active' : '' }}" href="{{ route('admin.users') }}">Пользователи</a>
            <a class="{{ request()->routeIs('admin.requests') ? 'active' : '' }}" href="{{ route('admin.requests') }}">Заявки</a>
            <a class="{{ request()->routeIs('admin.categories') ? 'active' : '' }}" href="{{ route('admin.categories') }}">Категории</a>
            <a class="{{ request()->routeIs('admin.subcategories') ? 'active' : '' }}" href="{{ route('admin.subcategories') }}">Подкатегории</a>
            <a class="{{ request()->routeIs('admin.services') ? 'active' : '' }}" href="{{ route('admin.services') }}">Виды услуг</a>
            <a class="{{ request()->routeIs('admin.reviews') ? 'active' : '' }}" href="{{ route('admin.reviews') }}">Отзывы</a>
            <a class="{{ request()->routeIs('admin.tickets*') ? 'active' : '' }}" href="{{ route('admin.tickets') }}">Обращения</a>
            <a class="{{ request()->routeIs('admin.feedback') ? 'active' : '' }}" href="{{ route('admin.feedback') }}">Сообщения</a>
        </nav>
        <a class="side-link" href="{{ route('home') }}">← На сайт</a>
    </aside>
    <section class="admin-main">
        <h1>@yield('admin-title')</h1>
        @yield('admin-content')
    </section>
</div>
@endsection
