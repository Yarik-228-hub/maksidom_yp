@extends('admin._layout')
@section('title','Виды услуг')
@section('admin-title','Виды услуг')
@section('admin-content')
<form class="card form-card" method="post" action="{{ route('admin.services.save') }}">
    @csrf<h2>{{ $edit ? 'Редактирование вида услуги':'Новый вид услуги' }}</h2>
    <input type="hidden" name="id" value="{{ $edit->id ?? '' }}">
    <div class="two-cols">
        <label>Подкатегория *<select name="subcategory_id" required><option value="">Выберите</option>@foreach($subcategories as $s)<option value="{{ $s->id }}" @selected(old('subcategory_id',$edit->subcategory_id ?? '')==$s->id)>{{ $s->category }} → {{ $s->name }}</option>@endforeach</select></label>
        <label>Название *<input name="name" value="{{ old('name',$edit->name ?? '') }}" required></label>
    </div>
    <label>Описание<input name="description" value="{{ old('description',$edit->description ?? '') }}"></label>
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked(!$edit || $edit->is_active)> <span>Вид услуги активен</span></label>
    <button class="btn btn-green">Сохранить</button>
</form>
<div class="table-wrap card"><table class="table"><tr><th>ID</th><th>Вид услуги</th><th>Категория → подкатегория</th><th>Статус</th><th>Действия</th></tr>
@foreach($items as $item)
<tr><td>{{ $item->id }}</td><td><b>{{ $item->name }}</b></td><td>{{ $item->category }} → {{ $item->subcategory }}</td><td><span class="status {{ $item->is_active?'status-approved':'status-blocked' }}">{{ $item->is_active?'Активен':'Неактивен' }}</span></td>
<td class="actions"><a class="btn btn-light btn-sm" href="{{ route('admin.services',['edit'=>$item->id]) }}">Изменить</a>
<form method="post" class="inline" action="{{ route('admin.services.toggle',$item->id) }}">@csrf<button class="btn btn-light btn-sm">{{ $item->is_active?'Деактивировать':'Активировать' }}</button></form></td></tr>
@endforeach
</table></div>
{{ $items->links() }}
@endsection
