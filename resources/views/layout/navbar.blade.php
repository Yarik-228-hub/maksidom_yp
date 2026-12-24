<header class="top">
    <div class="container top-in">
        <a class="logo" href="{{ route('home') }}"><span class="logo-ico">⌂</span><span>мастер<b>дом</b></span></a>
        <nav class="menu">
            <a class="{{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Главная</a>
            <a class="{{ request()->routeIs('services') ? 'active' : '' }}" href="{{ route('services') }}">Услуги</a>
            <a class="{{ request()->routeIs('executors*') ? 'active' : '' }}" href="{{ route('executors') }}">Исполнители</a>
            <a class="{{ request()->routeIs('how') ? 'active' : '' }}" href="{{ route('how') }}">Как это работает</a>
            <a class="{{ request()->routeIs('contacts') ? 'active' : '' }}" href="{{ route('contacts') }}">Контакты</a>
            @auth
                <a class="{{ request()->routeIs('tickets.*') ? 'active' : '' }}" href="{{ route('tickets.index') }}">Поддержка</a>
            @endauth
        </nav>
        <div class="top-actions">
            @auth
                @php
                    $unreadHeader = \Illuminate\Support\Facades\DB::table('notifications')->where('user_id', auth()->id())->where('is_read', false)->count();
                    $firstName = explode(' ', auth()->user()->fio)[0] ?? auth()->user()->fio;
                    $initialsHeader = collect(preg_split('/\s+/u', trim(auth()->user()->fio)))->take(2)->map(fn($part) => mb_substr($part,0,1))->join('');
                @endphp
                <a class="user-chip" href="{{ route('cabinet') }}">
                    <span class="avatar sm">{{ $initialsHeader }}</span>
                    <span class="user-name">{{ $firstName }}</span>
                    @if($unreadHeader)<span class="badge-count">{{ $unreadHeader }}</span>@endif
                </a>
                <form method="post" action="{{ route('logout') }}" class="inline">@csrf<button class="btn btn-light" type="submit">Выйти</button></form>
            @else
                <a class="btn btn-light" href="{{ route('login') }}">Войти</a>
                <a class="btn btn-green" href="{{ route('register') }}">Создать аккаунт</a>
            @endauth
        </div>
    </div>
</header>