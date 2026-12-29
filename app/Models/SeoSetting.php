<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoSetting extends Model
{
    protected $table = 'seo_settings';

    protected $fillable = [
        'brand_name',
        'home_title',
        'home_meta_description',
        'default_meta_description',
        'primary_phone',
        'whatsapp_number',
        'primary_email',
        'postal_code',
        'target_keywords',
        'custom_areas',
        'coming_soon_phase_ids',
        'thin_post_min_words',
        'auto_sync_db_locations',
        'show_popular_searches_strip',
        'updated_by',
    ];

    protected $casts = [
        'target_keywords'             => 'array',
        'custom_areas'                => 'array',
        'coming_soon_phase_ids'       => 'array',
        'thin_post_min_words'         => 'integer',
        'auto_sync_db_locations'      => 'boolean',
        'show_popular_searches_strip' => 'boolean',
    ];
}
