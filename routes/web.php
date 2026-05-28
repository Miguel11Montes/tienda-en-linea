<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\VentaController;
use App\Http\Controllers\ReporteController;

// Redirección inicial al Punto de Venta
Route::get('/', function () {
    return redirect()->route('ventas.pos.vista');
});

// --- MÓDULO DE INVENTARIO ---
Route::get('/inventario/entrada', [InventarioController::class, 'vistaEntrada'])->name('inventario.entrada.vista');
Route::post('/inventario/entrada', [InventarioController::class, 'registrarEntrada'])->name('inventario.entrada.guardar');
Route::get('/inventario/kardex', [InventarioController::class, 'reporteKardex'])->name('inventario.kardex');

// --- MÓDULO DE VERIFICADOR ---
Route::get('/verificador', [InventarioController::class, 'vistaVerificador'])->name('verificador');


// --- APIS / CONSULTAS EN TIEMPO REAL (Para el JavaScript) ---
// 1. Usada por la pantalla de Entradas de Inventario (Corregida la sintaxis del {codigo})
Route::get('/api/productos/buscar/{codigo}', [InventarioController::class, 'buscarProducto']);

// 2. Usada por la pantalla del Punto de Venta (POS)
Route::get('/api/buscar-producto/{codigo}', [VentaController::class, 'buscarProducto']);

// 3. Usada por la pantalla del Verificador de Precios (🌟 Apuntando al método que suma los lotes PEPS)
Route::get('/api/verificar-precio/{codigo}', [InventarioController::class, 'consultarPrecioVerificador']);


// --- MÓDULO DE VENTAS (POS) ---
Route::get('/ventas/pos', [VentaController::class, 'vistaPOS'])->name('ventas.pos.vista');
Route::post('/ventas/procesar', [VentaController::class, 'procesarVenta'])->name('ventas.procesar');
Route::get('/ventas/ticket/{id}', [VentaController::class, 'imprimirTicket']);
Route::get('/ventas/historial', [VentaController::class, 'historialDelDia'])->name('ventas.historial');

// --- MÓDULO DE REPORTES ---
Route::get('/reportes/ganancias', [ReporteController::class, 'gananciasReales'])->name('reportes.ganancias');