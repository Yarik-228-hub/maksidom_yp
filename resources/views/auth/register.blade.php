@extends('layout.app')
@section('title','Регистрация')
@section('content')
<div class="breadcrumbs"><a href="{{ route('home') }}">Главная</a> / Регистрация</div>
<div class="auth-wrap">
    <form class="card form-card auth-card" method="post" action="{{ route('register.post') }}">
        @csrf
        <div class="eyebrow">Создайте аккаунт</div><h1>Регистрация</h1>
        <p class="muted">Выберите тип аккаунта и заполните данные.</p>
        <div class="role-picker">
            <label class="check"><input type="radio" name="role" value="customer" @checked(old('role','customer')==='customer')> <span>Заказчик</span></label>
            <label class="check"><input type="radio" name="role" value="executor" @checked(old('role')==='executor')> <span>Исполнитель</span></label>
        </div>
        <label>ФИО *<input type="text" name="fio" value="{{ old('fio') }}" required></label>
        <div class="two-cols">
            <label>Логин *<input type="text" name="login" value="{{ old('login') }}" required></label>
            <label>Телефон *<input type="text" name="phone" value="{{ old('phone') }}" placeholder="79001234567" required></label>
        </div>
        <label>Электронная почта *<input type="email" name="email" value="{{ old('email') }}" required></label>
        <div class="two-cols">
            <label>Пароль *<input type="password" name="password" required></label>
            <label>Повторите пароль *<input type="password" name="password_confirmation" required></label>
        </div>
        <div id="executor-fields" class="{{ old('role')==='executor' ? '' : 'hidden' }}">
            <h3>Данные исполнителя</h3>
            <label>Название организации<input type="text" name="organization" value="{{ old('organization') }}"></label>
            <div class="two-cols">
                <label>Город *<input type="text" name="city" value="{{ old('city') }}"></label>
                <label>Основная категория
                    <select name="main_category_id"><option value="">Не выбрана</option>
                        @foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('main_category_id')==$category->id)>{{ $category->name }}</option>@endforeach
                    </select>
                </label>
            </div>
        </div>
        <label class="check"><input type="checkbox" name="rules" value="1" required @checked(old('rules'))> <span>Согласен с правилами использования платформы</span></label>
        <button class="btn btn-green btn-block" type="submit">Зарегистрироваться</button>
        <p class="muted center">Уже есть аккаунт? <a class="link-green" href="{{ route('login') }}">Войти</a></p>
    </form>
</div>
@endsection
@push('scripts')
<script>
document.querySelectorAll('input[name="role"]').forEach(radio=>{
    radio.addEventListener('change',()=>{
        document.getElementById('executor-fields').classList.toggle('hidden',radio.value!=='executor'||!radio.checked);
    });
});
</script>
@endpush
