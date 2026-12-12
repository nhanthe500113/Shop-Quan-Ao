<?php

namespace App\Http\Controllers;

use App\Models\SizeChart;
use Illuminate\Http\Request;

class SizeAdviceController extends Controller
{
    /**
     * GET /api/size-advice?gender=male&height=168&weight=60[&category_id=1]
     * Chức năng đặc trưng: tư vấn chọn size theo chiều cao / cân nặng.
     */
    public function recommend(Request $request)
    {
        $data = $request->validate([
            'gender' => ['required', 'in:male,female'],
            'height' => ['required', 'integer', 'between:120,220'], // cm
            'weight' => ['required', 'integer', 'between:25,200'],  // kg
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $recommendation = SizeChart::recommend(
            $data['gender'],
            (int) $data['height'],
            (int) $data['weight'],
            isset($data['category_id']) ? (int) $data['category_id'] : null
        );

        $chart = SizeChart::whereIn('gender', [$data['gender'], 'unisex'])
            ->orderBy('sort_order')
            ->get(['size', 'height_min', 'height_max', 'weight_min', 'weight_max', 'chest_cm', 'waist_cm', 'hip_cm']);

        return response()->json([
            'recommendation' => $recommendation,
            'chart' => $chart,
        ]);
    }
}
