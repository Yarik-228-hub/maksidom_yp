@extends('admin._layout')
@section('title','Модерация услуг и портфолио')
@section('admin-title','Модерация услуг и портфолио')
@section('admin-content')
<p class="muted">Новые и изменённые материалы исполнителей становятся публичными только после одобрения.</p>
<section class="card">
<h2>Услуги на проверке</h2>
@forelse($services as $item)
<div class="price-row"><div><b>{{ $item->service_name }}</b><p>{{ $item->fio }} · от {{ number_format($item->min_price,0,'',' ') }} ₽ / {{ $item->unit }}</p><p class="muted">{{ $item->description }}</p>@if($item->photo)<img class="stage-photo" src="{{ asset('storage/'.$item->photo) }}" alt="Фото услуги">@endif</div>
<form method="post" action="{{ route('admin.content-moderation.update',['service',$item->id]) }}" class="form-card">@csrf<label>Причина отклонения<textarea name="moderation_comment" maxlength="500"></textarea></label><button class="btn btn-green" name="status" value="approved">Одобрить</button><button class="btn btn-danger" name="status" value="rejected">Отклонить</button></form></div>
@empty<p class="muted">Услуг на проверке нет.</p>@endforelse
{{ $services->links() }}
</section>
<section class="card">
<h2>Работы портфолио на проверке</h2>
@forelse($portfolio as $item)
<div class="price-row"><div><b>{{ $item->title }}</b><p class="muted">{{ $item->fio }}</p>@if($item->photo)<img class="stage-photo" src="{{ asset('storage/'.$item->photo) }}" alt="Работа портфолио">@endif</div>
<form method="post" action="{{ route('admin.content-moderation.update',['portfolio',$item->id]) }}" class="form-card">@csrf<label>Причина отклонения<textarea name="moderation_comment" maxlength="500"></textarea></label><button class="btn btn-green" name="status" value="approved">Одобрить</button><button class="btn btn-danger" name="status" value="rejected">Отклонить</button></form></div>
@empty<p class="muted">Работ на проверке нет.</p>@endforelse
{{ $portfolio->links() }}
</section>
@endsection
