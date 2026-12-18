<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->nullable()->unique();
            $table->string('nombre', 150);
            $table->string('categoria', 30)->default('repuesto');
            $table->string('marca', 80)->nullable();
            $table->string('modelo', 120)->nullable();
            $table->string('descripcion', 500)->nullable();
            $table->decimal('precio', 10, 2);
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('stock_minimo')->default(2);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['categoria', 'activo']);
            $table->index('nombre');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
