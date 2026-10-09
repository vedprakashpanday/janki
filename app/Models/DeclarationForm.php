<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeclarationForm extends Model
{
    protected $guarded = [];
    
    protected $casts = [
        'declaration_form' => 'array', // JSON ko array me cast karega
    ];
}