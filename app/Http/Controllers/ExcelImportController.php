<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Nhập sản phẩm hàng loạt từ CSV / Excel.
 * Cột: Tên sản phẩm, SKU, Giá, Số lượng, Danh mục, Miêu tả  +  (tuỳ chọn) Màu, Size.
 * - Dòng có Màu + Size  -> tạo/cập nhật BIẾN THỂ (số lượng = tồn kho của biến thể đó), tồn kho tổng tự tính.
 * - Dòng không có Màu/Size -> dùng "Số lượng" làm tồn kho chung (chỉ khi sản phẩm chưa có biến thể).
 */
class ExcelImportController extends Controller
{
    private const MAX_ROWS = 2000;

    public function import(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:4096',
        ], [
            'excel_file.required' => 'Vui lòng chọn file cần nhập.',
            'excel_file.mimes' => 'Chỉ hỗ trợ file .xlsx, .xls hoặc .csv.',
            'excel_file.max' => 'File không được vượt quá 4MB.',
        ]);

        $file = $request->file('excel_file');
        $extension = strtolower($file->getClientOriginalExtension() ?: 'csv');
        $isExcel = in_array($extension, ['xlsx', 'xls'], true);

        if ($isExcel && !class_exists('PhpOffice\\PhpSpreadsheet\\IOFactory')) {
            return response()->json([
                'success' => false,
                'message' => 'Máy chủ chưa cài thư viện đọc Excel. Hãy chạy "composer require phpoffice/phpspreadsheet" hoặc lưu file dưới dạng CSV (UTF-8) rồi nhập lại.',
            ], 422);
        }

        $directory = storage_path('app/temp');
        File::ensureDirectoryExists($directory);

        $storedName = 'import_' . Str::random(12) . '.' . $extension; // tên ngẫu nhiên: 2 admin nhập cùng lúc không đè file nhau
        $fullPath = $directory . DIRECTORY_SEPARATOR . $storedName;
        $file->move($directory, $storedName);

        try {
            $rows = $isExcel ? $this->readExcel($fullPath) : $this->readCsv($fullPath);
        } finally {
            File::delete($fullPath);
        }

        if (count($rows) > self::MAX_ROWS) {
            return response()->json([
                'success' => false,
                'message' => 'File quá lớn: tối đa ' . self::MAX_ROWS . ' dòng mỗi lần nhập.',
            ], 422);
        }

        $result = DB::transaction(fn () => $this->process($rows));

        return response()->json([
            'success' => true,
            'message' => "Đã nhập {$result['imported']} sản phẩm mới, cập nhật {$result['updated']} sản phẩm, "
                . "{$result['variants']} biến thể và bỏ qua {$result['skipped']} dòng.",
        ] + $result);
    }

    private function process(array $rows): array
    {
        $imported = $updated = $variants = $skipped = 0;
        $errors = [];
        $createdIds = [];
        $touched = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2; // dòng 1 là tiêu đề
            $name = trim((string) $this->getRowValue($row, ['name', 'product_name', 'ten_san_pham']));
            $sku = trim((string) $this->getRowValue($row, ['sku', 'code', 'ma_sku']));

            if ($name === '' || $sku === '') {
                $skipped++;
                if (count($errors) < 5) {
                    $errors[] = "Dòng {$line}: thiếu tên sản phẩm hoặc SKU.";
                }
                continue;
            }

            $price = $this->toNumber($this->getRowValue($row, ['price', 'gia', 'gia_ban']));
            $quantity = max(0, (int) $this->toNumber($this->getRowValue($row, ['quantity', 'stock', 'so_luong'])));
            $categoryName = trim((string) $this->getRowValue($row, ['category', 'category_name', 'danh_muc'])) ?: 'Chung';
            $description = trim((string) $this->getRowValue($row, ['description', 'mieu_ta', 'mo_ta']));
            $color = trim((string) $this->getRowValue($row, ['color', 'mau', 'mau_sac']));
            $size = trim((string) $this->getRowValue($row, ['size', 'kich_co']));

            if (($color === '') xor ($size === '')) {
                $skipped++;
                if (count($errors) < 5) {
                    $errors[] = "Dòng {$line} ({$sku}): phải nhập đủ cả Màu và Size (hoặc bỏ trống cả hai).";
                }
                continue;
            }

            $category = Category::firstOrCreate(
                ['name' => $categoryName],
                ['description' => 'Nhập từ file', 'status' => 'active']
            );

            $product = Product::where('sku', $sku)->first();
            if ($product) {
                $attrs = ['name' => $name, 'category_id' => $category->id, 'price' => $price];
                if ($description !== '') {
                    $attrs['description'] = $description;
                }
                $product->update($attrs);
                if (!isset($touched[$product->id])) {
                    $updated++;
                }
            } else {
                $product = Product::create([
                    'name' => $name,
                    'sku' => $sku,
                    'category_id' => $category->id,
                    'price' => $price,
                    'quantity' => 0,
                    'status' => 'active',
                    'description' => $description,
                    'image' => '/images/default-product.png',
                ]);
                $createdIds[$product->id] = true;
                $imported++;
            }
            $touched[$product->id] = true;

            if ($color !== '') {
                $variant = ProductVariant::where('product_id', $product->id)
                    ->where('color', $color)->where('size', $size)->first();

                if ($variant) {
                    $variant->update(['quantity' => $quantity]);
                } else {
                    ProductVariant::create([
                        'product_id' => $product->id,
                        'color' => $color,
                        'size' => $size,
                        'sku' => $this->variantSku($sku, $color, $size),
                        'price' => null,
                        'quantity' => $quantity,
                    ]);
                }
                $variants++;
                $product->syncStockFromVariants();
            } elseif (!$product->variants()->exists()) {
                $product->forceFill(['quantity' => $quantity])->save();
            }
        }

        // Sản phẩm mới tạo: còn hàng thì hiển thị, hết hàng thì để ẩn (giữ hành vi cũ của chức năng nhập)
        foreach (array_keys($createdIds) as $id) {
            $p = Product::find($id);
            $p->forceFill(['status' => $p->quantity > 0 ? 'active' : 'inactive'])->save();
        }

        return compact('imported', 'updated', 'variants', 'skipped', 'errors');
    }

    public function downloadSample(): \Illuminate\Http\Response
    {
        $content = "\xEF\xBB\xBF"
            . "Tên sản phẩm,SKU,Giá,Số lượng,Danh mục,Miêu tả,Màu,Size\n"
            . "Áo thun basic,ATB-001,199000,12,Áo Thun,Áo thun nhập từ mẫu,Trắng,M\n"
            . "Áo thun basic,ATB-001,199000,8,Áo Thun,Áo thun nhập từ mẫu,Trắng,L\n"
            . "Áo thun basic,ATB-001,199000,5,Áo Thun,Áo thun nhập từ mẫu,Đen,M\n"
            . "Dây nịt da,DN-001,259000,20,Thắt Lưng,Sản phẩm không có biến thể,,\n";

        return response($content, 200)
            ->header('Content-Type', 'text/csv; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="mau-import-san-pham.csv"');
    }

    // ------------------------------------------------------------------ đọc file

    protected function getRowValue(array $row, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row)) {
                return $row[$key];
            }

            $normalized = $this->normalizeHeaderKey($key);
            if (array_key_exists($normalized, $row)) {
                return $row[$normalized];
            }
        }

        return '';
    }

    protected function normalizeHeaderKey(string $value): string
    {
        $normalized = strtolower(Str::ascii($value));
        $normalized = preg_replace('/[^a-z0-9]+/', '_', $normalized) ?? '';

        return trim($normalized, '_');
    }

    /** "199.000đ", "199,000", 199000 -> 199000 */
    private function toNumber(mixed $value): float
    {
        $digits = preg_replace('/[^\d]/', '', (string) $value);

        return $digits === '' ? 0.0 : (float) $digits;
    }

    private function variantSku(string $productSku, string $color, string $size): string
    {
        $base = Str::limit(strtoupper($productSku . '-' . Str::slug($color) . '-' . Str::slug($size)), 70, '');
        $sku = $base;
        $i = 2;
        while (ProductVariant::where('sku', $sku)->exists()) {
            $sku = $base . '-' . $i++;
        }

        return $sku;
    }

    protected function readCsv(string $path): array
    {
        $rows = [];
        if (($handle = fopen($path, 'r')) === false) {
            return $rows;
        }

        // Excel tiếng Việt thường lưu CSV phân tách bằng ";" -> tự nhận dạng dấu phân cách
        $firstLine = (string) fgets($handle);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $header = fgetcsv($handle, 0, $delimiter) ?: [];
        $keys = array_map(fn ($h) => $this->normalizeHeaderKey((string) $h), $header);

        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($data === [null] || count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue; // bỏ dòng trống
            }
            $row = [];
            foreach ($keys as $i => $key) {
                $row[$key] = $data[$i] ?? '';
            }
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    protected function readExcel(string $path): array
    {
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet();
        $rows = [];
        $header = [];

        foreach ($sheet->getRowIterator() as $rowIndex => $row) {
            $cells = [];
            foreach ($row->getCellIterator() as $cell) {
                $cells[] = (string) $cell->getValue();
            }

            if ($rowIndex === 1) {
                $header = array_map(fn ($v) => $this->normalizeHeaderKey((string) $v), $cells);
                continue;
            }
            if (count(array_filter($cells, fn ($v) => trim($v) !== '')) === 0) {
                continue;
            }

            $entry = [];
            foreach ($header as $i => $key) {
                $entry[$key] = $cells[$i] ?? '';
            }
            $rows[] = $entry;
        }

        return $rows;
    }
}
