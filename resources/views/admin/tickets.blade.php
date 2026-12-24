@extends('admin._layout')
@section('admin-content')<h1>Обращения</h1>@foreach($tickets as $t)<div class="card price-row"><div><a href="{{ route('admin.tickets.show',$t->id) }}"><b>#{{ $t->id }} · {{ $t->subject }}</b></a><p class="muted">{{ $t->fio }} · {{ $t->created_at }}</p></div><span class="status">{{ $t->status }}</span></div>@endforeach{{ $tickets->links() }}@endsection
