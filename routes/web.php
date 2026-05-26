<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\VentaController;
use App\Http\Controllers\ReporteController;

/*Route::get('/', function () {
    return view('welcome');
});*/

Route::get('/', function () {
    return redirect()->route('ventas.pos.vista');
});

Route::get('/inventario/entrada', [InventarioController::class, 'vistaEntrada'])->name('inventario.entrada.vista');
Route::post('/inventario/entrada', [InventarioController::class, 'registrarEntrada'])->name('inventario.entrada.guardar');
Route::get('/verificador', [InventarioController::class, 'vistaVerificador'])->name('verificador');
Route::get('/api/productos/buscar/{codigo}', [InventarioController::class, 'buscarProducto']);

Route::get('/inventario/kardex', [InventarioController::class, 'reporteKardex'])->name('inventario.kardex');


Route::get('/ventas/pos', [VentaController::class, 'vistaPOS'])->name('ventas.pos.vista');
Route::post('/ventas/procesar', [VentaController::class, 'procesarVenta'])->name('ventas.procesar');

Route::get('/reportes/ganancias', [ReporteController::class, 'gananciasReales'])->name('reportes.ganancias');



