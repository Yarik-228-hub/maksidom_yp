<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Product;

// Обновляем картинки на красивые заглушки с названиями комиксов
$products = Product::all();
$i = 1;
foreach ($products as $product) {
    // Генерируем ссылку на картинку через сервис placeholder
    $product->image = "https://placehold.co/600x800/222/FFF?text=" . urlencode($product->title);
    $product->save();
}

echo "Картинки обновлены!\n";
