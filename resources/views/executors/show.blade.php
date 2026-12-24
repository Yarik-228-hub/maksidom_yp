@extends('layout.app')
@section('title',$executor->fio)
@section('content')
<div class="breadcrumbs"><a href="{{ route('home') }}">Главная</a> / <a href="{{ route('executors') }}">Исполнители</a> / {{ $executor->fio }}</div>
<div class="card profile-head">
    <div class="profile-avatar">
        @php($initials=collect(preg_split('/\s+/u',trim($executor->fio)))->take(2)->map(fn($part)=>mb_substr($part,0,1))->join(''))
        @if($executor->photo)<img class="avatar xl" src="{{ asset('storage/'.$executor->photo) }}" alt="">
        @else<div class="avatar xl c{{ $executor->id % 4 }}">{{ $initials }}</div>@endif
    </div>
    <div class="profile-main">
        <div class="eyebrow">Проверенный исполнитель</div>
        <h1>{{ $executor->fio }}</h1>
        <div class="meta"><span>{{ $executor->city }}</span><span class="amber">{{ $executor->rating === null ? 'Нет оценок' : '★ '.number_format((float)$executor->rating,1).' / 5.0' }}</span><span>✓ Профиль подтверждён</span></div>
        <div class="profile-stats">
            <div><b>{{ $executor->done }}</b><span>завершённых заказов</span></div>
            <div><b>{{ $executor->rating === null ? '—' : number_format((float)$executor->rating,1) }}</b><span>средний рейтинг</span></div>
            <div><b>{{ $executor->positive }}</b><span>положительных отзывов</span></div>
        </div>
    </div>
    @auth
        @if(auth()->user()->role==='customer')<a class="btn btn-green" href="{{ route('cabinet.customer') }}">Предложить заказ</a>@endif
    @else
        <a class="btn btn-green" href="{{ route('login') }}">Войти, чтобы связаться</a>
    @endauth
</div>

<div class="grid grid-2 block">
    <section class="card">
        <div class="eyebrow">О специалисте</div><h2>Обо мне</h2>
        <p class="muted">{{ $executor->description ?: 'Исполнитель пока не добавил описание.' }}</p>
        @if($executor->contacts)<p><b>Контакты:</b> {{ $executor->contacts }}</p>@endif
        <div class="tags"><span class="tag">Работа по договору</span><span class="tag">Гарантия</span><span class="tag">Выезд на замер</span></div>
    </section>
    <section class="card">
        <div class="eyebrow">Условия</div><h2>Услуги и стоимость</h2>
        @forelse($services as $service)
            <div class="price-row"><span><b>{{ $service->service_name }}</b><small class="muted"> · {{ $service->category }} / {{ $service->subcategory }}</small></span><b>от {{ number_format((float)$service->min_price,0,'',' ') }} ₽ / {{ $service->unit }}</b></div>
        @empty
            <p class="muted">Услуги пока не добавлены.</p>
        @endforelse
    </section>
</div>

<section class="block">
    <div class="eyebrow">Примеры работ</div><h2>Портфолио</h2><p class="muted">Некоторые проекты, выполненные специалистом</p>
    <div class="grid grid-3">
        @forelse($portfolio as $item)
            <div class="portfolio-card">
                @if($item->photo)<img src="{{ asset('storage/'.$item->photo) }}" alt="{{ $item->title }}">@endif
                <b>{{ $item->title }}</b>
            </div>
        @empty
            <div class="card empty">Портфолио пока не заполнено.</div>
        @endforelse
    </div>
</section>

<section class="card block">
    <div class="block-head"><div><div class="eyebrow">Мнение заказчиков</div><h2>Отзывы <span class="amber">★ {{ $executor->rating === null ? '—' : number_format((float)$executor->rating,1) }}</span></h2></div><span class="muted">{{ $reviews->count() }} отзывов</span></div>
    @forelse($reviews as $review)
        <div class="review">
            <div class="review-head"><b>{{ $review->customer_name }}</b><span class="amber">{{ str_repeat('★',(int)$review->rating) }}</span></div>
            <p class="muted">{{ $review->comment }}</p>
            <small class="muted">{{ \Carbon\Carbon::parse($review->created_at)->format('d.m.Y') }} · {{ $review->request_title }}</small>
        </div>
    @empty
        <p class="muted">Отзывы пока отсутствуют.</p>
    @endforelse
</section>
@endsection
