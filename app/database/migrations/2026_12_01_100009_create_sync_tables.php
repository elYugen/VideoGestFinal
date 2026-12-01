<?php

use App\Support\Database\MetricColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Synchronisation : journal, réponses brutes des API (séparées des données normalisées)
     * et snapshots statistiques append-only.
     */
    public function up(): void
    {
        Schema::create('sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_account_id')->constrained()->cascadeOnDelete();
            $table->string('job_type', 30);
            $table->string('trigger', 20);
            $table->string('status', 20)->default('running')->index();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('items_processed')->default(0);
            $table->unsignedInteger('api_calls')->default(0);
            $table->unsignedInteger('quota_units')->nullable();
            $table->string('error_code', 100)->nullable();
            $table->text('error_message')->nullable();
            $table->json('context')->nullable();
            $table->timestamps();

            $table->index(['social_account_id', 'started_at']);
        });

        Schema::create('api_raw_payloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sync_log_id')->constrained()->cascadeOnDelete();
            $table->string('endpoint', 500);
            $table->unsignedSmallInteger('http_status');
            // Jetons et en-têtes d'authentification retirés avant stockage.
            $table->json('payload')->nullable();
            $table->timestamp('fetched_at')->index();
        });

        Schema::create('statistic_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sync_log_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('captured_at');
            $table->unsignedInteger('age_seconds');
            // Jalon d'âge (« 1h », « 24h », « 7d », « 30d »…) ou NULL pour un relevé périodique.
            $table->string('milestone', 10)->nullable();
            MetricColumns::add($table);
            $table->timestamp('created_at')->nullable();

            $table->index(['publication_id', 'captured_at']);
            // Un seul relevé par jalon (plusieurs NULL autorisés pour les relevés périodiques).
            $table->unique(['publication_id', 'milestone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statistic_snapshots');
        Schema::dropIfExists('api_raw_payloads');
        Schema::dropIfExists('sync_logs');
    }
};
