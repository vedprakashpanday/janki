<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_posts', function (Blueprint $table) {
            $table->id();

            // Company & Branch Scope (applyContextScope ke liye)
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();

            // Author Details (Multi-table login support: users, super_admins, directors, adm_regist, members)
            $table->string('author_table', 50); // e.g. adm_regist, members, directors, users
            $table->unsignedBigInteger('author_id')->index(); // DB primary ID
            $table->string('author_profile_id', 100)->nullable(); // Emp ID / Member ID / Director ID
            $table->string('author_name');
            $table->string('author_role', 50)->nullable(); // employee, member, director, ceo, admin
            $table->string('company_name')->nullable();
            $table->string('branch_name')->nullable();

            // Post Content
            $table->string('title')->nullable();
            $table->string('slug')->unique(); // Public blog page ke clean URL ke liye
            $table->longText('description'); // User ka original text
            $table->longText('final_caption'); // Text + "Written by..." signature
            $table->json('images')->nullable(); // Single ya multiple images ka path array

            // Approval Workflow (social_o_appr / social_o_rej)
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->string('approved_by_table', 50)->nullable();
            $table->string('approved_by_name')->nullable();
            $table->timestamp('approved_at')->nullable();

            // Facebook & Instagram Sync Tracking (Baad me API jodne ke liye ready)
            $table->string('fb_post_id')->nullable();
            $table->string('ig_post_id')->nullable();
            $table->enum('social_sync_status', ['not_synced', 'queued', 'synced', 'failed'])->default('not_synced');
            $table->text('social_sync_error')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_posts');
    }
};