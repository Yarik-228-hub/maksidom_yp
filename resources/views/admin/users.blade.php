@extends('admin._layout')
@section('title','Пользователи')
@section('admin-title','Пользователи')
@section('admin-content')
<form method="get" class="filter-bar">
    <label>Поиск<input type="text" name="q" value="{{ request('q') }}" placeholder="ФИО, логин или email"></label>
    <label>Роль<select name="role"><option value="">Все роли</option>
        @foreach(['customer'=>'Заказчик','executor'=>'Исполнитель','admin'=>'Администратор'] as $key=>$label)
            <option value="{{ $key }}" @selected(request('role')===$key)>{{ $label }}</option>
        @endforeach
    </select></label>
    <button class="btn btn-green">Найти</button>
</form>
<div class="table-wrap card"><table class="table">
    <tr><th>№</th><th>ФИО</th><th>Логин</th><th>Роль</th><th>Электронная почта</th><th>Статус</th><th></th></tr>
    @foreach($users as $user)
        <tr><td>{{ $user->id }}</td><td><b>{{ $user->fio }}</b></td><td>{{ $user->login }}</td><td>{{ ['customer'=>'Заказчик','executor'=>'Исполнитель','admin'=>'Администратор'][$user->role] }}</td><td>{{ $user->email }}</td>
        <td><span class="status {{ $user->is_blocked ? 'status-blocked' : 'status-approved' }}">{{ $user->is_blocked ? 'Заблокирован' : 'Активен' }}</span></td>
        <td><a class="btn btn-light btn-sm" href="{{ route('admin.users.show',$user->id) }}">Открыть</a></td></tr>
    @endforeach
</table></div>
{{ $users->links() }}
@endsection
