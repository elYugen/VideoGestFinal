<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Comptes connectés via OAuth. Les jetons sont chiffrés par Eloquent (cast `encrypted`).
     */
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_platform_id')->constrained()->restrictOnDelete();
            $table->string('external_id', 100);
            $table->string('username')->nullable();
            $table->string('display_name')->nullable();
            $table->string('avatar_url', 2048)->nullable();
            $table->string('profile_url', 2048)->nullable();
            $table->string('status', 30)->default('connected')->index();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('refresh_token_expires_at')->nullable();
            $table->json('granted_scopes')->nullable();
            $table->json('capabilities')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['social_platform_id', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_accounts');
    }
};
