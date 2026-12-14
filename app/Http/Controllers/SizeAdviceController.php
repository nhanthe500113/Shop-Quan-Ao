<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\SizeChart;
use App\Services\SizeAdvisor;
use Illuminate\Http\Request;

class SizeAdviceController extends Controller
{
    /**
     * POST|GET /api/size-advice
     *   gender (male|female|unisex), height (cm), weight (kg), fit (tight|regular|loose),
     *   category_id (tuỳ chọn), product_id + color (tuỳ chọn: đối chiếu với tồn kho của sản phẩm).
     * POST: lưu số đo vào hồ sơ (tài khoản hoặc session) trừ khi gửi save = false. GET: chỉ tính, không lưu.
     */
    public function recommend(Request $request, SizeAdvisor $advisor)
    {
        $data = $request->validate([
            'gender' => 'nullable|in:male,female,unisex',
            'height' => 'required|numeric|min:120|max:220',
            'weight' => 'required|numeric|min:30|max:160',
            'fit' => 'nullable|in:tight,regular,loose',
            'category_id' => 'nullable|integer|exists:categories,id',
            'product_id' => 'nullable|integer|exists:products,id',
        ], [
            'height.required' => 'Vui lòng nhập chiều cao (cm).',
            'height.numeric' => 'Chiều cao phải là số.',
            'height.min' => 'Chiều cao tối thiểu 120 cm.',
            'height.max' => 'Chiều cao tối đa 220 cm.',
            'weight.required' => 'Vui lòng nhập cân nặng (kg).',
            'weight.numeric' => 'Cân nặng phải là số.',
            'weight.min' => 'Cân nặng tối thiểu 30 kg.',
            'weight.max' => 'Cân nặng tối đa 160 kg.',
        ]);

        $height = (int) round((float) $data['height']);
        $weight = (int) round((float) $data['weight']);
        $profile = $advisor->profile();
        $gender = $data['gender'] ?? $profile['gender'];
        $fit = $data['fit'] ?? $profile['fit'];

        $savedGender = $data['gender'] ?? null;

        if (!empty($data['product_id'])) {
            $product = Product::with('variants')->where('status', 'active')->find($data['product_id']);
            if (!$product) {
                return response()->json(['success' => false, 'message' => 'Sản phẩm không tồn tại hoặc đã ngừng bán.'], 404);
            }

            $result = $advisor->forProduct($product, $gender, $height, $weight, $fit);
            $categoryId = $product->category_id;

            // Sản phẩm nam/nữ dùng bảng size theo phom sản phẩm -> không coi đó là giới tính của khách
            if (in_array($product->gender, ['male', 'female'], true)) {
                $savedGender = null;
            }
        } else {
            $categoryId = $data['category_id'] ?? null;
            $rec = SizeChart::recommend($gender, $height, $weight, $categoryId ? (int) $categoryId : null, $fit);
            $result = $rec ? ['recommendation' => $rec, 'product' => null] : null;
        }

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'Chưa có bảng size phù hợp cho sản phẩm này, bạn vui lòng liên hệ cửa hàng để được tư vấn.',
            ], 404);
        }

        if ($request->isMethod('post') && $request->boolean('save', true)) {
            // gender = null -> giữ nguyên giới tính đã lưu trước đó
            $advisor->saveProfile([
                'height' => $height,
                'weight' => $weight,
                'gender' => $savedGender,
                'fit' => $fit,
            ]);
        }

        return response()->json([
            'success' => true,
            'chart' => SizeChart::chartFor($result['recommendation']['gender'], $categoryId ? (int) $categoryId : null)->map->only([
                'id', 'size', 'height_min', 'height_max', 'weight_min', 'weight_max', 'chest_cm', 'waist_cm', 'hip_cm',
            ])->values()->all(),
        ] + $result);
    }
}
