<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\SizeChart;
use App\Services\SizeChartAnalyzer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Quản lý bảng size (size_charts) dùng cho tính năng tư vấn chọn size.
 *  - Phạm vi: "bảng chung" (mọi danh mục) hoặc bảng riêng cho từng danh mục (ưu tiên hơn bảng chung).
 *  - Mỗi phạm vi có bảng riêng cho Nam và Nữ. Lưu cả bảng một lần (thêm/sửa/xoá/sắp xếp thứ tự).
 */
class AdminSizeChartController extends Controller
{
    private const GENDERS = ['male', 'female'];
    private const MAX_ROWS = 12;

    public function index(Request $request)
    {
        $categories = Category::orderBy('name')->get(['id', 'name']);

        $charts = [];
        foreach (array_merge(['general'], $categories->pluck('id')->map(fn ($i) => (string) $i)->all()) as $key) {
            foreach (self::GENDERS as $gender) {
                $charts[$key][$gender] = [];
            }
        }

        $rows = SizeChart::whereIn('gender', self::GENDERS)->orderBy('sort_order')->orderBy('id')->get();
        foreach ($rows as $row) {
            $key = $row->category_id ? (string) $row->category_id : 'general';
            if (isset($charts[$key])) {
                $charts[$key][$row->gender][] = $this->present($row);
            }
        }

        $scope = (string) $request->query('category', 'general');

        return view('admin.size-charts', [
            'categories' => $categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values()->all(),
            'charts' => $charts,
            'initialScope' => isset($charts[$scope]) ? $scope : 'general',
        ]);
    }

