<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class StockBrand extends Model {
    protected $guarded = [];
    public function type() { return $this->belongsTo(StockType::class, 'type_id'); }
}