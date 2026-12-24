<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'title', 'description', 'image',
        'price', 'publisher', 'year', 'antagonist', 'quantity'
    ];
}
