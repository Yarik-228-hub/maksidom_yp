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
            @if(!$item->is_read)
                <form method="post" action="{{ route('notifications.read',$item->id) }}">@csrf
                    <button type="submit" class="notification-open" style="border:0;background:transparent;padding:0;text-align:left;cursor:pointer;width:100%">
                        <b>{{ $item->text }}</b><small class="muted">{{ \\Carbon\\Carbon::parse($item->created_at)->format('d.m.Y H:i') }}</small>
                        <span class="status">Открыть и отметить прочитанным</span>
                    </button>
                </form>
            @else<div><b>{{ $item->text }}</b><small class="muted">{{ \\Carbon\\Carbon::parse($item->created_at)->format('d.m.Y H:i') }}</small><span class="status">Прочитано</span></div>@endif
        </div>
    @empty<p class="muted">Уведомлений пока нет.</p>@endforelse
</div>
{{ $notifications->links() }}
@endsection
