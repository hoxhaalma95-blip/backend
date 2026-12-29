<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\ProductImage;
class Product extends Model
{
     protected $fillable = [
        'name',
        'slug',
        'description',
        'category',
        'price',
        'stock',
        'image',
        'is_active',
    ];

    protected $casts=[
        'price'=>'decimal:2',
        'is_active'=>'boolean',
    ];

    public function images()
{
    return $this->hasMany(ProductImage::class);
}
}
