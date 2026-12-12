<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminCategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('products')->orderByDesc('id')->get();

        return view('admin.categories', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $category = Category::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Thêm danh mục thành công!',
            'category' => $this->present($category),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $category = Category::findOrFail($id);
        $category->update($this->validated($request, $category->id));

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật danh mục thành công!',
            'category' => $this->present($category),
        ]);
    }

    public function destroy(int $id)
    {
        $category = Category::withCount('products')->findOrFail($id);

        // Khoá ngoại không cho xoá danh mục còn sản phẩm: báo rõ cho admin thay vì lỗi 500
        if ($category->products_count > 0) {
            return response()->json([
                'success' => false,
                'message' => "Danh mục «{$category->name}» đang có {$category->products_count} sản phẩm. Hãy chuyển các sản phẩm sang danh mục khác hoặc chuyển danh mục sang trạng thái ẩn.",
            ], 422);
        }

        $category->delete();

        return response()->json(['success' => true, 'message' => 'Đã xóa danh mục thành công!']);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($ignoreId)],
            'status' => 'required|in:active,hidden',
            'description' => 'nullable|string|max:1000',
            'meta_description' => 'nullable|string|max:320',
        ], [
            'name.required' => 'Vui lòng điền tên danh mục!',
            'name.unique' => 'Tên danh mục này đã tồn tại.',
            'name.max' => 'Tên danh mục tối đa 100 ký tự.',
            'status.in' => 'Trạng thái không hợp lệ.',
        ]);

        $data['name'] = trim($data['name']);

        return $data;
    }

    private function present(Category $category): array
    {
        return $category->loadCount('products')->toArray();
    }
}
