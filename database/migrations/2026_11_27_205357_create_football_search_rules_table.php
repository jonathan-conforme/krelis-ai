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
        Schema::create('football_search_rules', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('consulta');
            $table->string('pais', 10)->default('ec');
            $table->string('idioma', 10)->default('es');
            $table->string('rango_fechas', 30)->nullable();
            $table->string('categoria', 50)->default('general'); // resumen, estadisticas, noticias, analisis, general
            $table->boolean('activa')->default(true);
            $table->timestamp('ultima_ejecucion_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('football_search_rules');
    }
};
