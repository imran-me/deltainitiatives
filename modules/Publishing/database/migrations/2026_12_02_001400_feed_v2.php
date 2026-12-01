<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Feed v2 (owner, 1 Dec 2026): members post from the feed itself, photos and playable videos,
 * threaded comments with likes, and announcements beside the feed.
 * Staff photos stay private: a public photo and headline are separate and chosen by the person.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('feed_posts', 'as_member')) {
            // false = shown as Delta Initiatives (every older post); true = shown with the author's name.
            Schema::table('feed_posts', fn (Blueprint $t) => $t->boolean('as_member')->default(false));
        }

        if (! Schema::hasTable('feed_media')) {
            Schema::create('feed_media', function (Blueprint $table) {
                $table->id();
                $table->foreignId('feed_post_id')->constrained('feed_posts')->cascadeOnDelete();
                $table->string('type', 10); // image | video
                $table->string('path');
                $table->string('mime', 40);
                $table->unsignedInteger('width')->nullable();
                $table->unsignedInteger('height')->nullable();
                $table->unsignedTinyInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('feed_comments', 'parent_id')) {
            Schema::table('feed_comments', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('parent_id')->nullable()->constrained('feed_comments')->cascadeOnDelete();
                $table->timestamp('edited_at')->nullable();
                $table->timestamp('removed_at')->nullable();
            });
        }

        if (! Schema::hasTable('feed_comment_likes')) {
            Schema::create('feed_comment_likes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('feed_comment_id')->constrained('feed_comments')->cascadeOnDelete();
                $table->string('visitor', 64);
                $table->timestamps();
                $table->unique(['feed_comment_id', 'visitor']);
            });
        }

        if (! Schema::hasColumn('users', 'public_headline')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('public_headline', 120)->nullable();
                $table->string('public_photo_path')->nullable();
            });
        }

        if (! Schema::hasTable('feed_announcements')) {
            Schema::create('feed_announcements', function (Blueprint $table) {
                $table->id();
                foreach (['title', 'link_label'] as $column) {
                    $table->string($column, 160)->nullable();
                    $table->string($column.'_bn', 160)->nullable();
                }
                $table->string('body', 400)->nullable();
                $table->string('body_bn', 400)->nullable();
                $table->string('link_url')->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_published')->default(false)->index();
                $table->timestamps();
            });

            // Both are already on the site. No Bangla text until the owner approves it.
            DB::table('feed_announcements')->insert([
                ['title' => 'EON is a Top 20 finalist', 'body' => 'Team EON showed it at the Bangladesh AI Business Summit 2026 in Dhaka.',
                    'link_url' => '/impact/eon', 'link_label' => 'See EON', 'sort_order' => 0, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'Ideas from our founder', 'body' => 'EON and Bhaba Jay are now on the Ideas page.',
                    'link_url' => '/ideas#founder', 'link_label' => 'See the ideas', 'sort_order' => 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('feed_announcements');
        Schema::dropIfExists('feed_comment_likes');
        Schema::dropIfExists('feed_media');
        Schema::table('feed_comments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('feed_comments', fn (Blueprint $t) => $t->dropColumn(['edited_at', 'removed_at']));
        Schema::table('feed_posts', fn (Blueprint $t) => $t->dropColumn('as_member'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['public_headline', 'public_photo_path']));
    }
};
