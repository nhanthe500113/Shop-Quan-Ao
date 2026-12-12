<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Tự sinh slug (URL thân thiện, không dấu) từ cột `name` khi lưu nếu slug đang trống.
 * Nhờ vậy các controller admin hiện tại không cần sửa vẫn có slug.
 */
trait GeneratesSlug
{
    protected static function bootGeneratesSlug(): void
    {
        static::saving(function (Model $model) {
            if (!empty($model->slug) || empty($model->name)) {
                return;
            }

            $base = Str::slug((string) $model->name) ?: 'muc';
            $slug = $base;
            $i = 2;

            while (
                $model::query()
                    ->where('slug', $slug)
                    ->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))
                    ->exists()
            ) {
                $slug = $base . '-' . $i++;
            }

            $model->slug = $slug;
        });
    }
}
