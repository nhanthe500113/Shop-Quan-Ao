<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Promotion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Quản lý sản phẩm: thông tin chung + ma trận biến thể (màu / size / tồn kho) lưu ở bảng product_variants.
 * Tồn kho tổng của sản phẩm (products.quantity) luôn tự tính bằng tổng các biến thể.
 * Ảnh lưu vào public/images/products/, trong DB chỉ lưu TÊN FILE.
 */
class AdminProductController extends Controller
{
    /** Từ ngưỡng này trở xuống được coi là "sắp hết hàng". */
    public const LOW_STOCK = 10;

    private const IMAGE_DIR = 'images/products';

    public function index(Request $request)
    {
        $products = Product::with(['category', 'brand', 'promotion', 'variants'])
            ->withCount('orderItems')
            ->orderByDesc('id')
            ->get();

        return view('admin.products', [
            'productData' => $products->map(fn (Product $p) => $this->present($p))->values()->all(),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'brands' => Brand::orderBy('name')->get(['id', 'name']),
            'promotions' => Promotion::orderByDesc('id')->get()->map(fn (Promotion $p) => [
                'id' => $p->id,
                'label' => $p->name . ' (-' . $p->discount_percent . '%)',
                'state' => $p->state,
            ])->values()->all(),
            'lowStock' => self::LOW_STOCK,
            'initialStock' => $request->query('stock') === 'low' ? 'low' : 'all',
        ]);
    }

    public function store(Request $request)
    {
        $product = $this->save($request, new Product());

        return response()->json([
            'success' => true,
            'message' => 'Sản phẩm đã được đăng bán thành công!',
            'product' => $this->presentFresh($product),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $product = $this->save($request, Product::findOrFail($id));

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật sản phẩm thành công!',
            'product' => $this->presentFresh($product),
        ]);
    }

    public function destroy(int $id)
    {
        $product = Product::withCount('orderItems')->findOrFail($id);
        $image = $product->image;
        $hadOrders = (int) $product->order_items_count > 0;

        // Biến thể, giỏ hàng, yêu thích, bộ sưu tập tự xoá theo (khoá ngoại CASCADE);
        // dòng đơn hàng giữ nguyên (đã lưu sẵn tên/màu/size) nên lịch sử mua hàng không mất.
        DB::transaction(fn () => $product->delete());
        $this->deleteImageIfUnused($image);

        return response()->json([
            'success' => true,
            'message' => $hadOrders
                ? 'Đã xoá sản phẩm. Lịch sử các đơn hàng đã mua sản phẩm này vẫn được giữ lại.'
                : 'Đã xóa sản phẩm khỏi hệ thống!',
        ]);
    }

    // ------------------------------------------------------------------ lưu sản phẩm

