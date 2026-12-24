<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function index()
    {
        $products = Product::where('quantity', '>', 0)->orderBy('created_at', 'desc')->take(6)->get();

        return view('welcome', compact('products'));
    }

    public function show($id){
        $product = Product::findOrFail($id);
        return view('product', compact('product'));
    }
}
