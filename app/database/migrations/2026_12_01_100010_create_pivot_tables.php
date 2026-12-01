<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables pivot explicites (pas de relation polymorphe) pour conserver de vraies clés étrangères.
     */
    public function up(): void
    {
        Schema::create('video_categories', function (Blueprint $table) {
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->primary(['video_id', 'category_id']);
        });

        Schema::create('video_tag', function (Blueprint $table) {
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['video_id', 'tag_id']);
        });

        Schema::create('video_hashtag', function (Blueprint $table) {
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hashtag_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['video_id', 'hashtag_id']);
        });

        Schema::create('video_platform_hashtag', function (Blueprint $table) {
            $table->foreignId('video_platform_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hashtag_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['video_platform_id', 'hashtag_id']);
        });

        Schema::create('content_idea_hashtag', function (Blueprint $table) {
            $table->foreignId('content_idea_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hashtag_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['content_idea_id', 'hashtag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_idea_hashtag');
        Schema::dropIfExists('video_platform_hashtag');
        Schema::dropIfExists('video_hashtag');
        Schema::dropIfExists('video_tag');
        Schema::dropIfExists('video_categories');
    }
};
