<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CartController extends Controller
{
    public function index()
    {
        $items = $this->getCartItems();
        $selectedIds = $items->where('checked', true)->pluck('key')->values()->all();

        return view('storefront.cart', [
            'cartItems' => $items->values(),
            'selectedKeys' => $selectedIds,
        ]);
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1'],
        ]);

        $product = Product::findOrFail($data['product_id']);
        $qty = (int) ($data['quantity'] ?? 1);
        $variant = null;

        if (!empty($data['variant_id']) && Schema::hasTable('product_variants')) {
            $variant = ProductVariant::where('id', $data['variant_id'])
                ->where('product_id', $product->id)
                ->first();
        }

        $maxStock = $variant ? (int) $variant->quantity : (int) $product->quantity;
        if ($maxStock <= 0) {
            return response()->json(['message' => 'Sản phẩm hiện đã hết hàng.'], 422);
        }

        $qty = min($qty, $maxStock);
        $unitPrice = $variant && !is_null($variant->price) ? (float) $variant->price : (float) $product->price;

        if (Auth::check() && Schema::hasTable('carts') && Schema::hasTable('cart_items')) {
            $cart = DB::table('carts')->where('user_id', Auth::id())->first();
            if (!$cart) {
                $cartId = DB::table('carts')->insertGetId([
                    'user_id' => Auth::id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $cartId = $cart->id;
            }

            $existing = DB::table('cart_items')
                ->where('cart_id', $cartId)
                ->where('product_id', $product->id)
                ->first();

            if ($existing) {
                $newQty = min($maxStock, (int) $existing->quantity + $qty);
                DB::table('cart_items')
                    ->where('id', $existing->id)
                    ->update(['quantity' => $newQty]);
            } else {
                DB::table('cart_items')->insert([
                    'cart_id' => $cartId,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                ]);
            }

            $totalCount = (int) DB::table('cart_items')->where('cart_id', $cartId)->sum('quantity');
        } else {
            $sessionCart = session()->get('guest_cart', []);
            $key = 'p_' . $product->id . '_v_' . ($variant->id ?? 0);
            $currentQty = (int) ($sessionCart[$key]['qty'] ?? 0);
            $sessionCart[$key] = [
                'key' => $key,
                'product_id' => $product->id,
                'variant_id' => $variant->id ?? null,
                'name' => $product->name,
                'variant' => $variant ? ($variant->color . ' / ' . $variant->size) : 'Mặc định',
                'price' => $unitPrice,
                'image' => $product->image,
                'qty' => min($maxStock, $currentQty + $qty),
                'max_stock' => $maxStock,
                'checked' => true,
            ];
            session()->put('guest_cart', $sessionCart);
            $totalCount = collect($sessionCart)->sum('qty');
        }

        return response()->json([
            'message' => 'Đã thêm sản phẩm vào giỏ hàng.',
            'cart_count' => $totalCount,
        ]);
    }

    public function updateQty(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $items = $this->getCartItems()->keyBy('key');
        if (!$items->has($data['key'])) {
            return response()->json(['message' => 'Không tìm thấy sản phẩm trong giỏ.'], 404);
        }

        $target = $items->get($data['key']);
        $newQty = min((int) $target['max_stock'], (int) $data['quantity']);

        if (Auth::check() && Schema::hasTable('cart_items')) {
            DB::table('cart_items')
                ->where('id', $target['item_id'])
                ->update(['quantity' => $newQty]);
        } else {
            $sessionCart = session()->get('guest_cart', []);
            if (isset($sessionCart[$data['key']])) {
                $sessionCart[$data['key']]['qty'] = $newQty;
                session()->put('guest_cart', $sessionCart);
            }
        }

        $updatedItems = $this->getCartItems();
        return response()->json([
            'qty' => $newQty,
            'cart_count' => (int) $updatedItems->sum('qty'),
        ]);
    }

    public function remove(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string'],
        ]);

        $items = $this->getCartItems()->keyBy('key');
        if ($items->has($data['key'])) {
            $target = $items->get($data['key']);
            if (Auth::check() && Schema::hasTable('cart_items')) {
                DB::table('cart_items')->where('id', $target['item_id'])->delete();
            } else {
                $sessionCart = session()->get('guest_cart', []);
                unset($sessionCart[$data['key']]);
                session()->put('guest_cart', $sessionCart);
            }
        }

        $updatedItems = $this->getCartItems();
        return response()->json([
            'cart_count' => (int) $updatedItems->sum('qty'),
        ]);
    }

    public function prepareCheckout(Request $request)
    {
        $data = $request->validate([
            'selected_keys' => ['required', 'array', 'min:1'],
            'selected_keys.*' => ['string'],
            'promo_code' => ['nullable', 'string', 'max:50'],
        ]);

        session()->put('checkout_selection', [
            'keys' => array_values(array_unique($data['selected_keys'])),
            'promo_code' => strtoupper(trim((string) ($data['promo_code'] ?? ''))),
        ]);

        return response()->json(['redirect' => url('/checkout')]);
    }

    public function getCartItems()
    {
        if (Auth::check() && Schema::hasTable('carts') && Schema::hasTable('cart_items')) {
            $cart = DB::table('carts')->where('user_id', Auth::id())->first();
            if (!$cart) {
                return collect();
            }

            $rows = DB::table('cart_items')
                ->join('products', 'cart_items.product_id', '=', 'products.id')
                ->where('cart_items.cart_id', $cart->id)
                ->select(
                    'cart_items.id as item_id',
                    'cart_items.product_id',
                    'cart_items.quantity as qty',
                    'products.name',
                    'products.price',
                    'products.image',
                    'products.quantity as product_stock'
                )
                ->get();

            return $rows->map(function ($r) {
                $variant = Schema::hasTable('product_variants')
                    ? ProductVariant::where('product_id', $r->product_id)->first()
                    : null;

                $price = $variant && !is_null($variant->price) ? (float) $variant->price : (float) $r->price;
                $maxStock = $variant ? (int) $variant->quantity : (int) $r->product_stock;

                return [
                    'key' => 'ci_' . $r->item_id,
                    'item_id' => $r->item_id,
                    'id' => $r->product_id,
                    'product_id' => $r->product_id,
                    'variant_id' => $variant->id ?? null,
                    'name' => $r->name,
                    'variant' => $variant ? ($variant->color . ' / ' . $variant->size) : 'Mặc định',
                    'price' => $price,
                    'image' => $r->image,
                    'qty' => max(1, min((int) $r->qty, max(1, $maxStock))),
                    'max_stock' => max(0, $maxStock),
                    'checked' => true,
                ];
            });
        }

        return collect(array_values(session()->get('guest_cart', [])));
    }
}