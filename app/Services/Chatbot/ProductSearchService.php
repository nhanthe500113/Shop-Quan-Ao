<?php

namespace App\Services\Chatbot;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;

class ProductSearchService
{
    /**
     * Lọc các sản phẩm theo tiêu chí và chỉ lấy dữ liệu thật từ DB.
     */
    public function search(string $question): array
    {
        $q = mb_strtolower(trim($question));
        $products = collect();
        $categories = collect();
        $newest = collect();
        $limit = 5; // Giới hạn số lượng sản phẩm trả về cho prompt
        $hasMenShirt = $this->containsAny($q, ['áo nam', 'áo thun', 'shirt', 't-shirt', 'áo thun nam', 'áo nam nào', 'áo nam']);
        $products = Product::all();
        $hasJacket = $this->containsAny($q, ['áo khoác', 'jacket', 'windbreaker', 'áo gió', 'coat']);
        $hasPolo = $this->containsAny($q, ['áo polo', 'polo']);
        $hasUnder500k = $this->containsAny($q, ['dưới 500', 'dưới 500.000', 'dưới 500000', 'under 500']);
        $hasNewest = $this->containsAny($q, ['sản phẩm mới nhất', 'mới nhất', 'latest', 'sản phẩm mới']);
        $hasTypes = $this->containsAny($q, ['có những loại', 'loại áo', 'các loại áo', 'các loại', 'loại áo nam', 'loại']);
        $hasCategoryCount = preg_match('/bao nhiêu\s+sản phẩm\s+trong\s+danh\s+mục\s+(.+)/u', $q) === 1;

        if ($hasNewest) { // Phần này đã có giới hạn
            $newest = $this->baseQuery()->orderByDesc('id')->limit(5)->get();
        }

        if ($hasPolo) {
            $products = $this->baseQuery()
                ->where(function ($builder) {
                    $builder
                        ->where('name', 'like', '%polo%')
                        ->orWhere('description', 'like', '%polo%');
                })
                ->limit($limit)->get();
        } elseif ($hasJacket) {
           
    $products = $this->baseQuery()
        ->where(function ($builder) {

            $builder
                ->whereRaw('LOWER(name) like ?', ['%khoac%'])
                ->orWhereRaw('LOWER(name) like ?', ['%khoác%'])
                ->orWhereRaw('LOWER(name) like ?', ['%jacket%'])
                ->orWhereRaw('LOWER(name) like ?', ['%coat%'])
                ->orWhereRaw('LOWER(description) like ?', ['%khoac%'])
                ->orWhereRaw('LOWER(description) like ?', ['%jacket%']);

        })
        ->limit($limit)
        ->get();

        } elseif ($hasMenShirt) {
            $products = $this->baseQuery()
                ->where(function ($builder) {

                    $builder
                        ->whereRaw('LOWER(name) like ?', ['%áo%'])
                        ->orWhereRaw('LOWER(description) like ?', ['%áo%']);

                })
                ->limit($limit)
                ->get();

        } elseif ($hasTypes || $q === 'áo nam') {
            $categories = Category::where('status', 'active')
                ->where(function ($c) {
                    $c->whereRaw('LOWER(name) like ?', ['%áo%'])
                        ->orWhereRaw('LOWER(name) like ?', ['%shirt%']);
                })
                ->get();

            $products = $this->baseQuery()
                ->whereHas('category', function ($c) {
                    $c->where(function ($cc) {
                        $cc->whereRaw('LOWER(name) like ?', ['%áo%'])
                            ->orWhereRaw('LOWER(name) like ?', ['%shirt%']);
                    });
                })
                ->limit($limit)->get(); // Áp dụng giới hạn ở đây
        }

        if ($hasUnder500k) {
            $products = ($products->isEmpty() ? $this->baseQuery()->get() : $products)
                ->where('price', '<', 500000)
                ->values();
        }

        if ($hasCategoryCount) {
            preg_match('/bao nhiêu\s+sản phẩm\s+trong\s+danh\s+mục\s+(.+)/u', $q, $m);
            $catName = trim($m[1] ?? '');

            if ($catName !== '') {
                $count = Product::query()
                    ->where('status', 'active')
                    ->whereHas('category', function ($query) use ($catName) {
                        $query->whereRaw('LOWER(name) like ?', ['%' . mb_strtolower($catName) . '%']); // SỬA LỖI: Thay $c bằng $query
                    })
                    ->count();

                return [
                    'type' => 'category_count',
                    'category_name' => $catName,
                    'count' => $count,
                ];
            }
        }

        if ($products->isEmpty() && $newest->isEmpty() && (!isset($count) || $count == 0)) {
            // fallback: tìm theo keyword trong name/description
            $products = $this->baseQuery()
                ->where(function ($builder) use ($q) {
                    $builder
                        ->whereRaw('LOWER(name) like ?', ['%' . $q . '%'])
                        ->orWhereRaw('LOWER(description) like ?', ['%' . $q . '%']);
                })
                ->limit($limit) // Sử dụng giới hạn tương tự cho tìm kiếm dự phòng
                ->get();
        }

        // Loại bỏ trùng lặp nếu có
        $products = $products->unique('id');
        $newest = $newest->unique('id');

        return [
            'type' => 'products',
            'products' => $this->formatProducts($products),
            'newest' => $this->formatProducts($newest),
            'category_meta' => $categories->isEmpty()
                ? null
                : $categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values()->all(),
        ];
    }

    private function baseQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return Product::query()->where('status', 'active');
    }

    private function formatProducts(Collection $products): array
    {
        return $products
            ->map(function (Product $p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'price' => (int) $p->price,
                    'image' => $p->image,
                    'url'=>route('product.show',$p->id),
                    'category_id' => $p->category_id,
                    'category_name' => optional($p->category)->name,
                    'full_description' => $p->description,
                    'description' => \Illuminate\Support\Str::limit($p->description, 150), // Rút gọn mô tả cho prompt
                    'stock' => $p->quantity,
                    
                    'status' => $p->status, // Giữ trạng thái để hoàn chỉnh, mặc dù không dùng trong prompt
                ];
            })
            ->values()
            ->all();
    }

    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $n) {
            if (mb_strpos($haystack, mb_strtolower($n)) !== false) {
                return true;
            }
        }
        return false;
    }
}
