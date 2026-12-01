<?php

use App\Support\Database\MetricColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Publications réellement présentes sur les réseaux (alimentées uniquement par la synchronisation)
     * et leurs dernières statistiques connues.
     */
    public function up(): void
    {
        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('video_platform_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('external_id', 100);
            $table->string('media_type', 20)->default('video');
            $table->text('title')->nullable();
            $table->text('caption')->nullable();
            $table->string('permalink', 2048)->nullable();
            $table->string('thumbnail_url', 2048)->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamp('published_at')->index();
            $table->timestamp('removed_at')->nullable();
            $table->timestamp('last_metrics_at')->nullable();
            $table->timestamps();

            $table->unique(['social_account_id', 'external_id']);
        });

        Schema::create('statistics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->unique()->constrained()->cascadeOnDelete();
            MetricColumns::add($table);
            $table->timestamp('measured_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statistics');
        Schema::dropIfExists('publications');
    }
};
