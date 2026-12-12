<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SizeChart extends Model
{
    protected $table = 'size_charts';

    protected $fillable = [
        'category_id', 'gender', 'size',
        'height_min', 'height_max', 'weight_min', 'weight_max',
        'chest_cm', 'waist_cm', 'hip_cm', 'sort_order',
    ];

    /**
     * Tư vấn chọn size từ chiều cao (cm) và cân nặng (kg).
     *
     * @return array{size: string, exact: bool, alternative: ?string, note: string}|null
     */
    public static function recommend(string $gender, int $heightCm, int $weightKg, ?int $categoryId = null): ?array
    {
        $rows = static::query()
            ->whereIn('gender', [$gender, 'unisex'])
            ->where(function ($q) use ($categoryId) {
                $q->whereNull('category_id');
                if ($categoryId) {
                    $q->orWhere('category_id', $categoryId);
                }
            })
            ->orderBy('sort_order')
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        $scored = $rows->map(function (self $r) use ($heightCm, $weightKg) {
            // Khoảng cách (chuẩn hoá) từ số đo của khách tới khoảng của size; trong khoảng = 0.
            $hDist = self::distance($heightCm, $r->height_min, $r->height_max);
            $wDist = self::distance($weightKg, $r->weight_min, $r->weight_max);

            return [
                'row' => $r,
                'exact' => $hDist == 0 && $wDist == 0,
                'score' => $hDist + $wDist,
            ];
        })->sortBy([['score', 'asc'], ['row.sort_order', 'desc']])->values(); // cùng điểm -> ưu tiên size lớn hơn cho thoải mái

        $best = $scored[0];
        $second = $scored[1] ?? null;
        $alt = $second && ($second['score'] - $best['score']) <= 0.15 ? $second['row']->size : null;

        return [
            'size' => $best['row']->size,
            'exact' => $best['exact'],
            'alternative' => $alt,
            'note' => $best['exact']
                ? 'Số đo của bạn nằm trong khoảng của size này.'
                : 'Số đo của bạn nằm ngoài bảng size, đây là size gần nhất.',
        ];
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
