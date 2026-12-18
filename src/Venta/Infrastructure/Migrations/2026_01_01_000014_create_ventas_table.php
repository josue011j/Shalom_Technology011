<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->nullable()->unique();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('vendedor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('orden_servicio_id')->nullable()->constrained('ordenes_servicio')->nullOnDelete();
            $table->string('tipo_comprobante', 20)->default('boleta');
            $table->string('serie', 10);
            $table->unsignedInteger('numero');
            $table->string('cliente_nombre', 200);
            $table->string('cliente_documento', 30)->nullable();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('iva', 10, 2);
            $table->decimal('descuento', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('estado', 20)->default('pendiente');
            $table->date('fecha');
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->unique(['tipo_comprobante', 'serie', 'numero']);
            $table->index(['fecha', 'estado']);
            $table->index('vendedor_id');
            $table->index('cliente_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas');
    }
};
