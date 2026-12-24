@extends('layout.app')
@section('title','Главная')
@section('content')
<section class="hero">
    <div class="eyebrow">Платформа проверенных специалистов</div>
    <h1>Дом начинается с <span class="green">хороших мастеров</span></h1>
    <p class="lead">Найдите исполнителя для ремонта, строительства и домашних задач. Сравнивайте предложения и выбирайте тех, кому доверяете.</p>
    <form class="search-box" method="get" action="{{ route('services') }}">
        <label>Что нужно сделать?
            <input type="text" name="q" placeholder="Например, ремонт ванной">
        </label>
        <label>Категория
            <select name="category">
                <option value="">Все категории</option>
                @foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
            </select>
        </label>
        <label>Город<input type="text" name="city" placeholder="Ваш город"></label>
        <button class="btn btn-green" type="submit">Найти мастера →</button>
    </form>
</section>

<section class="block">
    <div class="block-head">
        <div><div class="eyebrow">Выберите направление</div><h2>Популярные услуги</h2><p class="muted">То, что чаще всего заказывают на платформе</p></div>
        <a class="link-green" href="{{ route('services') }}">Все категории →</a>
    </div>
    <div class="grid grid-4">
        @php($icons=['🛠️','⚡','🚿','🪑'])
        @forelse($popular as $category)
            <a class="card cat-card" href="{{ route('services',['category'=>$category->id]) }}">
                <div class="cat-icon">{{ $icons[$loop->index % 4] }}</div>
                <h3>{{ $category->name }}</h3>
                <p class="muted">{{ $category->description }}</p>
                <b class="green">{{ $category->executors }} {{ $category->executors == 1 ? 'исполнитель' : 'исполнителей' }}</b>
            </a>
        @empty
            <div class="card empty">Категории услуг пока не добавлены.</div>
        @endforelse
    </div>
</section>

<section class="block">
    <div class="block-head">
        <div><div class="eyebrow">Нам доверяют</div><h2>Популярные исполнители</h2><p class="muted">Специалисты с высоким рейтингом и опытом</p></div>
        <a class="link-green" href="{{ route('executors') }}">Все исполнители →</a>
    </div>
    <div class="grid grid-3">
        @forelse($executors as $ex)
            <a class="card ex-card" href="{{ route('executors.show',$ex->id) }}">
                <div class="ex-cover c{{ $ex->id % 4 }}"></div>
                <div class="ex-body">
                    @php($initials=collect(preg_split('/\s+/u',trim($ex->fio)))->take(2)->map(fn($part)=>mb_substr($part,0,1))->join(''))
                    @if($ex->photo)<img class="avatar cover-avatar" src="{{ asset('storage/'.$ex->photo) }}" alt="">
                    @else<div class="avatar cover-avatar c{{ $ex->id % 4 }}">{{ $initials }}</div>@endif
                    <h3>{{ $ex->fio }}</h3>
                    <div class="meta"><span class="amber">{{ $ex->rating === null ? 'нет оценок' : '★ '.number_format((float)$ex->rating,1) }}</span><span>{{ $ex->done }} заказов</span><span>{{ $ex->city }}</span></div>
                    <div class="tags">@foreach(($tags[$ex->id] ?? collect())->take(2) as $tag)<span class="tag">{{ $tag->name }}</span>@endforeach</div>
                    @if($ex->min_price)<div class="price">от {{ number_format((float)$ex->min_price,0,'',' ') }} ₽ <small>/ услуга</small></div>@endif
                </div>
            </a>
        @empty
            <div class="card empty">Исполнители появятся после регистрации и модерации профилей.</div>
        @endforelse
    </div>
</section>

<section class="block">
    <div class="block-head">
        <div><div class="eyebrow">Свежие задачи</div><h2>Открытые заявки</h2><p class="muted">Заказчики уже ищут специалистов</p></div>
        <a class="link-green" href="{{ auth()->check() && auth()->user()->role === 'customer' ? route('cabinet.customer') : route('register') }}">Разместить заявку →</a>
    </div>
    <div class="grid grid-3">
        @forelse($requests as $item)
            <div class="card req-card">
                <div class="req-top"><span class="tag">{{ $item->category }}</span><span class="status status-open">Открыта</span></div>
                <h3>{{ $item->title }}</h3>
                <p class="muted">{{ \Illuminate\Support\Str::limit($item->description,110) }}</p>
                <div class="req-bottom">
                    <b>{{ $item->budget_min ? 'от '.number_format((float)$item->budget_min,0,'',' ').' ₽' : '' }}{{ $item->budget_min && $item->budget_max ? '–' : '' }}{{ $item->budget_max ? number_format((float)$item->budget_max,0,'',' ').' ₽' : '' }}</b>
                    <span class="muted">{{ \Carbon\Carbon::parse($item->created_at)->format('d.m.Y') }}</span>
                </div>
            </div>
        @empty
            <div class="card empty">Открытых заявок пока нет.</div>
        @endforelse
    </div>
</section>

<section class="block">
    <div class="eyebrow">Почему МастерДом</div><h2>Преимущества платформы</h2>
    <div class="grid grid-4">
        <div class="card adv"><div class="cat-icon">✅</div><h3>Проверенные мастера</h3><p class="muted">Каждый исполнитель проходит модерацию профиля.</p></div>
        <div class="card adv"><div class="cat-icon">⚖️</div><h3>Сравнение предложений</h3><p class="muted">Сравнивайте стоимость, сроки, опыт и отзывы.</p></div>
        <div class="card adv"><div class="cat-icon">🔔</div><h3>Уведомления</h3><p class="muted">Следите за изменениями и сообщениями в кабинете.</p></div>
        <div class="card adv"><div class="cat-icon">⭐</div><h3>Репутация</h3><p class="muted">Ориентируйтесь на реальные отзывы заказчиков.</p></div>
    </div>
</section>
@endsection
