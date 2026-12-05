<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;

class CheckoutController extends Controller
{
    public function show(Request $request)
    {
        $product = Product::findOrFail(
            $request->product_id
        );

        return view(
            'fastbuycheckout',
            compact('product')
        );
    }
}