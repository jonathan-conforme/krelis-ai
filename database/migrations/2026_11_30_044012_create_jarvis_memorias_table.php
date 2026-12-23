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
        Schema::create('jarvis_memorias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->string('categoria', 50)->default('general');
            $table->string('clave', 120)->nullable();
            $table->text('contenido');
            $table->unsignedTinyInteger('importancia')->default(3);
            $table->boolean('activa')->default(true);
            $table->timestamp('ultimo_uso_en')->nullable();
            $table->timestamps();

            $table->index(['usuario_id', 'activa', 'importancia']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jarvis_memorias');
    }
};
