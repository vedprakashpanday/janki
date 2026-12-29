<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('seo_settings')) {
            Schema::create('seo_settings', function (Blueprint $table) {
                $table->id();
                $table->string('brand_name', 150)->default('Janki Villa');
                $table->string('home_title', 255)->nullable();
                $table->text('home_meta_description')->nullable();
                $table->string('default_meta_description', 500)->nullable();
                $table->string('primary_phone', 120)->nullable();
                $table->string('whatsapp_number', 30)->nullable();
                $table->string('primary_email', 150)->nullable();
                $table->string('postal_code', 20)->default('846007');
                $table->text('target_keywords')->nullable();       // JSON array of search keywords
                $table->text('custom_areas')->nullable();          // JSON array of custom landmarks/cities
                $table->text('coming_soon_phase_ids')->nullable(); // JSON array e.g. [2]
                $table->unsignedInteger('thin_post_min_words')->default(150);
                $table->boolean('auto_sync_db_locations')->default(true);
                $table->boolean('show_popular_searches_strip')->default(true);
                $table->string('updated_by', 100)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('seo_location_pages')) {
            Schema::create('seo_location_pages', function (Blueprint $table) {
                $table->id();
                $table->string('location_name', 150);              // e.g. Kharthua, Darbhanga / Sitamarhi
                $table->string('city_name', 120)->nullable();      // e.g. Darbhanga, Saharsa, Sitamarhi, Bhagalpur
                $table->string('slug', 191)->unique();             // URL: /plots-in-{slug}
                $table->string('meta_title', 255)->nullable();
                $table->text('meta_description')->nullable();
                $table->string('h1_heading', 255)->nullable();
                $table->string('hero_subtitle', 500)->nullable();
                $table->longText('intro_content')->nullable();
                $table->text('highlights')->nullable();            // JSON array of bullet highlights
                $table->text('keywords')->nullable();              // JSON array of location keywords
                $table->text('faqs')->nullable();                  // JSON array of [{q, a}]
                $table->text('linked_project_ids')->nullable();    // JSON array of project IDs
                $table->text('linked_phase_ids')->nullable();      // JSON array of phase IDs
                $table->string('starting_price_override', 80)->nullable();
                $table->enum('status', ['draft', 'published'])->default('draft');
                $table->boolean('show_in_footer')->default(true);
                $table->boolean('is_auto_generated')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->string('updated_by', 100)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_location_pages');
        Schema::dropIfExists('seo_settings');
    }
};
