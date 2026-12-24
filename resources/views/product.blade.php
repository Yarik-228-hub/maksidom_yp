@extends('layout.app')
@section('title', $product->title)

@section('content')
    <div class="container mt-5">
        <!-- Кнопка "Назад" -->
        <a href="{{ route('catalog') }}" class="btn btn-outline-secondary mb-4">← Назад в каталог</a>

        <div class="row">
            <!-- Фото товара -->
            <div class="col-md-6 mb-4">
                <img src="{{ $product->image }}" class="img-fluid rounded shadow" alt="{{ $product->title }}">
            </div>

            <!-- Информация о товаре -->
            <div class="col-md-6">
                <h1 class="fw-bold mb-3">{{ $product->title }}</h1>
                <h3 class="text-success fw-bold mb-4">{{ number_format($product->price, 0, '', ' ') }} ₽</h3>

                <p class="lead">{{ $product->description }}</p>

                <h4 class="mt-4">Характеристики:</h4>
                <ul class="list-group mb-4">
                    <li class="list-group-item"><strong>Издатель:</strong> {{ $product->publisher }}</li>
                    <li class="list-group-item"><strong>Год выпуска:</strong> {{ $product->year }}</li>
                    <li class="list-group-item"><strong>Антагонист:</strong> {{ $product->antagonist }}</li>
                </ul>

                <!-- Кнопка добавления в корзину -->
                <button class="btn btn-primary btn-lg w-100">Добавить в корзину</button>
            </div>
        </div>
    </div>
@endsection
