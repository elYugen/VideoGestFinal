<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Déclinaison planifiée d'une vidéo sur une plateforme (= événement du calendrier).
     *
     * `scheduled_at` n'est qu'une date de rappel : CreatorOS ne publie jamais rien.
     */
    public function up(): void
    {
        Schema::create('video_platforms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_platform_id')->constrained()->restrictOnDelete();
            $table->foreignId('social_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('idea');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['video_id', 'social_platform_id']);
            $table->index(['status', 'scheduled_at']);
            $table->index('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_platforms');
    }
};
