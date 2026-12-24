@extends('layout.app')
@section('title',$row->title)
@section('content')
<div class="breadcrumbs">
<a href="{{ route('cabinet') }}">Кабинет</a> / Заявка №{{ $row->id }}</div>
<div class="page-head">
<div>
<div class="eyebrow">{{ $row->category }} 
@if($row->subcategory)
 / {{ $row->subcategory }} 
@endif
</div>
<h1>{{ $row->title }}</h1>
<p class="muted">{{ $row->city }} · {{ $row->created_at }}</p>
</div>
<span class="status status-{{ $row->status }}">{{ ['open'=>'Открыта','choosing'=>'Выбор исполнителя','in_progress'=>'В работе','review'=>'На проверке','completed'=>'Завершена','cancelled'=>'Отменена'][$row->status] ?? $row->status }}</span>
</div>
<div class="grid grid-2">
<section class="card">
<h2>Описание заявки</h2>
<p>{{ $row->description }}</p>
<p>
<b>Адрес:</b> {{ $row->address }}</p>
<p>
<b>Сроки:</b> {{ $row->date_start }} — {{ $row->date_end ?: 'не указан' }}</p>
<p>
<b>Бюджет:</b> {{ $row->budget_min ? number_format($row->budget_min,0,'',' ').' ₽' : '—' }} — {{ $row->budget_max ? number_format($row->budget_max,0,'',' ').' ₽' : '—' }}</p>

@if($photos->count()
)<div class="photo-grid">
@foreach($photos as $photo)
<img src="{{ asset('storage/'.$photo->photo) }}" alt="Фото заявки">
@endforeach
</div>
@endif

@if($isCustomer && $row->status==='open')
<div class="form-actions">
<a class="btn btn-light" href="{{ route('requests.edit',$row->id) }}">Редактировать</a>
<form method="post" action="{{ route('requests.cancel',$row->id) }}" onsubmit="return confirm('Отменить заявку?')">
@csrf
<button class="btn btn-danger">Отменить заявку</button>
</form>
</div>
@endif
</section>
<section class="card">
<h2>Предложения исполнителей</h2>

@if($isCustomer)

@forelse($offers as $item)
<div class="offer-row">
<div>
<b>{{ $item->fio }}</b>
<p class="muted">{{ $item->city }} · {{ $item->days }} дн.</p>
<p>{{ $item->description }}</p>
@if($item->comment)
<small>{{ $item->comment }}</small>
@endif
</div>
<div class="offer-price">
<b>{{ number_format($item->price,0,'',' ') }} ₽</b>
<span class="status">{{ ['pending'=>'Ожидает','accepted'=>'Принято','rejected'=>'Отклонено','withdrawn'=>'Отозвано'][$item->status] ?? $item->status }}</span>
@if($item->status==='pending' && in_array($row->status,['open','choosing'])
)<form method="post" action="{{ route('offers.accept',$item->id) }}" onsubmit="return confirm('Выбрать этого исполнителя? После выбора изменить решение нельзя.')">
@csrf
<button class="btn btn-green btn-small">Выбрать</button>
</form>
@endif
</div>
</div>
@empty
<p class="muted">Предложений пока нет.</p>
@endforelse

@else

@if(in_array($row->status,['open','choosing'])
 && !$offer && auth()->user()->role==='executor')<form method="post" action="{{ route('offers.store',$row->id) }}" class="form-card">
@csrf
<h3>Отправить предложение</h3>
<label>Стоимость, ₽<input type="number" name="price" min="1" required>
</label>
<label>Срок, дней<input type="number" name="days" min="1" max="365" required>
</label>
<label>Описание работ<textarea name="description" required>
</textarea>
</label>
<label>Комментарий<textarea name="comment">
</textarea>
</label>
<button class="btn btn-green">Отправить предложение</button>
</form>
@else
if($offer)
<p>Ваше предложение: <b>{{ number_format($offer->price,0,'',' ') }} ₽</b> · {{ $offer->days }} дней · статус: {{ \App\Support\Display::status($offer->status) }}</p>
@if($offer->status==='pending')
<form method="post" action="{{ route('offers.save',$offer->id) }}" class="form-card">
@csrf
<h3>Изменить предложение</h3>
<label>Стоимость<input type="number" name="price" value="{{ $offer->price }}" required>
</label>
<label>Срок, дней<input type="number" name="days" value="{{ $offer->days }}" required>
</label>
<label>Описание<textarea name="description" required>{{ $offer->description }}</textarea>
</label>
<label>Комментарий<textarea name="comment">{{ $offer->comment }}</textarea>
</label>
<button class="btn btn-light">Сохранить</button>
</form>
<form method="post" action="{{ route('offers.withdraw',$offer->id) }}" onsubmit="return confirm('Отозвать предложение?')">
@csrf
<button class="btn btn-danger">Отозвать</button>
</form>
@endif 
@else
<p class="muted">Отправка предложений недоступна.</p>
@endif

@endif
</section>
</div>