    private function save(Request $request, Product $product): Product
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($product->id)],
            'category_id' => 'required|integer|exists:categories,id',
            'brand_id' => 'nullable|integer|exists:brands,id',
            'promotion_id' => 'nullable|integer|exists:promotions,id',
            'gender' => 'required|in:male,female,unisex',
            'price' => 'required|numeric|min:0|max:999999999',
            'status' => 'required|in:active,inactive',
            'description' => 'nullable|string|max:5000',
            'meta_description' => 'nullable|string|max:320',
            'quantity' => 'nullable|integer|min:0',
            'variants' => 'nullable|string',
            'image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'name.required' => 'Vui lòng nhập tên sản phẩm.',
            'sku.required' => 'Vui lòng nhập mã SKU.',
            'sku.unique' => 'Mã SKU này đã tồn tại, vui lòng chọn mã khác.',
            'category_id.required' => 'Vui lòng chọn danh mục.',
            'category_id.exists' => 'Danh mục không tồn tại.',
            'price.required' => 'Vui lòng nhập giá bán.',
            'price.numeric' => 'Giá bán phải là số.',
            'image_file.image' => 'File tải lên phải là hình ảnh.',
            'image_file.mimes' => 'Ảnh chỉ hỗ trợ định dạng JPG, PNG hoặc WEBP.',
            'image_file.max' => 'Ảnh không được vượt quá 2MB.',
        ]);

        $variants = $this->parseVariants($data['variants'] ?? null);
        $oldImage = $product->image;
        $newImage = $request->hasFile('image_file') ? $this->storeImage($request->file('image_file'), $data['name']) : null;

        try {
            DB::transaction(function () use ($product, $data, $variants, $newImage) {
                $product->fill([
                    'name' => $data['name'],
                    'sku' => $data['sku'],
                    'category_id' => $data['category_id'],
                    'brand_id' => $data['brand_id'] ?? null,
                    'promotion_id' => $data['promotion_id'] ?? null,
                    'gender' => $data['gender'],
                    'price' => $data['price'],
                    'status' => $data['status'],
                    'description' => $data['description'] ?? '',
                    'meta_description' => $data['meta_description'] ?? null,
                    'image' => $newImage ?? $product->image,
                ]);
                if (!$product->exists) {
                    $product->quantity = 0;
                }
                $product->save();

                $this->syncVariants($product, $variants, (int) ($data['quantity'] ?? 0));
            });
        } catch (UniqueConstraintViolationException $e) {
            $this->deleteImageIfUnused($newImage);
            throw ValidationException::withMessages(['variants' => 'Có biến thể bị trùng màu + size (hệ thống không phân biệt hoa/thường và dấu).']);
        } catch (\Throwable $e) {
            $this->deleteImageIfUnused($newImage);
            throw $e;
        }

        if ($newImage && $oldImage && $oldImage !== $newImage) {
            $this->deleteImageIfUnused($oldImage, $product->id);
        }

        return $product;
    }

    /** Đọc + kiểm tra danh sách biến thể JSON do form gửi lên. */
    private function parseVariants(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }

        $rows = json_decode($json, true);
        if (!is_array($rows)) {
            throw ValidationException::withMessages(['variants' => 'Dữ liệu biến thể không hợp lệ.']);
        }

        $out = [];
        $seen = [];
        foreach (array_values($rows) as $i => $r) {
            $line = $i + 1;
            $color = trim((string) ($r['color'] ?? ''));
            $size = trim((string) ($r['size'] ?? ''));
            $stock = $r['stock'] ?? 0;
            $price = $r['price'] ?? null;

            if ($color === '' || $size === '') {
                throw ValidationException::withMessages(['variants' => "Biến thể dòng {$line}: vui lòng nhập đủ màu và size."]);
            }
            if (mb_strlen($color) > 60 || mb_strlen($size) > 30) {
                throw ValidationException::withMessages(['variants' => "Biến thể dòng {$line}: màu tối đa 60 ký tự, size tối đa 30 ký tự."]);
            }
            if (!is_numeric($stock) || (int) $stock != $stock || (int) $stock < 0) {
                throw ValidationException::withMessages(['variants' => "Biến thể {$color} / {$size}: tồn kho phải là số nguyên không âm."]);
            }
            if ($price !== null && $price !== '' && (!is_numeric($price) || (float) $price < 0)) {
                throw ValidationException::withMessages(['variants' => "Biến thể {$color} / {$size}: giá riêng không hợp lệ."]);
            }

            $key = mb_strtolower($color) . '|' . mb_strtolower($size);
            if (isset($seen[$key])) {
                throw ValidationException::withMessages(['variants' => "Biến thể «{$color} / {$size}» bị khai báo trùng."]);
            }
            $seen[$key] = true;

            $out[] = [
                'id' => !empty($r['id']) ? (int) $r['id'] : null,
                'color' => $color,
                'size' => $size,
                'quantity' => (int) $stock,
                'price' => ($price === null || $price === '') ? null : (float) $price,
            ];
        }

        return $out;
    }

    /** Đồng bộ biến thể: sửa cái đã có, thêm cái mới, xoá cái không còn; sau đó tự tính tồn kho tổng. */
    private function syncVariants(Product $product, array $incoming, int $fallbackQuantity): void
    {
        $existing = $product->variants()->get();
        $keep = [];

        foreach ($incoming as $row) {
            $variant = $row['id'] ? $existing->firstWhere('id', $row['id']) : null;

            // Form cũ không gửi id: ghép theo màu + size để không tạo dòng trùng
            $variant ??= $existing->first(fn ($v) => !in_array($v->id, $keep, true)
                && mb_strtolower($v->color) === mb_strtolower($row['color'])
                && mb_strtolower($v->size) === mb_strtolower($row['size']));

            $attrs = [
                'color' => $row['color'],
                'size' => $row['size'],
                'price' => $row['price'],
                'quantity' => $row['quantity'],
            ];

            if ($variant) {
                $variant->update($attrs);
            } else {
                $variant = $product->variants()->create($attrs + ['sku' => $this->variantSku($product, $row['color'], $row['size'])]);
            }

            $keep[] = $variant->id;
        }

        $product->variants()->whereNotIn('id', $keep)->delete();

        if ($incoming) {
            $product->syncStockFromVariants();
        } else {
            $product->forceFill(['quantity' => $fallbackQuantity])->save();
        }
    }

    private function variantSku(Product $product, string $color, string $size): string
    {
        $base = Str::limit(strtoupper($product->sku . '-' . Str::slug($color) . '-' . Str::slug($size)), 70, '');
        $sku = $base;
        $i = 2;
        while (\App\Models\ProductVariant::where('sku', $sku)->exists()) {
            $sku = $base . '-' . $i++;
        }

        return $sku;
    }

    // ------------------------------------------------------------------ ảnh

    private function storeImage(UploadedFile $file, string $productName): string
    {
        $dir = public_path(self::IMAGE_DIR);
        File::ensureDirectoryExists($dir);

        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $filename = (Str::slug($productName) ?: 'san-pham') . '-' . substr(md5(uniqid('', true)), 0, 8) . '.' . $ext;
        $file->move($dir, $filename);

        return $filename;
    }

    /** Chỉ xoá file ảnh khi không còn sản phẩm / bộ sưu tập / ảnh phụ nào dùng chung. */
    private function deleteImageIfUnused(?string $image, ?int $exceptProductId = null): void
    {
        if (!$image || Str::startsWith($image, ['http://', 'https://'])) {
            return;
        }

        $legacyUpload = Str::startsWith($image, '/uploads/');
        if (Str::startsWith($image, '/') && !$legacyUpload) {
            return; // đường dẫn tĩnh khác (vd. /images/default-product.png): không xoá
        }

        $used = Product::where('image', $image)
                ->when($exceptProductId, fn ($q) => $q->where('id', '<>', $exceptProductId))
                ->exists()
            || Collection::where('image', $image)->exists()
            || ProductImage::where('image', $image)->exists();

        if ($used) {
            return;
        }

        $path = $legacyUpload
            ? public_path('uploads/' . basename($image))
            : public_path(self::IMAGE_DIR . '/' . basename($image));

        File::delete($path);
    }

    // ------------------------------------------------------------------ dữ liệu cho giao diện

    private function presentFresh(Product $product): array
    {
        return $this->present($product->fresh(['category', 'brand', 'promotion', 'variants'])->loadCount('orderItems'));
    }

    private function present(Product $p): array
    {
        $stock = (int) $p->quantity;
        $state = $stock <= 0 ? 'danger' : ($stock <= self::LOW_STOCK ? 'warning' : 'ok');
        $promo = $p->promotion;

        return [
            'id' => $p->id,
            'sku' => $p->sku,
            'name' => $p->name,
            'slug' => $p->slug,
            'description' => $p->description ?? '',
            'meta_description' => $p->meta_description ?? '',
            'category_id' => $p->category_id,
            'category' => $p->category->name ?? 'Chưa phân loại',
            'brand_id' => $p->brand_id,
            'brand' => $p->brand->name ?? '',
            'gender' => $p->gender,
            'promotion_id' => $p->promotion_id,
            'promotion' => $promo ? ($promo->name . ' (-' . $promo->discount_percent . '%)') : null,
            'promotion_state' => $promo?->state,
            'raw_price' => (float) $p->price,
            'price' => number_format((float) $p->price, 0, ',', '.') . 'đ',
            'sale_price' => $p->currentPromotion() ? number_format($p->salePrice(), 0, ',', '.') . 'đ' : null,
            'total_stock' => $stock,
            'status' => $p->status,
            'stock_state' => $state,
            'alert' => $stock <= 0 ? 'Cháy hàng' : ($stock <= self::LOW_STOCK ? 'Sắp hết hàng' : 'Sẵn sàng'),
            'img' => $p->image_url,
            'orders_count' => (int) ($p->order_items_count ?? 0),
            'has_variants' => $p->variants->isNotEmpty(),
            'matrix' => $p->variants->map(fn ($v) => [
                'id' => $v->id,
                'color' => $v->color,
                'size' => $v->size,
                'stock' => (int) $v->quantity,
                'price' => $v->price !== null ? (float) $v->price : '',
            ])->values()->all(),
        ];
    }
}
