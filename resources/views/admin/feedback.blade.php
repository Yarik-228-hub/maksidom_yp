@extends('admin._layout')
@section('admin-content')<h1>Сообщения обратной связи</h1>@forelse($messages as $m)<div class="card"><div class="price-row"><b>{{ $m->subject }}</b><small>{{ $m->created_at }}</small></div><p>{{ $m->message }}</p><p class="muted">{{ $m->name }} · {{ $m->email }}</p></div>@empty<p class="muted">Сообщений пока нет.</p>@endforelse{{ $messages->links() }}@endsection
