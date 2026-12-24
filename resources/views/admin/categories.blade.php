@extends('admin._layout')
@section('title','Категории услуг')
@section('admin-title','Категории услуг')
@section('admin-content')
<form class="card form-card" method="post" enctype="multipart/form-data" action="{{ route('admin.categories.save') }}">
    @csrf<h2>{{ $edit ? 'Редактирование категории' : 'Новая категория' }}</h2>
    <input type="hidden" name="id" value="{{ $edit->id ?? '' }}">
    <div class="two-cols"><label>Название *<input name="name" value="{{ old('name',$edit->name ?? '') }}" required></label><label>Описание<input name="description" value="{{ old('description',$edit->description ?? '') }}"></label></div>
    <label>Изображение категории<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></label>
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked(!$edit || $edit->is_active)> <span>Категория активна</span></label>
    <div class="form-actions"><button class="btn btn-green">Сохранить</button>@if($edit)<a class="btn btn-light" href="{{ route('admin.categories') }}">Отмена</a>@endif</div>
</form>
<div class="table-wrap card"><table class="table">
    <tr><th>ID</th><th>Название</th><th>Описание</th><th>Подкатегорий</th><th>Статус</th><th>Действия</th></tr>
    @foreach($categories as $item)
        <tr><td>{{ $item->id }}</td><td><b>{{ $item->name }}</b>@if(!empty($item->image))
                    <br><img src="{{ asset('storage/'.$item->image) }}" width="56" alt="">
                @endif</td><td>{{ $item->description }}</td><td>{{ $item->subs }}</td>
        <td><span class="status {{ $item->is_active?'status-approved':'status-blocked' }}">{{ $item->is_active?'Активна':'Неактивна' }}</span></td>
        <td class="actions">
            <a class="btn btn-light btn-sm" href="{{ route('admin.categories',['edit'=>$item->id]) }}">Изменить</a>
            <form method="post" class="inline" action="{{ route('admin.categories.toggle',$item->id) }}">@csrf<button class="btn btn-light btn-sm">{{ $item->is_active?'Деактивировать':'Активировать' }}</button></form>
            <form method="post" class="inline" action="{{ route('admin.categories.delete',$item->id) }}" onsubmit="return confirm('Удалить или деактивировать категорию?')">@csrf<button class="btn btn-danger btn-sm">Удалить</button></form>
        </td></tr>
    @endforeach
</table></div>
{{ $categories->links() }}
@endsection
