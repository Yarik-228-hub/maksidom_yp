@extends('admin._layout')
@section('title','Заявки')
@section('admin-title','Заявки')
@section('admin-content')
<form class="filter-bar" method="get">
    <label>Статус<select name="status"><option value="">Все статусы</option>
        @foreach(['open'=>'Открыта','choosing'=>'Выбор исполнителя','in_progress'=>'В работе','review'=>'На проверке','completed'=>'Завершена','cancelled'=>'Отменена'] as $key=>$label)
            <option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>
        @endforeach
    </select></label>
    <label>Город<input type="text" name="city" value="{{ request('city') }}"></label>
    <label>Категория<select name="category"><option value="">Все</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category')==$c->id)>{{ $c->name }}</option>@endforeach</select></label>
    <label>Заказчик<input type="text" name="customer" value="{{ request('customer') }}"></label>
    <label>Дата<input type="date" name="date" value="{{ request('date') }}"></label>
    <button class="btn btn-green">Применить</button>
</form>
<div class="table-wrap card"><table class="table">
    <tr><th>ID</th><th>Название</th><th>Заказчик</th><th>Категория</th><th>Город</th><th>Статус</th><th>Дата</th><th></th></tr>
    @foreach($requests as $item)
        <tr><td>{{ $item->id }}</td><td><a href="{{ route('requests.show',$item->id) }}"><b>{{ $item->title }}</b></a></td><td>{{ $item->customer_name }}</td><td>{{ $item->category }}</td><td>{{ $item->city }}</td><td><span class="status status-{{ $item->status }}">{{ \App\Support\Display::status($item->status) }}</span></td><td>{{ \Carbon\Carbon::parse($item->created_at)->format('d.m.Y') }}</td>
        <td><form method="post" action="{{ route('admin.requests.toggle',$item->id) }}">@csrf<button class="btn btn-sm {{ $item->is_blocked ? 'btn-green':'btn-light' }}">{{ $item->is_blocked ? 'Разблокировать':'Блокировать' }}</button></form></td></tr>
    @endforeach
</table></div>
{{ $requests->links() }}
@endsection
