@extends('admin._layout')
@section('title','Административная панель')
@section('admin-title','Статистика платформы')
@section('admin-content')
<form method="get" class="filter-bar">
    <label>Период<select name="period" onchange="this.form.submit()">
        @foreach($periods as $key=>$label)<option value="{{ $key }}" @selected($period===$key)>{{ $label }}</option>@endforeach
    </select></label>
</form>
<div class="grid grid-3">
    @foreach($cards as $label=>$value)<div class="card stat"><b>{{ $value }}</b><span class="muted">{{ $label }}</span></div>@endforeach
</div>
<div class="grid grid-2">
    <div class="card"><h2>Заявки по статусам</h2>
        @php($labels=['open'=>'Открыта','choosing'=>'Выбор исполнителя','in_progress'=>'В работе','review'=>'На проверке','completed'=>'Завершена','cancelled'=>'Отменена'])
        @php($max=max(1,$byStatus->max() ?? 0))
        @foreach($labels as $key=>$label)
            <div class="bar-row"><span class="bar-label">{{ $label }}</span><div class="bar-track"><div class="bar-fill" style="width:{{ (($byStatus[$key] ?? 0)/$max)*100 }}%"></div></div><b class="bar-value">{{ $byStatus[$key] ?? 0 }}</b></div>
        @endforeach
    </div>
    <div class="card"><h2>Популярные категории</h2><p class="muted">По числу завершённых заказов</p>
        @php($maxPopular=max(1,$popular->max('n') ?? 0))
        @forelse($popular as $category)
            <div class="bar-row"><span class="bar-label">{{ $category->name }}</span><div class="bar-track"><div class="bar-fill" style="width:{{ ($category->n/$maxPopular)*100 }}%"></div></div><b class="bar-value">{{ $category->n }}</b></div>
        @empty<p class="muted">Пока нет данных.</p>@endforelse
    </div>
</div>
@endsection
