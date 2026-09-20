<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    use HasFactory;

    protected $guarded = [];

    // Purane relationships (agar hain) waise hi rehne dein
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    // 🟢 NAYE MASTER RELATIONSHIPS JO ADD KARNE HAIN 🟢
    
    public function category()
    {
        return $this->belongsTo(StockCategory::class, 'category_id');
    }

    public function type()
    {
        return $this->belongsTo(StockType::class, 'type_id');
    }

    public function brand()
    {
        return $this->belongsTo(StockBrand::class, 'brand_id');
    }

    // 🟢 NAYA RELATION: For Purchase Store
    public function purchaseStore()
    {
        return $this->belongsTo(StockPurchaseStore::class, 'purchase_store_id');
    }

    // 🟢 NAYA RELATION: For Responsible/Incharge Person
    public function incharge()
    {
        // Yahan aapke Employee model ka path aayega jo 'adm_regist' table se link hai.
        // Agar model ka naam kuch aur hai (jaise User ya AdmRegist), toh usko yahan update kar lijiye.
        return $this->belongsTo(\App\Models\Employee::class, 'incharge_id'); 
    }

    // In App\Models\Stock.php
    public function attributeValues()
    {
        return $this->hasMany(StockAttributeValue::class, 'stock_id')->with(['attribute', 'option']);
    }


}