@if($accepted)
<section class="card">
<h2>Этапы выполнения заказа</h2>
@foreach($stages as $stage)
<div class="price-row">
<div>
<b>{{ $stage->title }}</b>
<p class="muted">{{ $stage->description }} · {{ $stage->planned_date }}</p>
@if($stage->result_photo)
<img class="stage-photo" src="{{ asset('storage/'.$stage->result_photo) }}" alt="Фото результата этапа">
@endif
@if($stage->return_reason)
<p class="alert alert-error">{{ $stage->return_reason }}</p>
@endif
</div>
<div>
<b>{{ number_format($stage->price,0,'',' ') }} ₽</b>
<span class="status">{{ ['planned'=>'Запланирован','submitted'=>'На проверке','done'=>'Принят'][$stage->status] ?? $stage->status }}</span>
</div>
</div>
@endforeach

@if(auth()
->user()->role==='executor')
@foreach($stages as $stage)

@if($stage->status==='planned')
<form method="post" action="{{ route('stages.update',$stage->id) }}" enctype="multipart/form-data" class="form-card">
@csrf
<h3>Этап «{{ $stage->title }}»</h3>
<label>Название<input name="title" value="{{ $stage->title }}" required>
</label>
<label>Описание<input name="description" value="{{ $stage->description }}">
</label>
<div class="two-cols">
<label>Плановая дата<input type="date" name="planned_date" value="{{ $stage->planned_date }}" required>
</label>
<label>Стоимость, ₽<input type="number" name="price" step="0.01" min="0.01" value="{{ $stage->price }}" required>
</label>
</div>
<label>Фото результата (обязательно при отправке)<input type="file" name="result_photo" accept=".jpg,.jpeg,.png,.webp">
</label>
<button class="btn btn-light" name="status" value="planned">Сохранить этап</button>
<button class="btn btn-green" name="status" value="submitted">Отправить на проверку</button>
</form>
@endif 
@endforeach
<form method="post" action="{{ route('stages.store',$row->id) }}" class="form-card">
@csrf
<h3>Добавить этап</h3>
<div class="two-cols">
<label>Название<input name="title" required>
</label>
<label>Дата<input type="date" name="planned_date" required>
</label>
</div>
<label>Описание<input name="description">
</label>
<label>Стоимость этапа, ₽<input name="price" type="number" step="0.01" min="0.01" required>
</label>
<button class="btn btn-green">Добавить этап</button>
</form>
<form method="post" action="{{ route('orders.review',$row->id) }}" onsubmit="return confirm('Отправить заказ на итоговую проверку?')">
@csrf
<button class="btn btn-green">Отправить заказ на проверку</button>
</form>
@endif

@if(auth()
->user()->role==='customer')
@foreach($stages as $stage)

@if($stage->status==='submitted')
<form method="post" action="{{ route('stages.decision',$stage->id) }}" class="form-card">
@csrf
<h3>Проверка этапа: {{ $stage->title }}</h3>
<button class="btn btn-green" formaction="{{ route('stages.decision',$stage->id) }}" name="decision" value="done">Подтвердить этап</button>
</form>
<form method="post" action="{{ route('stages.decision',$stage->id) }}" class="form-card">
@csrf
<label>Причина возврата (обязательно)<textarea name="return_reason" minlength="3" maxlength="500" required placeholder="Что необходимо исправить?">
</textarea>
</label>
<button class="btn btn-light" name="decision" value="planned">Вернуть на доработку</button>
</form>
@endif 
@endforeach 
@endif

@if(auth()
->user()->role==='customer' && $row->status==='review')<form method="post" action="{{ route('orders.complete',$row->id) }}" onsubmit="return confirm('Подтвердить завершение заказа?')">
@csrf
<button class="btn btn-green">Подтвердить завершение</button>
</form>
<form method="post" action="{{ route('orders.return',$row->id) }}" class="form-card">
@csrf
<label>Причина возврата всего заказа<textarea name="return_reason" minlength="3" maxlength="500" required>
</textarea>
</label>
<button class="btn btn-light">Вернуть весь заказ на доработку</button>
</form>
@endif

@if(auth()
->user()->role==='customer' && $row->status==='completed' && !$hasReview)<form method="post" action="{{ route('reviews.store',$row->id) }}" class="form-card">
@csrf
<h3>Оставить отзыв</h3>
<label>Оценка<select name="rating">
<option value="5">5 — отлично</option>
<option value="4">4 — хорошо</option>
<option value="3">3 — нормально</option>
<option value="2">2 — плохо</option>
<option value="1">1 — очень плохо</option>
</select>
</label>
<label>Комментарий<textarea name="comment" required>
</textarea>
</label>
<button class="btn btn-green">Опубликовать отзыв</button>
</form>
@endif
</section>
@endif
<section class="card">
<h2>История статусов</h2>
@foreach($history as $item)
<div class="price-row">
<span>{{ \App\Support\Display::status($item->old_status) }} → {{ \App\Support\Display::status($item->new_status) }}<small class="muted"> {{ $item->comment }}</small>
</span>
<small>{{ $item->created_at }}</small>
</div>
@endforeach
</section>
@endsection
