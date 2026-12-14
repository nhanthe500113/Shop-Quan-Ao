<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminBrandController extends Controller
{
    public function index()
    {
        $brands = Brand::withCount('products')->orderBy('name')->get();

        return view('admin.brands', compact('brands'));
    }

    public function store(Request $request)
    {
        $brand = Brand::create($this->validated($request));

        return response()->json([
            'success' => true,
            'message' => "Đã thêm thương hiệu {$brand->name}.",
            'brand' => $this->present($brand),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $brand = Brand::findOrFail($id);
        $brand->update($this->validated($request, $brand->id)); // slug giữ nguyên khi đổi tên (không làm đổi đường dẫn đã chia sẻ)

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật thương hiệu thành công!',
            'brand' => $this->present($brand),
        ]);
    }

    public function destroy(int $id)
    {
        $brand = Brand::withCount('products')->findOrFail($id);

        // Không xoá thương hiệu đang gắn với sản phẩm (tránh sản phẩm bị mất thương hiệu âm thầm)
        if ($brand->products_count > 0) {
            return response()->json([
                'success' => false,
                'message' => "Thương hiệu «{$brand->name}» đang có {$brand->products_count} sản phẩm. Hãy chuyển các sản phẩm sang thương hiệu khác, hoặc chuyển thương hiệu sang trạng thái ẩn.",
            ], 422);
        }

        $brand->delete();

        return response()->json(['success' => true, 'message' => "Đã xóa thương hiệu {$brand->name}."]);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('brands', 'name')->ignore($ignoreId)],
            'description' => 'nullable|string|max:1000',
            'status' => 'required|in:active,hidden',
        ], [
            'name.required' => 'Vui lòng nhập tên thương hiệu!',
            'name.max' => 'Tên thương hiệu tối đa 100 ký tự.',
            'name.unique' => 'Thương hiệu này đã tồn tại.',
            'status.in' => 'Trạng thái không hợp lệ.',
        ]);

        $data['name'] = trim($data['name']);

        return $data;
    }

    private function present(Brand $brand): array
    {
        return $brand->loadCount('products')->toArray();
    }
}
