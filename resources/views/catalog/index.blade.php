@extends('layout.app')
@section('title',$title)
@section('content')
<div class="breadcrumbs"><a href="{{ route('home') }}">Главная</a> / {{ $title }}</div>
<div class="page-head">
    <div><div class="eyebrow">{{ $eyebrow }}</div><h1>{{ $title }}</h1><p class="lead">{{ $lead }}</p></div>
    @guest<a class="btn btn-green" href="{{ route('register') }}">+ Создать заявку</a>@else
        @if(auth()->user()->role==='customer')<a class="btn btn-green" href="{{ route('cabinet.customer') }}">В личный кабинет</a>@endif
    @endguest
</div>
<div class="catalog">
    <form class="card filters" method="get">
        <h3>Фильтры</h3>
        <label>Поиск<input type="text" name="q" value="{{ $q }}" placeholder="Услуга, имя, ключевые слова"></label>
        <label>Категория
            <select name="category" id="f-cat"><option value="">Все категории</option>
                @foreach($categories as $item)<option value="{{ $item->id }}" @selected($category==$item->id)>{{ $item->name }}</option>@endforeach
            </select>
        </label>
        <label>Подкатегория
            <select name="subcategory" id="f-sub"><option value="">Любая</option>
                @foreach($subcategories as $item)<option value="{{ $item->id }}" data-cat="{{ $item->category_id }}" @selected($subcategory==$item->id)>{{ $item->name }}</option>@endforeach
            </select>
        </label>
        <label>Город<input type="text" name="city" value="{{ $city }}" placeholder="Например, Нижний Новгород"></label>
        <label>Стоимость от, ₽<input type="number" min="0" name="price_from" value="{{ $priceFrom ?? '' }}" placeholder="0"></label>
        <label>Стоимость до, ₽<input type="number" min="0" name="price_to" value="{{ $priceTo ?? '' }}" placeholder="10 000"></label>
        <label>Рейтинг не ниже
            <select name="rating">
                @foreach(['0'=>'Любой рейтинг','4'=>'от 4.0','4.5'=>'от 4.5','4.8'=>'от 4.8'] as $value=>$label)
                    <option value="{{ $value }}" @selected((float)$value===$rating)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <input type="hidden" name="sort" value="{{ $sort }}">
        <button class="btn btn-green btn-block" type="submit">Применить фильтры</button>
        <a class="btn btn-light btn-block" href="{{ request()->url() }}">Сбросить</a>
    </form>

    <div>
        <div class="list-head">
            <span class="muted">Найдено <b class="ink">{{ $executors->total() }} {{ $executors->total() == 1 ? 'исполнитель' : 'исполнителей' }}</b></span>
            <form method="get">
                @foreach(request()->except(['sort','page']) as $key=>$value)
                    @if(!is_array($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                @endforeach
                <select name="sort" onchange="this.form.submit()">
                    <option value="recommended" @selected($sort==='recommended')>Сначала рекомендуемые</option>
                    <option value="rating" @selected($sort==='rating')>По рейтингу</option>
                    <option value="orders" @selected($sort==='orders')>По числу заказов</option>
                    <option value="price" @selected($sort==='price')>Сначала дешёвые</option>
                </select>
            </form>
        </div>
        @forelse($executors as $ex)
            <div class="card ex-row">
                @php($initials=collect(preg_split('/\s+/u',trim($ex->fio)))->take(2)->map(fn($part)=>mb_substr($part,0,1))->join(''))
                @if($ex->photo)<img class="avatar lg" src="{{ asset('storage/'.$ex->photo) }}" alt="">
                @else<div class="avatar lg c{{ $ex->id % 4 }}">{{ $initials }}</div>@endif
                <div class="ex-info">
                    <h3>{{ $ex->fio }} <span class="amber">{{ $ex->rating === null ? 'нет оценок' : '★ '.number_format((float)$ex->rating,1) }}</span></h3>
                    <div class="meta"><span>{{ $ex->city }}</span><span>{{ $ex->done }} завершённых заказов</span></div>
                    <p class="muted">{{ \Illuminate\Support\Str::limit($ex->description,160) }}</p>
                    <div class="tags">@foreach(($tags[$ex->id] ?? collect())->take(3) as $tag)<span class="tag">{{ $tag->name }}</span>@endforeach</div>
                    @if($ex->min_price)<div class="muted">Стоимость услуг от <b class="ink">{{ number_format((float)$ex->min_price,0,'',' ') }} ₽</b></div>@endif
                </div>
                <a class="btn btn-green" href="{{ route('executors.show',$ex->id) }}">Профиль</a>
            </div>
        @empty
            <div class="card empty"><p>По вашему запросу исполнителей не найдено.</p></div>
        @endforelse
        @if($executors->hasPages())
            <div class="pagination">
                @if($executors->onFirstPage())<span class="page-link">←</span>@else<a class="page-link" href="{{ $executors->previousPageUrl() }}">←</a>@endif
                @foreach($executors->getUrlRange(max(1,$executors->currentPage()-2),min($executors->lastPage(),$executors->currentPage()+2)) as $page=>$url)
                    <a class="page-link {{ $page===$executors->currentPage() ? 'active' : '' }}" href="{{ $url }}">{{ $page }}</a>
                @endforeach
                @if($executors->hasMorePages())<a class="page-link" href="{{ $executors->nextPageUrl() }}">→</a>@else<span class="page-link">→</span>@endif
            </div>
        @endif
    </div>
</div>
@endsection
@push('scripts')
<script>
const categorySelect=document.getElementById('f-cat');
const subcategorySelect=document.getElementById('f-sub');
function syncSubcategories(){
    if(!categorySelect||!subcategorySelect)return;
    [...subcategorySelect.options].forEach(option=>{
        const visible=!option.dataset.cat||!categorySelect.value||option.dataset.cat===categorySelect.value;
        option.hidden=!visible; option.disabled=!visible;
    });
    if(subcategorySelect.selectedOptions[0]?.disabled)subcategorySelect.value='';
}
categorySelect?.addEventListener('change',syncSubcategories); syncSubcategories();
</script>
@endpush
