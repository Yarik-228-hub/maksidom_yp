@extends('admin._layout')
@section('title','Подкатегории')
@section('admin-title','Подкатегории услуг')
@section('admin-content')
<form class="card form-card" method="post" action="{{ route('admin.subcategories.save') }}">
    @csrf<h2>{{ $edit ? 'Редактирование подкатегории':'Новая подкатегория' }}</h2>
    <input type="hidden" name="id" value="{{ $edit->id ?? '' }}">
    <div class="two-cols">
        <label>Категория *<select name="category_id" required><option value="">Выберите</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id',$edit->category_id ?? '')==$c->id)>{{ $c->name }}</option>@endforeach</select></label>
        <label>Название *<input name="name" value="{{ old('name',$edit->name ?? '') }}" required></label>
    </div>
    <label>Описание<input name="description" value="{{ old('description',$edit->description ?? '') }}"></label>
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked(!$edit || $edit->is_active)> <span>Подкатегория активна</span></label>
    <button class="btn btn-green">Сохранить</button>
</form>
<div class="table-wrap card"><table class="table"><tr><th>ID</th><th>Категория</th><th>Подкатегория</th><th>Статус</th><th>Действия</th></tr>
@foreach($items as $item)
<tr><td>{{ $item->id }}</td><td>{{ $item->category }}</td><td><b>{{ $item->name }}</b></td><td><span class="status {{ $item->is_active?'status-approved':'status-blocked' }}">{{ $item->is_active?'Активна':'Неактивна' }}</span></td>
<td class="actions"><a class="btn btn-light btn-sm" href="{{ route('admin.subcategories',['edit'=>$item->id]) }}">Изменить</a>
<form method="post" class="inline" action="{{ route('admin.subcategories.toggle',$item->id) }}">@csrf<button class="btn btn-light btn-sm">{{ $item->is_active?'Деактивировать':'Активировать' }}</button></form>
<form method="post" class="inline" action="{{ route('admin.subcategories.delete',$item->id) }}" onsubmit="return confirm('Удалить или деактивировать подкатегорию?')">@csrf<button class="btn btn-danger btn-sm">Удалить</button></form></td></tr>
@endforeach
</table></div>
{{ $items->links() }}
@endsection
