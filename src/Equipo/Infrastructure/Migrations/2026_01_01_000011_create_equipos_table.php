<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->string('tipo', 20)->default('celular');
            $table->string('marca', 80);
            $table->string('modelo', 120);
            $table->string('numero_serie', 80)->nullable();
            $table->string('color', 50)->nullable();
            $table->string('accesorios', 300)->nullable();
            $table->string('observaciones', 500)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['cliente_id', 'activo']);
            $table->index('tipo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipos');
    }
};
