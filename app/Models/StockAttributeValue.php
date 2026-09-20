<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockAttributeValue extends Model
{
    protected $guarded = [];

    // The attribute itself (e.g., 'RAM', 'Colour')
    public function attribute()
    {
        return $this->belongsTo(StockAttribute::class, 'attribute_id');
    }

    // The option selected or typed by the user (e.g., '8GB', 'Red')
    public function option()
    {
        return $this->belongsTo(StockAttributeOption::class, 'attribute_option_id');
    }
}