@extends('layout.app')
@section('title','Контакты')
@section('content')
<div class="breadcrumbs"><a href="{{ route('home') }}">Главная</a> / Контакты</div>
<div class="page-head"><div><div class="eyebrow">Мы на связи</div><h1>Контакты</h1><p class="lead">Напишите нам, если нужна помощь с платформой или возник вопрос по работе сервиса.</p></div></div>
<div class="grid grid-2">
    <section class="card">
        <h2>Свяжитесь с нами</h2>
        <div class="price-row"><span class="muted">Адрес</span><b>г. Нижний Новгород, Россия</b></div>
        <div class="price-row"><span class="muted">Электронная почта</span><b>support@masterdom.local</b></div>
        <div class="price-row"><span class="muted">Телефон</span><b>+7 (900) 000-00-00</b></div>
        <div class="map-frame"><iframe title="Карта Нижнего Новгорода" src="https://www.openstreetmap.org/export/embed.html?bbox=43.90%2C56.25%2C44.10%2C56.38&layer=mapnik&marker=56.3269%2C44.0059" loading="lazy"></iframe></div>
    </section>
    <form class="card form-card" method="post" action="{{ route('contacts.send') }}">
        @csrf<h2>Форма обратной связи</h2>
        <label>Имя *<input type="text" name="name" value="{{ old('name',auth()->user()->fio ?? '') }}" required></label>
        <label>Email *<input type="email" name="email" value="{{ old('email',auth()->user()->email ?? '') }}" required></label>
        <label>Тема обращения *<input type="text" name="subject" value="{{ old('subject') }}" required></label>
        <label>Сообщение *<textarea name="message" rows="6" required>{{ old('message') }}</textarea></label>
        <button class="btn btn-green" type="submit">Отправить сообщение</button>
    </form>
</div>
@endsection
