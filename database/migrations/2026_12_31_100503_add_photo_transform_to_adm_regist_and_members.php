<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('adm_regist') && !Schema::hasColumn('adm_regist', 'photo_transform')) {
            Schema::table('adm_regist', function (Blueprint $table) {$table->text('photo_transform')->nullable()->after('passport_photo');
            });
        }

        if (Schema::hasTable('members') && !Schema::hasColumn('members', 'photo_transform')) {
            Schema::table('members', function (Blueprint $table) {$table->text('photo_transform')->nullable()->after('passport_photo');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('adm_regist') && Schema::hasColumn('adm_regist', 'photo_transform')) {
            Schema::table('adm_regist', function (Blueprint $table) {$table->dropColumn('photo_transform');
            });
        }

        if (Schema::hasTable('members') && Schema::hasColumn('members', 'photo_transform')) {
            Schema::table('members', function (Blueprint $table) {$table->dropColumn('photo_transform');
            });
        }
    }
};
