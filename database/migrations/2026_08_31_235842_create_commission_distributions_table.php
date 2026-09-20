<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('commission_distributions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('passbook_no');
            $table->string('designation_from');
            $table->string('designation_to');
            $table->string('member_id');
            $table->boolean('is_associate')->default(0); // 1 if checkbox is ticked
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_distributions');
    }
};
