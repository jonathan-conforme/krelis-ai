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
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('place_id')->nullable()->unique();
            $table->string('nombre');
            $table->string('telefono')->nullable();
            $table->string('telefono_adicional')->nullable();
            $table->string('correo')->nullable();
            $table->string('ciudad')->nullable();
            $table->string('direccion')->nullable();
            $table->string('website')->nullable();
            $table->string('facebook')->nullable();
            $table->string('estado')->default('nuevo'); // nuevo, contactado, interesado, descartado
            $table->text('notas')->nullable();
            $table->string('fuente')->default('manual'); // manual, google

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
