<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeclarationForm extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'declaration_form' => 'array',
    ];

    /**
     * Purane records me double-encoded JSON string ko safely array me convert karega
     */
    public function getDeclarationRowsAttribute()
    {
        $rows = $this->declaration_form;
        if (is_string($rows)) {
            $rows = json_decode($rows, true);
        }
        if (is_string($rows)) {
            $rows = json_decode($rows, true);
        }
        return is_array($rows) ? $rows : [];
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function managingDirector()
    {
        return $this->belongsTo(SuperAdmin::class, 'managing_director_id');
    }
}