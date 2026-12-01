<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historique des comptes :
     * - account_snapshots : relevés du profil (append-only, jamais modifiés) ;
     * - account_daily_metrics : séries journalières fournies par les API analytics.
     *
     * NULL = donnée indisponible, jamais 0 par défaut.
     */
    public function up(): void
    {
        Schema::create('account_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_account_id')->constrained()->cascadeOnDelete();
            $table->timestamp('captured_at');
            $table->unsignedBigInteger('followers_count')->nullable();
            $table->unsignedBigInteger('following_count')->nullable();
            $table->unsignedInteger('media_count')->nullable();
            $table->unsignedBigInteger('total_views')->nullable();
            $table->unsignedBigInteger('total_likes')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['social_account_id', 'captured_at']);
        });

        Schema::create('account_daily_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_account_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('views')->nullable();
            $table->unsignedBigInteger('watch_time_minutes')->nullable();
            $table->unsignedInteger('subscribers_gained')->nullable();
            $table->unsignedInteger('subscribers_lost')->nullable();
            $table->unsignedBigInteger('reach')->nullable();
            $table->unsignedBigInteger('profile_views')->nullable();
            $table->integer('followers_delta')->nullable();
            $table->timestamps();

            $table->unique(['social_account_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_daily_metrics');
        Schema::dropIfExists('account_snapshots');
    }
};
