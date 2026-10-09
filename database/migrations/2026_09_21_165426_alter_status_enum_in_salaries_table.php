<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Laravel me ENUM ko modify karne ke liye DB::statement sabse safe aur reliable tareeqa hai
        DB::statement("ALTER TABLE salaries MODIFY COLUMN status ENUM('draft', 'pending', 'checked', 'active', 'paid', 'inactive', 'rejected') DEFAULT 'draft'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Agar kabhi rollback karna pade, toh wapas purana ENUM set ho jayega (bina 'checked' ke)
        DB::statement("ALTER TABLE salaries MODIFY COLUMN status ENUM('draft', 'pending', 'active', 'paid', 'inactive', 'rejected') DEFAULT 'draft'");
    }
};