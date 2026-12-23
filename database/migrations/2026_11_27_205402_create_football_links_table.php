<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('football_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regla_busqueda_id')
                ->nullable()
                ->constrained('football_search_rules')
                ->nullOnDelete();
            $table->string('titulo');
            $table->text('url');
            $table->string('url_hash', 64)->unique();
            $table->string('dominio')->index();
            $table->text('resumen_texto')->nullable();
            $table->string('categoria', 50)->default('general')->index();
            $table->boolean('es_favorito')->default(false)->index();
            $table->boolean('archivado')->default(false)->index();
            $table->text('notas')->nullable();
            $table->timestamp('encontrado_at')->nullable();
            $table->timestamps();

            $table->index(['archivado', 'es_favorito', 'encontrado_at'], 'idx_links_bandeja_orden');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('football_links');
    }
};
