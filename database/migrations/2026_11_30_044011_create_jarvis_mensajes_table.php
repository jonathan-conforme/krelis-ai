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
        Schema::create('jarvis_mensajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversacion_id')->constrained('jarvis_conversaciones')->cascadeOnDelete();
            $table->string('rol', 20);
            $table->longText('contenido');
            $table->string('proveedor', 50)->nullable();
            $table->string('modelo', 100)->nullable();
            $table->unsignedInteger('tokens_entrada')->nullable();
            $table->unsignedInteger('tokens_salida')->nullable();
            $table->json('metadatos')->nullable();
            $table->timestamps();

            $table->index(['conversacion_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jarvis_mensajes');
    }
};
