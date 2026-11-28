<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('property_areas', function (Blueprint $table) {
            // property_category_id ko nullable bana rahe hain
            $table->unsignedBigInteger('property_category_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('property_areas', function (Blueprint $table) {
            // Agar rollback kiya toh wapas required ban jayega
            $table->unsignedBigInteger('property_category_id')->nullable(false)->change();
        });
    }
};