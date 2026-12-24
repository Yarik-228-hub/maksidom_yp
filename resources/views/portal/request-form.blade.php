@extends('layout.app')
@section('title', isset($row) ? 'Редактирование заявки' : 'Новая заявка')
@section('content')
<div class="breadcrumbs"><a href="{{ route('cabinet') }}">Кабинет</a> / Заявка</div>
<div class="page-head"><div><div class="eyebrow">Опишите задачу</div><h1>{{ isset($row) ? 'Редактирование заявки' : 'Создание заявки' }}</h1><p class="muted">Чем подробнее описание, тем точнее будут предложения мастеров.</p></div></div>
<form class="card form-card narrow" method="post" enctype="multipart/form-data" action="{{ isset($row) ? route('requests.update',$row->id) : route('requests.store') }}">
@csrf
<label>Название заявки *<input name="title" required maxlength="150" value="{{ old('title',$row->title ?? '') }}" placeholder="Например, ремонт кухни"></label>
<div class="two-cols"><label>Категория *<select name="category_id" required><option value="">Выберите категорию</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id',$row->category_id ?? '')==$c->id)>{{ $c->name }}</option>@endforeach</select></label>
<label>Подкатегория<select name="subcategory_id"><option value="">Не выбрана</option>@foreach($subcategories as $s)<option value="{{ $s->id }}" @selected(old('subcategory_id',$row->subcategory_id ?? '')==$s->id)>{{ $s->name }}</option>@endforeach</select></label></div>
<label>Описание работ *<textarea name="description" rows="5" required>{{ old('description',$row->description ?? '') }}</textarea></label>
<div class="two-cols"><label>Город *<input name="city" required value="{{ old('city',$row->city ?? '') }}"></label><label>Адрес объекта *<input name="address" required value="{{ old('address',$row->address ?? '') }}"></label></div>
<div class="two-cols"><label>Дата начала *<input type="date" name="date_start" required value="{{ old('date_start',$row->date_start ?? '') }}"></label><label>Дата завершения<input type="date" name="date_end" value="{{ old('date_end',$row->date_end ?? '') }}"></label></div>
<div class="two-cols"><label>Бюджет от, ₽<input type="number" min="0" step="0.01" name="budget_min" value="{{ old('budget_min',$row->budget_min ?? '') }}"></label><label>Бюджет до, ₽<input type="number" min="0" step="0.01" name="budget_max" value="{{ old('budget_max',$row->budget_max ?? '') }}"></label></div>
@if(!isset($row))<label>Фотографии объекта<input type="file" name="photos[]" accept=".jpg,.jpeg,.png,.webp" multiple><small class="muted">JPG, PNG, WEBP — до 5 МБ каждый файл.</small></label>@endif
<div class="form-actions"><a class="btn btn-light" href="{{ route('cabinet.customer') }}">Назад</a><button class="btn btn-green">{{ isset($row) ? 'Сохранить изменения' : 'Опубликовать заявку →' }}</button></div>
</form>
@endsection
