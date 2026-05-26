<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabla de Productos (Datos Maestros)
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_barras', 50)->unique()->index(); // Indexado para la pistola
            $table->string('nombre', 150);
            $table->timestamps();
        });

        // 2. Tabla de Lotes de Almacén (El motor del Kardex PEPS)
        Schema::create('lotes_inventario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->onDelete('cascade');
            $table->integer('cantidad_inicial'); 
            $table->integer('cantidad_actual'); // Aquí restará el algoritmo PEPS
            $table->decimal('precio_compra', 18, 4);
            $table->decimal('precio_venta', 18, 4); // Costo + 30% automático
            $table->timestamps(); // created_at define qué lote es el más antiguo
        });

        // 3. Tabla de Ventas (Cabecera de salidas)
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->decimal('total_pagado', 18, 4);
            $table->timestamps();
        });

        // 4. Detalle de Ventas (Historial exacto ligado a cada lote)
        Schema::create('detalle_ventas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->constrained('ventas')->onDelete('cascade');
            $table->foreignId('lote_id')->constrained('lotes_inventario');
            $table->integer('cantidad');
            $table->decimal('precio_unitario_cobrado', 18, 4);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_ventas');
        Schema::dropIfExists('ventas');
        Schema::dropIfExists('lotes_inventario');
        Schema::dropIfExists('productos');
    }
};