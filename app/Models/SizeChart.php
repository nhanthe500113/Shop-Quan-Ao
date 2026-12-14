<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class SizeChart extends Model
{
    protected $table = 'size_charts';

    public const FITS = ['tight', 'regular', 'loose'];

    public const FIT_LABELS = [
        'tight' => 'ôm',
        'regular' => 'vừa vặn',
        'loose' => 'rộng',
    ];

    protected $fillable = [
        'category_id', 'gender', 'size',
        'height_min', 'height_max', 'weight_min', 'weight_max',
        'chest_cm', 'waist_cm', 'hip_cm', 'sort_order',
    ];

    /**
     * Bảng size áp dụng cho 1 giới tính, mỗi size một dòng, xếp từ nhỏ đến lớn.
     * Danh mục CÓ bảng riêng -> dùng đúng bảng riêng đó (thay thế hoàn toàn, không trộn với bảng chung);
     * ngược lại dùng bảng chung. Dòng đúng giới tính được ưu tiên hơn dòng unisex cùng size.
     */
    public static function chartFor(string $gender, ?int $categoryId = null): Collection
    {
        $rows = static::query()
            ->whereIn('gender', [$gender, 'unisex'])
            ->where(function ($q) use ($categoryId) {
                $q->whereNull('category_id');
                if ($categoryId) {
                    $q->orWhere('category_id', $categoryId);
                }
            })
            ->get();

        $custom = $categoryId ? $rows->where('category_id', $categoryId) : collect();
        $scoped = $custom->isNotEmpty() && $custom->contains('gender', $gender)
            ? $custom
            : $rows->whereNull('category_id');

        return $scoped
            ->sort(fn (self $a, self $b) => ($a->gender === $gender ? 0 : 1) <=> ($b->gender === $gender ? 0 : 1))
            ->unique('size')
            ->sortBy('sort_order')
            ->values();
    }

    /**
     * Tư vấn chọn size từ chiều cao (cm) và cân nặng (kg).
     *
     * $gender = male | female | unisex (unisex: thử cả bảng nam và bảng nữ, lấy bảng khớp số đo hơn)
     * $fit    = tight (thích mặc ôm: giảm 1 size) | regular | loose (thích mặc rộng: tăng 1 size)
     *
     * @return array{
     *   size: string, base_size: string, exact: bool, fit: string, gender: string,
     *   alternative: ?string, alternative_note: ?string, note: string, sizes: array<int,string>, row: array
     * }|null
     */
    public static function recommend(string $gender, int $heightCm, int $weightKg, ?int $categoryId = null, string $fit = 'regular'): ?array
    {
        $genders = $gender === 'unisex' ? ['male', 'female'] : [$gender];

        $evals = [];
        foreach ($genders as $g) {
            $evals[] = self::evaluate($g, self::chartFor($g, $categoryId), $heightCm, $weightKg);
        }

        return self::buildRecommendation($evals, $fit);
    }

    /**
     * Thử tính với một bảng size truyền vào (chưa lưu DB) - dùng ở trang quản trị để xem thử trước khi lưu.
     * Cùng thuật toán với recommend().
     *
     * @param Collection<int, self> $rows các dòng size (có thể là Model chưa lưu)
     */
    public static function recommendFromRows(string $gender, Collection $rows, int $heightCm, int $weightKg, string $fit = 'regular'): ?array
    {
        return self::buildRecommendation([self::evaluate($gender, $rows->sortBy('sort_order')->values(), $heightCm, $weightKg)], $fit);
    }

    /** @param array<int, array|null> $evals kết quả evaluate() của từng bảng ứng viên */
    private static function buildRecommendation(array $evals, string $fit): ?array
    {
        $fit = in_array($fit, self::FITS, true) ? $fit : 'regular';

        $best = null;
        foreach (array_filter($evals) as $eval) {
            if (!$best || $eval['best']['score'] < $best['best']['score']) {
                $best = $eval;
            }
        }

        if (!$best) {
            return null;
        }

        /** @var Collection<int, self> $rows */
        $rows = $best['rows'];
        $baseIdx = $best['best']['i'];

        $shift = ['tight' => -1, 'regular' => 0, 'loose' => 1][$fit];
        $idx = max(0, min($rows->count() - 1, $baseIdx + $shift));
        $row = $rows[$idx];
        $base = $rows[$baseIdx];

        // Size lân cận có độ khớp gần ngang size tốt nhất -> gợi ý làm phương án phụ
        $alt = null;
        $altNote = null;
        foreach ($best['scored'] as $s) {
            if ($s['i'] === $idx || abs($s['i'] - $baseIdx) !== 1) {
                continue;
            }
            if ($s['score'] - $best['best']['score'] <= 0.3 && ($alt === null || $s['score'] < $alt['score'])) {
                $alt = $s;
            }
        }
        if ($alt) {
            $altNote = $alt['i'] < $idx ? 'nếu bạn thích mặc ôm hơn' : 'nếu bạn thích mặc rộng hơn';
        }

        if ($idx !== $baseIdx) {
            $note = "Số đo của bạn hợp size {$base->size}; vì bạn thích mặc " . self::FIT_LABELS[$fit] . " nên gợi ý size {$row->size}.";
        } elseif ($best['best']['exact']) {
            $note = 'Số đo của bạn nằm trong khoảng của size này.';
        } else {
            $note = 'Số đo của bạn nằm ngoài bảng size, đây là size gần nhất.';
        }

        return [
            'size' => $row->size,
            'base_size' => $base->size,
            'exact' => $best['best']['exact'],
            'fit' => $fit,
            'gender' => $best['gender'],
            'alternative' => $alt ? $rows[$alt['i']]->size : null,
            'alternative_note' => $altNote,
            'note' => $note,
            'sizes' => $rows->pluck('size')->all(),
            'row' => $row->only(['id', 'size', 'gender', 'height_min', 'height_max', 'weight_min', 'weight_max', 'chest_cm', 'waist_cm', 'hip_cm']),
        ];
    }

    /** Chấm điểm từng size theo độ lệch (đã chuẩn hoá) giữa số đo và khoảng của size; trong khoảng = 0. */
    private static function evaluate(string $gender, Collection $rows, int $heightCm, int $weightKg): ?array
    {
        if ($rows->isEmpty()) {
            return null;
        }

        $scored = $rows->values()->map(function (self $r, int $i) use ($heightCm, $weightKg) {
            $hDist = self::distance($heightCm, $r->height_min, $r->height_max);
            $wDist = self::distance($weightKg, $r->weight_min, $r->weight_max);

            return [
                'i' => $i,
                'exact' => $hDist == 0 && $wDist == 0,
                'score' => $hDist + 1.5 * $wDist, // cân nặng ảnh hưởng độ vừa vặn nhiều hơn chiều cao
            ];
        });

        // Điểm bằng nhau (2 size cùng khớp) -> ưu tiên size lớn hơn cho thoải mái
        $best = $scored->sort(fn ($a, $b) => [$a['score'], -$a['i']] <=> [$b['score'], -$b['i']])->first();

        return ['gender' => $gender, 'rows' => $rows, 'scored' => $scored->all(), 'best' => $best];
    }

    private static function distance(int $value, ?int $min, ?int $max): float
    {
        if ($min === null || $max === null) {
            return 0.0;
        }
        $span = max(1, $max - $min);

        if ($value < $min) {
            return ($min - $value) / $span;
        }
        if ($value > $max) {
            return ($value - $max) / $span;
        }

        return 0.0;
    }
}
