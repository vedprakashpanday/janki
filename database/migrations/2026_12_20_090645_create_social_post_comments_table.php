<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Likes & Comments count track karne ke liye social_posts me 2 columns
        Schema::table('social_posts', function (Blueprint $table) {
            if (!Schema::hasColumn('social_posts', 'fb_likes_count')) {
                $table->unsignedInteger('fb_likes_count')->default(0)->after('ig_post_id');
            }
            if (!Schema::hasColumn('social_posts', 'fb_comments_count')) {
                $table->unsignedInteger('fb_comments_count')->default(0)->after('fb_likes_count');
            }
        });

        // Facebook Comments & Replies store karne ke liye table
        Schema::create('social_post_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_post_id')->constrained('social_posts')->onDelete('cascade');
            $table->string('page_key', 50); // janki_villa ya amitabh_builders
            $table->string('fb_comment_id')->unique();
            $table->string('commenter_name')->nullable();
            $table->text('comment_text');
            $table->timestamp('commented_at')->nullable();

            // Reply tracking
            $table->text('reply_text')->nullable();
            $table->string('fb_reply_id')->nullable();
            $table->enum('reply_status', ['none', 'queued', 'replied', 'failed'])->default('none');
            $table->text('reply_error')->nullable();
            $table->string('replied_by_name')->nullable();
            $table->timestamp('replied_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_post_comments');
        Schema::table('social_posts', function (Blueprint $table) {
            $table->dropColumn(['fb_likes_count', 'fb_comments_count']);
        });
    }
};
