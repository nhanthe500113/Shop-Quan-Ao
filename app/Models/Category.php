<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory, GeneratesSlug;

    protected $fillable = ['name', 'slug', 'description', 'meta_description', 'status'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
