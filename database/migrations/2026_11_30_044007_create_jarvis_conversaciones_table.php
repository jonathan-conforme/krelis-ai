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
        Schema::create('jarvis_conversaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->string('titulo')->default('Nueva conversación');
            $table->string('proveedor_preferido', 50)->default('ollama');
            $table->timestamp('ultimo_mensaje_en')->nullable();
            $table->timestamps();

            $table->index(['usuario_id', 'ultimo_mensaje_en']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jarvis_conversaciones');
    }
};
