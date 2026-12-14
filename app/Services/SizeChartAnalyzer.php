<?php

namespace App\Services;

/**
 * Kiểm tra bảng size admin đang soạn và đưa ra cảnh báo (không chặn lưu):
 * thiếu số liệu, khe hở giữa 2 size liền kề, thứ tự size bị đảo, số đo vòng nhỏ hơn size trước.
 * Dòng được xét theo thứ tự hiển thị (từ size nhỏ đến lớn).
 */
class SizeChartAnalyzer
{
    /** @param array<int, array> $rows @return array<int, array{level: string, message: string}> */
    public function analyze(array $rows): array
    {
        $warnings = [];
        $complete = [];

        foreach (array_values($rows) as $i => $r) {
            $line = $i + 1;
            $size = trim((string) ($r['size'] ?? ''));

            if ($size === '') {
                $warnings[] = $this->warn("Dòng {$line}: chưa nhập tên size.");
                continue;
            }

            foreach (['height_min', 'height_max', 'weight_min', 'weight_max'] as $key) {
                if (!is_numeric($r[$key] ?? null)) {
                    $warnings[] = $this->warn("Size {$size}: chưa nhập đủ khoảng chiều cao và cân nặng - size này chưa dùng được để tư vấn.");
                    continue 2;
                }
            }

            if ($r['height_min'] > $r['height_max'] || $r['weight_min'] > $r['weight_max']) {
                $warnings[] = $this->warn("Size {$size}: giá trị \"từ\" đang lớn hơn giá trị \"đến\".");
                continue;
            }

            $complete[] = ['size' => $size] + $r;
        }

        for ($i = 1; $i < count($complete); $i++) {
            $prev = $complete[$i - 1];
            $cur = $complete[$i];

            foreach (['height' => ['chiều cao', 'cm'], 'weight' => ['cân nặng', 'kg']] as $field => [$label, $unit]) {
                $pMax = (float) $prev["{$field}_max"];
                $pMin = (float) $prev["{$field}_min"];
                $cMin = (float) $cur["{$field}_min"];
                $cMax = (float) $cur["{$field}_max"];

                if ($cMin < $pMin || $cMax < $pMax) {
                    $warnings[] = $this->warn("Size {$cur['size']} có khoảng {$label} thấp hơn size {$prev['size']} - hãy kiểm tra lại thứ tự size hoặc số liệu.");
                } elseif ($cMin > $pMax + 1) {
                    $from = (int) $pMax + 1;
                    $to = (int) $cMin - 1;
                    $range = $from === $to ? "{$from} {$unit}" : "{$from}-{$to} {$unit}";
                    $warnings[] = $this->warn("{$label} {$range} chưa thuộc size nào (giữa {$prev['size']} và {$cur['size']}) - khách rơi vào khoảng này sẽ được gợi ý size gần nhất.");
                }
            }

            foreach (['chest_cm' => 'ngực', 'waist_cm' => 'eo', 'hip_cm' => 'hông'] as $key => $label) {
                if (is_numeric($prev[$key] ?? null) && is_numeric($cur[$key] ?? null) && (float) $cur[$key] < (float) $prev[$key]) {
                    $warnings[] = $this->warn("Size {$cur['size']} có số đo {$label} nhỏ hơn size {$prev['size']} - hãy kiểm tra lại.");
                }
            }
        }

        if (count($complete) === 1) {
            $warnings[] = ['level' => 'info', 'message' => 'Bảng mới có 1 size, khách luôn được gợi ý size này.'];
        }

        return $warnings;
    }

    private function warn(string $message): array
    {
        return ['level' => 'warning', 'message' => $message];
    }
}
