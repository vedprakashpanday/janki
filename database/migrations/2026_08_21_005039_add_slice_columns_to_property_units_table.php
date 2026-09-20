<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_units', function (Blueprint $table) {
            // Parent ID us original plot ko track karega jisse ye tukda kata hai
            $table->unsignedBigInteger('parent_id')->nullable()->after('id');
            // Ye batayega ki kya ye plot kata hua (sliced) hissa hai
            $table->boolean('is_sliced')->default(false)->after('availability_status');
        });
    }

    public function down(): void
    {
        Schema::table('property_units', function (Blueprint $table) {
            $table->dropColumn(['parent_id', 'is_sliced']);
        });
    }
};