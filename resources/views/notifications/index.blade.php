@extends('layout.app')
@section('title','Уведомления')
@section('content')
<div class="breadcrumbs"><a href="{{ route('home') }}">Главная</a> / Уведомления</div>
<div class="page-head"><div><div class="eyebrow">Личный кабинет</div><h1>Уведомления</h1><p class="muted">Непрочитанных: {{ $unread }}</p></div>
    @if($unread)<form method="post" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-light">Отметить все прочитанными</button></form>@endif
</div>
<div class="card">
    @forelse($notifications as $item)
        <div class="notification-row {{ $item->is_read ? 'is-read' : '' }}">
            <div><b>{{ $item->text }}</b><small class="muted">{{ \Carbon\Carbon::parse($item->created_at)->format('d.m.Y H:i') }}</small></div>
            @if(!$item->is_read)
                <form method="post" action="{{ route('notifications.read',$item->id) }}">@csrf<button class="btn btn-light btn-sm">Прочитано</button></form>
            @else<span class="status">Прочитано</span>@endif
        </div>
    @empty<p class="muted">Уведомлений пока нет.</p>@endforelse
</div>
{{ $notifications->links() }}
@endsection
