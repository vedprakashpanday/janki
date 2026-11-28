<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('holidays', function (Blueprint $table) {
            $table->boolean('is_custom_date')->default(0)->after('end_date');
            $table->json('custom_dates')->nullable()->after('is_custom_date');
            
            // Purane start_date aur end_date ko nullable karna hoga kyunki custom date me inki zaroorat nahi padegi
            $table->date('start_date')->nullable()->change();
            $table->date('end_date')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('holidays', function (Blueprint $table) {
            $table->dropColumn(['is_custom_date', 'custom_dates']);
            $table->date('start_date')->nullable(false)->change();
        });
    }
};