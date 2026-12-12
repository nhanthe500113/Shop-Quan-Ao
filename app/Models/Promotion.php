<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promotion extends Model
{
    use HasFactory;

    protected $table = 'promotions';

    protected $fillable = [
        'name',
        'discount_percent',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'discount_percent' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Đang áp dụng: bật + trong khoảng ngày (bỏ trống ngày = không giới hạn phía đó). */
    public function isRunning(): bool
    {
        return $this->state === 'running';
    }

    /** running | upcoming | expired | paused */
    public function getStateAttribute(): string
    {
        if ($this->status !== 'active') {
            return 'paused';
        }

        $today = now()->toDateString();

        if ($this->start_date && $this->start_date->toDateString() > $today) {
            return 'upcoming';
        }
        if ($this->end_date && $this->end_date->toDateString() < $today) {
            return 'expired';
        }

        return 'running';
    }
}