    /** Lưu toàn bộ bảng size của 1 phạm vi + giới tính. Danh sách rỗng = xoá bảng (danh mục quay về dùng bảng chung). */
    public function save(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'nullable|integer|exists:categories,id',
            'gender' => 'required|in:male,female',
            'rows' => 'present|array|max:' . self::MAX_ROWS,
            'rows.*.id' => 'nullable|integer',
            'rows.*.size' => 'required|string|max:30',
            'rows.*.height_min' => 'required|integer|between:100,230',
            'rows.*.height_max' => 'required|integer|between:100,230|gte:rows.*.height_min',
            'rows.*.weight_min' => 'required|integer|between:20,250',
            'rows.*.weight_max' => 'required|integer|between:20,250|gte:rows.*.weight_min',
            'rows.*.chest_cm' => 'nullable|numeric|between:30,200',
            'rows.*.waist_cm' => 'nullable|numeric|between:30,200',
            'rows.*.hip_cm' => 'nullable|numeric|between:30,200',
        ], [
            'rows.present' => 'Thiếu dữ liệu bảng size.',
            'rows.max' => 'Mỗi bảng tối đa ' . self::MAX_ROWS . ' size.',
            'rows.*.size.required' => 'Mỗi dòng phải có tên size.',
            'rows.*.size.max' => 'Tên size tối đa 30 ký tự.',
            'rows.*.height_min.required' => 'Vui lòng nhập chiều cao "từ" cho tất cả các size.',
            'rows.*.height_max.required' => 'Vui lòng nhập chiều cao "đến" cho tất cả các size.',
            'rows.*.weight_min.required' => 'Vui lòng nhập cân nặng "từ" cho tất cả các size.',
            'rows.*.weight_max.required' => 'Vui lòng nhập cân nặng "đến" cho tất cả các size.',
            'rows.*.height_min.between' => 'Chiều cao hợp lệ từ 100 đến 230 cm.',
            'rows.*.height_max.between' => 'Chiều cao hợp lệ từ 100 đến 230 cm.',
            'rows.*.weight_min.between' => 'Cân nặng hợp lệ từ 20 đến 250 kg.',
            'rows.*.weight_max.between' => 'Cân nặng hợp lệ từ 20 đến 250 kg.',
            'rows.*.height_max.gte' => 'Chiều cao "đến" phải lớn hơn hoặc bằng "từ".',
            'rows.*.weight_max.gte' => 'Cân nặng "đến" phải lớn hơn hoặc bằng "từ".',
            'rows.*.chest_cm.between' => 'Số đo ngực/eo/hông hợp lệ từ 30 đến 200 cm.',
            'rows.*.waist_cm.between' => 'Số đo ngực/eo/hông hợp lệ từ 30 đến 200 cm.',
            'rows.*.hip_cm.between' => 'Số đo ngực/eo/hông hợp lệ từ 30 đến 200 cm.',
        ]);

        $rows = array_values($data['rows']);

        // Tên size không được trùng nhau trong cùng một bảng (không phân biệt hoa/thường)
        $seen = [];
        foreach ($rows as $row) {
            $key = mb_strtolower(trim($row['size']));
            if (isset($seen[$key])) {
                throw ValidationException::withMessages(['rows' => 'Tên size «' . trim($row['size']) . '» bị trùng trong bảng.']);
            }
            $seen[$key] = true;
        }

        $categoryId = $data['category_id'] ?? null;
        $gender = $data['gender'];
        $scope = fn () => SizeChart::where('gender', $gender)
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId), fn ($q) => $q->whereNull('category_id'));

        DB::transaction(function () use ($rows, $categoryId, $gender, $scope) {
            $existing = $scope()->get()->keyBy('id');
            $keep = [];

            foreach ($rows as $i => $row) {
                $attrs = [
                    'category_id' => $categoryId,
                    'gender' => $gender,
                    'size' => trim($row['size']),
                    'height_min' => $row['height_min'],
                    'height_max' => $row['height_max'],
                    'weight_min' => $row['weight_min'],
                    'weight_max' => $row['weight_max'],
                    'chest_cm' => $row['chest_cm'] ?? null,
                    'waist_cm' => $row['waist_cm'] ?? null,
                    'hip_cm' => $row['hip_cm'] ?? null,
                    'sort_order' => $i + 1,
                ];

                // id không thuộc phạm vi này (hoặc không có) -> tạo dòng mới, không đụng vào bảng khác
                $model = !empty($row['id']) ? $existing->get((int) $row['id']) : null;
                $model ? $model->update($attrs) : ($model = SizeChart::create($attrs));
                $keep[] = $model->id;
            }

            $scope()->whereNotIn('id', $keep ?: [0])->delete();
        });

        $saved = $scope()->orderBy('sort_order')->get()->map(fn (SizeChart $r) => $this->present($r))->values()->all();

        return response()->json([
            'success' => true,
            'message' => count($saved) ? 'Đã lưu bảng size.' : 'Đã xóa bảng size' . ($categoryId ? ' riêng của danh mục (danh mục quay về dùng bảng chung).' : ' chung.'),
            'rows' => $saved,
            'warnings' => app(SizeChartAnalyzer::class)->analyze($saved),
        ]);
    }

    /**
     * Xem thử bảng đang soạn (chưa cần lưu): trả về cảnh báo + (nếu nhập chiều cao/cân nặng) size sẽ được tư vấn,
     * tính bằng đúng thuật toán của cửa hàng (SizeChart::recommendFromRows).
     */
    public function preview(Request $request)
    {
        $data = $request->validate([
            'gender' => 'required|in:male,female',
            'rows' => 'nullable|array|max:' . self::MAX_ROWS,
            'height' => 'nullable|numeric|min:100|max:230',
            'weight' => 'nullable|numeric|min:20|max:250',
            'fit' => 'nullable|in:tight,regular,loose',
        ]);

        $rows = array_values($data['rows'] ?? []);
        $recommendation = null;

        if (!empty($data['height']) && !empty($data['weight'])) {
            $models = collect($rows)
                ->filter(fn ($r) => trim((string) ($r['size'] ?? '')) !== ''
                    && is_numeric($r['height_min'] ?? null) && is_numeric($r['height_max'] ?? null)
                    && is_numeric($r['weight_min'] ?? null) && is_numeric($r['weight_max'] ?? null))
                ->values()
                ->map(fn ($r, $i) => new SizeChart([
                    'gender' => $data['gender'],
                    'size' => trim($r['size']),
                    'height_min' => (int) $r['height_min'],
                    'height_max' => (int) $r['height_max'],
                    'weight_min' => (int) $r['weight_min'],
                    'weight_max' => (int) $r['weight_max'],
                    'chest_cm' => is_numeric($r['chest_cm'] ?? null) ? $r['chest_cm'] : null,
                    'waist_cm' => is_numeric($r['waist_cm'] ?? null) ? $r['waist_cm'] : null,
                    'hip_cm' => is_numeric($r['hip_cm'] ?? null) ? $r['hip_cm'] : null,
                    'sort_order' => $i + 1,
                ]));

            $recommendation = $models->isNotEmpty()
                ? SizeChart::recommendFromRows($data['gender'], $models, (int) round((float) $data['height']), (int) round((float) $data['weight']), $data['fit'] ?? 'regular')
                : null;
        }

        return response()->json([
            'success' => true,
            'warnings' => app(SizeChartAnalyzer::class)->analyze($rows),
            'recommendation' => $recommendation,
        ]);
    }

    private function present(SizeChart $r): array
    {
        $num = fn ($v) => $v === null ? null : (float) $v;

        return [
            'id' => $r->id,
            'size' => $r->size,
            'height_min' => $r->height_min,
            'height_max' => $r->height_max,
            'weight_min' => $r->weight_min,
            'weight_max' => $r->weight_max,
            'chest_cm' => $num($r->chest_cm),
            'waist_cm' => $num($r->waist_cm),
            'hip_cm' => $num($r->hip_cm),
        ];
    }
}
