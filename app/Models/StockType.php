<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockType extends Model
{
    use HasFactory;

    protected $guarded = [];

    // Purana relation
    public function category()
    {
        return $this->belongsTo(StockCategory::class, 'category_id');
    }

    // 🔥 YE NAYA RELATION ADD KARNA HAI 🔥
    public function attributes()
    {
        return $this->belongsToMany(StockAttribute::class, 'stock_type_attributes', 'type_id', 'attribute_id');
    }
}