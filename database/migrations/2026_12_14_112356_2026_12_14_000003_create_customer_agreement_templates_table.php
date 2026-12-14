<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('customer_agreement_templates')) {
            Schema::create('customer_agreement_templates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index(); // NULL = All Companies (Global)
                $table->longText('template_html');
                $table->boolean('is_active')->default(true)->index();
                $table->json('finalized_by')->nullable(); // {"datetimestamp": "...", "member_id": "..."}
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_agreement_templates');
    }
};
