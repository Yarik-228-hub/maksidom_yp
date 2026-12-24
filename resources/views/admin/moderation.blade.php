@extends('admin._layout')
@section('title','Модерация исполнителей')
@section('admin-title','Модерация исполнителей')
@section('admin-content')
<p class="muted">Проверяйте сведения исполнителя и меняйте статус его профиля.</p>
<div class="grid">
@forelse($executors as $ex)
    <div class="card">
        <div class="mod-head"><div><h3>{{ $ex->fio }}</h3><div class="meta"><span>{{ $ex->login }}</span><span>{{ $ex->city }}</span><span>{{ $ex->email }}</span><span>{{ $ex->phone }}</span></div></div>
            <span class="status status-{{ $ex->moderation_status }}">{{ ['draft'=>'Черновик','pending'=>'На модерации','approved'=>'Одобрен','rejected'=>'Отклонён','blocked'=>'Заблокирован'][$ex->moderation_status] ?? $ex->moderation_status }}</span>
        </div>
        <p>{{ $ex->description }}</p>
        @if($ex->moderation_comment)<p class="muted">Комментарий: {{ $ex->moderation_comment }}</p>@endif
        <form method="post" action="{{ route('admin.moderation.update',$ex->user_id) }}" class="mod-actions">
            @csrf
            <label>Комментарий<input type="text" name="moderation_comment" placeholder="Причина отклонения"></label>
            <button class="btn btn-green" name="status" value="approved">Одобрить</button>
            <button class="btn btn-light" name="status" value="rejected">Отклонить</button>
            <button class="btn btn-danger" name="status" value="blocked">Заблокировать</button>
        </form>
    </div>
@empty<div class="card empty">Профилей на модерации нет.</div>@endforelse
</div>
{{ $executors->links() }}
@endsection
