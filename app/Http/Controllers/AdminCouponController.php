<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Quản lý mã giảm giá (bảng coupons). Khách nhập mã ở trang thanh toán; việc kiểm tra mã nằm ở Coupon::evaluate().
 */
class AdminCouponController extends Controller
{
    public function store(Request $request)
    {
        $coupon = Coupon::create($this->validated($request));

        return response()->json([
            'success' => true,
            'message' => "Đã tạo mã giảm giá {$coupon->code}.",
            'coupon' => self::present($coupon),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->update($this->validated($request, $coupon));

        return response()->json([
            'success' => true,
            'message' => "Đã cập nhật mã {$coupon->code}.",
            'coupon' => self::present($coupon->fresh()),
        ]);
    }

    public function destroy(int $id)
    {
        $coupon = Coupon::findOrFail($id);
        $code = $coupon->code;
        $coupon->delete(); // các đơn cũ vẫn giữ nguyên mã đã dùng (lưu dạng chữ trong orders.coupon_code)

        return response()->json(['success' => true, 'message' => "Đã xoá mã {$code}."]);
    }

    private function validated(Request $request, ?Coupon $coupon = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'regex:/^[A-Z0-9_-]{3,50}$/', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'description' => 'nullable|string|max:255',
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => 'required|numeric|gt:0|max:999999999',
            'max_discount' => 'nullable|numeric|min:0|max:999999999',
            'min_order_amount' => 'nullable|numeric|min:0|max:999999999',
            'usage_limit' => 'nullable|integer|min:1',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:active,inactive',
        ], [
            'code.required' => 'Vui lòng nhập mã giảm giá.',
            'code.regex' => 'Mã chỉ gồm chữ HOA không dấu, số, gạch ngang hoặc gạch dưới (3-50 ký tự).',
            'code.unique' => 'Mã giảm giá này đã tồn tại.',
            'discount_value.required' => 'Vui lòng nhập mức giảm.',
            'discount_value.gt' => 'Mức giảm phải lớn hơn 0.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.',
        ]);

        if ($data['discount_type'] === 'percent' && (float) $data['discount_value'] > 100) {
            throw ValidationException::withMessages(['discount_value' => 'Giảm theo % không được vượt quá 100.']);
        }
        if ($coupon && isset($data['usage_limit']) && (int) $data['usage_limit'] < $coupon->used_count) {
            throw ValidationException::withMessages(['usage_limit' => "Mã đã được dùng {$coupon->used_count} lượt, giới hạn không thể nhỏ hơn số lượt đã dùng."]);
        }

        // Trần giảm chỉ có ý nghĩa với giảm theo %
        if ($data['discount_type'] !== 'percent') {
            $data['max_discount'] = null;
        }
        $data['min_order_amount'] = $data['min_order_amount'] ?? 0;

        return $data;
    }

    /** Dữ liệu 1 mã cho giao diện. */
    public static function present(Coupon $c): array
    {
        $money = fn ($v) => number_format((float) $v, 0, ',', '.') . 'đ';
        $value = $c->discount_type === 'percent'
            ? rtrim(rtrim(number_format($c->discount_value, 2, '.', ''), '0'), '.') . '%'
            : $money($c->discount_value);

        return [
            'id' => $c->id,
            'code' => $c->code,
            'description' => $c->description ?? '',
            'discount_type' => $c->discount_type,
            'discount_value' => (float) $c->discount_value,
            'max_discount' => $c->max_discount,
            'min_order_amount' => (float) $c->min_order_amount,
            'usage_limit' => $c->usage_limit,
            'used_count' => (int) $c->used_count,
            'start_date' => $c->start_date?->format('Y-m-d\TH:i'),
            'end_date' => $c->end_date?->format('Y-m-d\TH:i'),
            'status' => $c->status,
            'state' => $c->state,
            'value_text' => 'Giảm ' . $value . ($c->discount_type === 'percent' && $c->max_discount ? ' (tối đa ' . $money($c->max_discount) . ')' : ''),
            'condition_text' => $c->min_order_amount > 0 ? 'Đơn từ ' . $money($c->min_order_amount) : 'Mọi đơn hàng',
            'usage_text' => $c->used_count . ' / ' . ($c->usage_limit ?? '∞') . ' lượt',
            'period_text' => ($c->start_date ? $c->start_date->format('d/m/Y H:i') : 'Ngay lập tức') . ' → ' . ($c->end_date ? $c->end_date->format('d/m/Y H:i') : 'Không giới hạn'),
        ];
    }
}
