<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SizeChart;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tư vấn chọn size: gom toàn bộ logic dùng chung cho trang chi tiết sản phẩm và trang hồ sơ cá nhân.
 *  - Tính size từ số đo (SizeChart::recommend) rồi đối chiếu với màu/size THỰC TẾ còn hàng của sản phẩm.
 *  - Lưu hồ sơ số đo: vào bảng users (đã đăng nhập) hoặc session (khách vãng lai).
 */
class SizeAdvisor
{
    private const SESSION_KEY = 'user_body_profile';

    private static ?bool $hasProfileColumns = null;

    // ------------------------------------------------------------------ hồ sơ số đo

    /** @return array{gender: string, category_id: mixed, height: mixed, weight: mixed, fit: string} */
    public function profile(): array
    {
        $profile = ['gender' => 'male', 'category_id' => '', 'height' => '', 'weight' => '', 'fit' => 'regular'];

        foreach ((array) session(self::SESSION_KEY, []) as $key => $value) {
            if (array_key_exists($key, $profile) && $value !== null && $value !== '') {
                $profile[$key] = $value;
            }
        }

        if (Auth::check() && $this->hasProfileColumns()) {
            $u = DB::table('users')->where('id', Auth::id())->first(['height_cm', 'weight_kg', 'body_gender', 'body_fit']);
            if ($u && $u->height_cm && $u->weight_kg) {
                $profile['height'] = (int) $u->height_cm;
                $profile['weight'] = (int) $u->weight_kg;
                $profile['gender'] = $u->body_gender ?: $profile['gender'];
                $profile['fit'] = $u->body_fit ?: $profile['fit'];
            }
        }

        return $profile;
    }

    /**
     * Lưu số đo để dùng lại. $data: height, weight (bắt buộc); gender (male|female|unisex), fit, category_id (tuỳ chọn).
     * Chỉ ghi các trường được truyền vào (null = giữ nguyên giá trị cũ).
     */
    public function saveProfile(array $data): void
    {
        $current = $this->profile();

        $new = [
            'height' => (int) round((float) $data['height']),
            'weight' => (int) round((float) $data['weight']),
            'gender' => $data['gender'] ?? $current['gender'],
            'fit' => in_array($data['fit'] ?? null, SizeChart::FITS, true) ? $data['fit'] : $current['fit'],
            'category_id' => array_key_exists('category_id', $data) ? ($data['category_id'] ?? '') : $current['category_id'],
        ];

        session([self::SESSION_KEY => $new]);

        if (Auth::check() && $this->hasProfileColumns()) {
            $update = ['height_cm' => $new['height'], 'weight_kg' => $new['weight'], 'body_fit' => $new['fit']];
            if (in_array($new['gender'], ['male', 'female'], true)) {
                $update['body_gender'] = $new['gender'];
            }
            DB::table('users')->where('id', Auth::id())->update($update);
        }
    }

    private function hasProfileColumns(): bool
    {
        return self::$hasProfileColumns ??= Schema::hasColumn('users', 'height_cm');
    }

    // ------------------------------------------------------------------ cấu hình cho trang chi tiết sản phẩm

    /** Bảng size theo giới tính, dạng mảng để đổ ra giao diện. */
    public function charts(?int $categoryId = null): array
    {
        $out = [];
        foreach (['male', 'female'] as $gender) {
            $out[$gender] = SizeChart::chartFor($gender, $categoryId)->map(fn (SizeChart $r) => [
                'id' => $r->id,
                'size' => $r->size,
                'height_min' => $r->height_min,
                'height_max' => $r->height_max,
                'weight_min' => $r->weight_min,
                'weight_max' => $r->weight_max,
                'chest_cm' => $r->chest_cm,
                'waist_cm' => $r->waist_cm,
                'hip_cm' => $r->hip_cm,
            ])->values()->all();
        }

        return $out;
    }

    /**
     * Cấu hình truyền cho trang chi tiết. enabled = false với sản phẩm không có size quần áo (giày, thắt lưng, free size...)
     * để không hiện công cụ tư vấn vô nghĩa.
     */
    public function configFor(Product $product): array
    {
        $variants = $product->relationLoaded('variants') ? $product->variants : $product->variants()->get();
        $charts = $this->charts($product->category_id);

        $chartSizes = collect($charts)->flatten(1)->pluck('size')->map(fn ($s) => $this->norm($s))->unique();
        $productSizes = $variants->pluck('size')->map(fn ($s) => $this->norm($s))->unique();
        $enabled = $variants->isNotEmpty() && $productSizes->intersect($chartSizes)->isNotEmpty();

        $forced = in_array($product->gender, ['male', 'female'], true) ? $product->gender : null;
        $profile = $this->profile();

        return [
            'enabled' => $enabled,
            'gender' => $forced, // sản phẩm nam/nữ: dùng đúng bảng size theo phom của sản phẩm; unisex: khách tự chọn
            'charts' => $enabled ? $charts : ['male' => [], 'female' => []],
            'has_profile' => !empty($profile['height']) && !empty($profile['weight']),
            'profile' => [
                'gender' => $forced ?? (in_array($profile['gender'], ['male', 'female'], true) ? $profile['gender'] : 'male'),
                'height' => $profile['height'],
                'weight' => $profile['weight'],
                'fit' => $profile['fit'],
            ],
        ];
    }

