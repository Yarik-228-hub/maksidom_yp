@extends('layout.app')
@section('title', 'О нас | Funny Comics Land')

@section('content')
    <div class="container mt-5">
        <!-- Логотип и девиз -->
        <div class="text-center mb-5">
            <h1 class="display-4 fw-bold">Funny Comics Land</h1>
            <p class="lead text-muted">Ваш проводник в мир комиксов!</p>
        </div>

        <h3 class="mb-4 text-center">Новинки компании</h3>

        <!-- Сетка карточек -->
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-5 g-4">
            @foreach($products as $product)
                <div class="col">
                    <div class="card h-100 shadow-sm border-0">
                        <!-- Вывод картинки -->
                        <img src="{{ $product->image }}" class="card-img-top" alt="{{ $product->title }}" style="height: 250px; object-fit: cover;">

                        <div class="card-body d-flex flex-column text-center">
                            <h6 class="card-title fw-bold">{{ $product->title }}</h6>
                            <p class="card-text text-success fw-bold mt-auto">{{ number_format($product->price, 0, '', ' ') }} ₽</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
