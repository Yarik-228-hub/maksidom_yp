@extends('admin._layout')
@section('title','Пользователь')
@section('admin-title','Пользователь: '.$user->login)
@section('admin-content')
<p><a class="link-green" href="{{ route('admin.users') }}">← К списку пользователей</a></p>
<div class="grid grid-2">
    <form class="card form-card" method="post" action="{{ route('admin.users.save',$user->id) }}">
        @csrf<h2>Данные пользователя</h2>
        <p class="muted">Логин: <b class="ink">{{ $user->login }}</b> · Роль: <b class="ink">{{ ['customer'=>'Заказчик','executor'=>'Исполнитель','admin'=>'Администратор'][$user->role] }}</b></p>
        <label>ФИО<input type="text" name="fio" value="{{ old('fio',$user->fio) }}" required></label>
        <label>Телефон<input type="text" name="phone" value="{{ old('phone',$user->phone) }}" required></label>
        <label>Электронная почта<input type="email" name="email" value="{{ old('email',$user->email) }}" required></label>
        <button class="btn btn-green">Сохранить</button>
    </form>
    <div class="card">
        <h2>Статус аккаунта</h2>
        <p><span class="status {{ $user->is_blocked ? 'status-blocked':'status-approved' }}">{{ $user->is_blocked ? 'Заблокирован':'Активен' }}</span></p>
        <p class="muted">Зарегистрирован: {{ \Carbon\Carbon::parse($user->created_at)->format('d.m.Y H:i') }}</p>
        @if($profile)<p class="muted">Модерация профиля: <b class="ink">{{ \App\Support\Display::status($profile->moderation_status) }}</b>, город: {{ $profile->city }}</p>@endif
        @if($user->role!=='admin')
            <form method="post" action="{{ route('admin.users.toggle',$user->id) }}" onsubmit="return confirm('Изменить статус пользователя?')">@csrf
                <button class="btn {{ $user->is_blocked ? 'btn-green':'btn-danger' }}">{{ $user->is_blocked ? 'Разблокировать':'Заблокировать' }}</button>
            </form>
        @endif
        <h3 class="mt-4">Активные заказы и заявки</h3>
        @forelse($orders as $order)
            <div class="price-row"><span>MD-{{ str_pad($order->id,4,'0',STR_PAD_LEFT) }} · {{ $order->title }}</span><span class="status status-{{ $order->status }}">{{ \App\Support\Display::status($order->status) }}</span></div>
        @empty<p class="muted">Активных нет.</p>@endforelse
    </div>
</div>
@endsection
