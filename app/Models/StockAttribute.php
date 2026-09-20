<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class StockAttribute extends Model {
    protected $guarded = [];
    public function options() { return $this->hasMany(StockAttributeOption::class, 'attribute_id'); }
    
    // 🔥 Category se hata kar Type par link kar diya
    public function types() { 
        return $this->belongsToMany(StockType::class, 'stock_type_attributes', 'attribute_id', 'type_id'); 
    }
}