@extends('layout.app')
@section('title',$ticket->subject)
@section('content')
<div class="ticket-conversation">
    <div class="breadcrumbs"><a href="{{ route('tickets.index') }}">Мои обращения</a> / Обращение №{{ $ticket->id }}</div>
    <div class="page-head ticket-conversation-head">
        <div><div class="eyebrow">Обращение №{{ $ticket->id }}</div><h1>{{ $ticket->subject }}</h1></div>
        <span class="status">{{ \\App\\Support\\Display::status($ticket->status) }}</span>
    </div>
    <section class="card ticket-messages">
        @foreach($messages as $m)
            <article class="ticket-message">
                <div class="ticket-message-head">
                    <b>{{ collect(preg_split('/\\s+/u', trim($m->fio)))->take(2)->implode(' ') }}</b>
                    <small class="muted">{{ \\Carbon\\Carbon::parse($m->created_at)->format('d.m.Y H:i') }}</small>
                </div>
                <p>{{ $m->message }}</p>
            </article>
        @endforeach
    </section>
    @if($ticket->status!=='closed')
        <form class="card form-card ticket-reply-form" method="post" action="{{ route('tickets.reply',$ticket->id) }}">
            @csrf
            <h2>Ответить поддержке</h2>
            <label>Ваше сообщение<textarea name="message" rows="5" required></textarea></label>
            <button class="btn btn-green">Отправить ответ</button>
        </form>
    @endif
</div>
@endsection