    // ------------------------------------------------------------------ tư vấn theo sản phẩm

    /**
     * Tính size rồi đối chiếu với từng màu của sản phẩm: size nào còn hàng, nếu hết thì size gần nhất / màu khác còn size đó.
     *
     * @return array{recommendation: array, product: array}|null null nếu chưa có bảng size phù hợp
     */
    public function forProduct(Product $product, string $gender, int $heightCm, int $weightKg, string $fit = 'regular'): ?array
    {
        $gender = in_array($product->gender, ['male', 'female'], true)
            ? $product->gender
            : ($gender === 'female' ? 'female' : 'male');

        $rec = SizeChart::recommend($gender, $heightCm, $weightKg, $product->category_id, $fit);
        if (!$rec) {
            return null;
        }

        $variants = $product->relationLoaded('variants') ? $product->variants : $product->variants()->get();
        $order = array_map(fn ($s) => $this->norm($s), $rec['sizes']); // thứ tự size từ nhỏ đến lớn theo bảng size

        $colors = [];
        foreach ($variants->pluck('color')->unique()->values() as $color) {
            $colors[$color] = $this->mapColor($color, $variants, $rec['size'], $order, $fit);
        }

        $productSizes = $variants->pluck('size')->unique()
            ->filter(fn ($s) => in_array($this->norm($s), $order, true))
            ->sortBy(fn ($s) => array_search($this->norm($s), $order, true))
            ->values()->all();

        return [
            'recommendation' => $rec,
            'product' => [
                'gender' => $gender,
                'target_size' => $rec['size'],
                'sizes' => $productSizes,
                'colors' => $colors,
            ],
        ];
    }

    /** Kết quả gợi ý cho riêng 1 màu. */
    private function mapColor(string $color, Collection $variants, string $target, array $order, string $fit): array
    {
        $targetNorm = $this->norm($target);
        $targetIdx = array_search($targetNorm, $order, true);

        $ofColor = $variants->where('color', $color);
        $inStock = $ofColor->filter(fn ($v) => (int) $v->quantity > 0)->pluck('size')->unique()->values();

        if ($inStock->contains(fn ($s) => $this->norm($s) === $targetNorm)) {
            return ['size' => $target, 'available' => true, 'other_colors' => [], 'message' => "Size {$target} còn hàng ở màu {$color}."];
        }

        // Màu khác còn size mong muốn?
        $otherColors = $variants->filter(fn ($v) => $v->color !== $color && (int) $v->quantity > 0 && $this->norm($v->size) === $targetNorm)
            ->pluck('color')->unique()->values()->all();

        $offered = $variants->contains(fn ($v) => $this->norm($v->size) === $targetNorm);

        // Size còn hàng gần nhất (cùng màu); hai size cách đều thì ưu tiên size lớn (mặc ôm thì ưu tiên size nhỏ)
        $nearest = $inStock
            ->filter(fn ($s) => in_array($this->norm($s), $order, true))
            ->sort(function ($a, $b) use ($order, $targetIdx, $fit) {
                $ia = array_search($this->norm($a), $order, true);
                $ib = array_search($this->norm($b), $order, true);
                $ka = [abs($ia - $targetIdx), ($ia > $targetIdx) === ($fit !== 'tight') ? 0 : 1];
                $kb = [abs($ib - $targetIdx), ($ib > $targetIdx) === ($fit !== 'tight') ? 0 : 1];

                return $ka <=> $kb;
            })
            ->first();

        $message = $offered
            ? "Size {$target} tạm hết hàng ở màu {$color}."
            : "Sản phẩm này không có size {$target}.";
        if ($offered && $otherColors) {
            $message .= ' Còn ở màu: ' . implode(', ', $otherColors) . '.';
        }
        $message .= $nearest ? " Size gần nhất còn hàng: {$nearest}." : " Màu {$color} hiện đã hết hàng.";

        return ['size' => $nearest, 'available' => false, 'other_colors' => $otherColors, 'message' => $message];
    }

    private function norm(?string $size): string
    {
        return mb_strtoupper(trim((string) $size));
    }
}
