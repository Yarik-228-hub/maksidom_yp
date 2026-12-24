@extends('layout.app')
@section('title','Кабинет заказчика')
@section('content')
<div class="breadcrumbs"><a href="{{ route('home') }}">Главная</a> / Личный кабинет</div>
<div class="page-head"><div><div class="eyebrow">Личный кабинет заказчика</div><h1>Здравствуйте, {{ collect(preg_split('/\s+/u', trim($user->fio)))->take(2)->implode(' ') }}</h1><p class="muted">Здесь можно создавать заявки и следить за работой мастеров.</p></div><div class="top-actions"><a class="btn btn-light" href="{{ route('tickets.index') }}">Поддержка</a><a class="btn btn-green" href="{{ route('requests.create') }}">+ Создать заявку</a></div></div>
<div class="grid grid-4">@foreach($stats as $label=>$value)<div class="card stat"><b>{{ $value }}</b><span class="muted">{{ $label }}</span></div>@endforeach</div>
<section class="card"><div class="block-head"><h2>Мои заявки</h2><form method="get"><select name="status" onchange="this.form.submit()"><option value="">Все статусы</option>@foreach(['open'=>'Открыта','choosing'=>'Выбор исполнителя','in_progress'=>'В работе','review'=>'На проверке','completed'=>'Завершена','cancelled'=>'Отменена'] as $key=>$label)<option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>@endforeach</select></form></div>@forelse($requests as $item)<div class="price-row"><div><a href="{{ route('requests.show',$item->id) }}"><b>{{ $item->title }}</b></a><p class="muted">{{ $item->category }} · {{ $item->created_at }}</p></div><div><span class="status">{{ ['open'=>'Открыта','choosing'=>'Выбор исполнителя','in_progress'=>'В работе','review'=>'На проверке','completed'=>'Завершена','cancelled'=>'Отменена'][$item->status] ?? $item->status }}</span><a class="btn btn-light btn-small" href="{{ route('requests.show',$item->id) }}">Подробнее</a></div></div>@empty<p class="muted">У вас пока нет заявок.</p>@endforelse{{ $requests->links() }}</section><p><a class="link-green" href="{{ route('tickets.index') }}">Обращения в поддержку →</a></p>
<form class="card form-card" method="post" action="{{ route('tickets.store') }}">@csrf
<h2>Обращение в поддержку</h2>
<p class="muted">Проверьте контактные данные и опишите вопрос — команда поддержки ответит в истории обращений.</p>
<div class="two-cols"><label>ФИО<input value="{{ collect(preg_split('/\\s+/u', trim($user->fio)))->take(2)->implode(' ') }}" readonly></label><label>Телефон<input value="{{ $user->phone }}" readonly></label></div>
<label>Электронная почта<input type="email" value="{{ $user->email }}" readonly></label>
<label>Тема обращения<input name="subject" value="{{ old('subject') }}" required maxlength="150"></label>
<label>Текст обращения<textarea name="description" rows="5" required>{{ old('description') }}</textarea></label>
<label>Номер заявки (необязательно)<input type="number" name="request_id" min="1" value="{{ old('request_id') }}"></label>
<button class="btn btn-green">Отправить обращение</button>
<p><a class="link-green" href="{{ route('tickets.index') }}">История обращений и ответы поддержки →</a></p>
</form>
@endsection
