<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Idées et scripts en préparation (Module F).
     */
    public function up(): void
    {
        Schema::create('content_ideas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('hook', 500)->nullable();
            $table->json('title_options')->nullable();
            $table->text('description')->nullable();
            $table->longText('script')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedTinyInteger('priority')->default(2);
            $table->string('status', 20)->default('new')->index();
            $table->json('target_platforms')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();

            // FULLTEXT n'existe que sous MySQL/MariaDB (les tests tournent sous SQLite).
            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $table->fullText(['title', 'description', 'script']);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_ideas');
    }
};
