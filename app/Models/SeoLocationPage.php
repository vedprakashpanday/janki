<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoLocationPage extends Model
{
    protected $table = 'seo_location_pages';

    protected $fillable = [
        'location_name',
        'city_name',
        'slug',
        'meta_title',
        'meta_description',
        'h1_heading',
        'hero_subtitle',
        'intro_content',
        'highlights',
        'keywords',
        'faqs',
        'linked_project_ids',
        'linked_phase_ids',
        'starting_price_override',
        'status',
        'show_in_footer',
        'is_auto_generated',
        'sort_order',
        'updated_by',
    ];

    protected $casts = [
        'highlights'         => 'array',
        'keywords'           => 'array',
        'faqs'               => 'array',
        'linked_project_ids' => 'array',
        'linked_phase_ids'   => 'array',
        'show_in_footer'     => 'boolean',
        'is_auto_generated'  => 'boolean',
        'sort_order'         => 'integer',
    ];

    public function getPublicUrlAttribute(): string
    {
        return url('/plots-in-' . ltrim((string) $this->slug, '/'));
    }
}
