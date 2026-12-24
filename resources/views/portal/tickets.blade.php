@extends('layout.app')
@section('title','Поддержка')
@section('content')
<div class="ticket-page">
    <div class="page-head">
        <div><div class="eyebrow">Помощь</div><h1>Мои обращения</h1><p class="muted">Опишите вопрос — команда поддержки ответит в истории обращений.</p></div>
    </div>
    <div class="ticket-layout">
        <section class="card ticket-form-card">
            <h2>Новое обращение</h2>
            <form method="post" action="{{ route('tickets.store') }}" class="form-card">
                @csrf
                <div class="two-cols">
                    <label>Имя и фамилия<input value="{{ collect(preg_split('/\\s+/u', trim(auth()->user()->fio)))->take(2)->implode(' ') }}" readonly></label>
                    <label>Телефон<input value="{{ auth()->user()->phone }}" readonly></label>
                </div>
                <label>Электронная почта<input value="{{ auth()->user()->email }}" readonly></label>
                <label>Тема обращения<input name="subject" value="{{ old('subject') }}" required maxlength="150"></label>
                <label>Текст обращения<textarea name="description" rows="6" required>{{ old('description') }}</textarea></label>
                <label>Номер заявки (необязательно)<input type="number" name="request_id" min="1" value="{{ old('request_id') }}"></label>
                <button class="btn btn-green" type="submit">Отправить обращение</button>
            </form>
        </section>
        <section class="card ticket-history-card">
            <h2>История обращений</h2>
            @forelse($tickets as $ticket)
                <div class="ticket-history-row">
                    <a href="{{ route('tickets.show',$ticket->id) }}">{{ $ticket->subject }}</a>
                    <span class="status">{{ \\App\\Support\\Display::status($ticket->status) }}</span>
                </div>
            @empty
                <p class="muted">Обращений пока нет.</p>
            @endforelse
            {{ $tickets->links() }}
        </section>
    </div>
</div>
@endsection
