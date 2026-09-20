<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create Purchase Stores Table
        Schema::create('stock_purchase_stores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('address')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });

        // 2. Link Brands to Item Types
        Schema::table('stock_brands', function (Blueprint $table) {
            $table->unsignedBigInteger('type_id')->nullable()->after('id');
            $table->foreign('type_id')->references('id')->on('stock_types')->onDelete('cascade');
        });

        // 3. Shift Specifications from Category to Item Types
        Schema::table('stock_category_attributes', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->renameColumn('category_id', 'type_id');
            $table->foreign('type_id')->references('id')->on('stock_types')->onDelete('cascade');
        });
        Schema::rename('stock_category_attributes', 'stock_type_attributes');

        // 4. Add Purchase Store to Stocks Entry Table
        Schema::table('stocks', function (Blueprint $table) {
            $table->unsignedBigInteger('purchase_store_id')->nullable()->after('brand_id');
            $table->foreign('purchase_store_id')->references('id')->on('stock_purchase_stores')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropForeign(['purchase_store_id']);
            $table->dropColumn('purchase_store_id');
        });

        Schema::rename('stock_type_attributes', 'stock_category_attributes');
        Schema::table('stock_category_attributes', function (Blueprint $table) {
            $table->dropForeign(['type_id']);
            $table->renameColumn('type_id', 'category_id');
            $table->foreign('category_id')->references('id')->on('stock_categories')->onDelete('cascade');
        });

        Schema::table('stock_brands', function (Blueprint $table) {
            $table->dropForeign(['type_id']);
            $table->dropColumn('type_id');
        });

        Schema::dropIfExists('stock_purchase_stores');
    }
};