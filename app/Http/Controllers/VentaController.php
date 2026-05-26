<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Producto;
use App\Models\LoteInventario;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;

class VentaController extends Controller
{
    // Muestra la interfaz del POS en AdminLTE
    public function vistaPOS()
    {
        return view('ventas.pos');
    }

    // Algoritmo PEPS para procesar la salida de stock de MariaDB
    public function procesarVenta(Request $request)
    {
        $request->validate([
            'productos' => 'required|array|min:1',
            'productos.*.codigo_barras' => 'required|string',
            'productos.*.cantidad' => 'required|integer|min:1',
        ]);

        try {
            // Transacción en MariaDB (Motores InnoDB)
            $ventaId = DB::transaction(function () use ($request) {
                
                $venta = Venta::create(['total_pagado' => 0]);
                $granTotalVenta = 0;

                foreach ($request->productos as $item) {
                    $producto = Producto::where('codigo_barras', $item['codigo_barras'])->first();
                    
                    if (!$producto) {
                        throw new \Exception("El producto con código '{$item['codigo_barras']}' no existe.");
                    }

                    $cantidadPorVender = $item['cantidad'];

                    // --- ALGORITMO PEPS / FIFO ---
                    while ($cantidadPorVender > 0) {
                        // Buscar el lote más antiguo con existencias
                        $lote = LoteInventario::where('producto_id', $producto->id)
                            ->where('cantidad_actual', '>', 0)
                            ->orderBy('created_at', 'asc')
                            ->first();

                        if (!$lote) {
                            throw new \Exception("Stock insuficiente para el producto: '{$producto->nombre}'.");
                        }

                        $precioCobro = $lote->precio_venta;

                        if ($lote->cantidad_actual >= $cantidadPorVender) {
                            // El lote actual cubre toda la demanda
                            $lote->decrement('cantidad_actual', $cantidadPorVender);
                            
                            $venta->detalles()->create([
                                'lote_id' => $lote->id,
                                'cantidad' => $cantidadPorVender,
                                'precio_unitario_cobrado' => $precioCobro
                            ]);

                            $granTotalVenta += ($cantidadPorVender * $precioCobro);
                            $cantidadPorVender = 0; 
                        } else {
                            // El lote no alcanza, consumimos lo que queda y saltamos al siguiente
                            $cantidadTomada = $lote->cantidad_actual;
                            $cantidadPorVender -= $cantidadTomada;

                            $lote->update(['cantidad_actual' => 0]);

                            $venta->detalles()->create([
                                'lote_id' => $lote->id,
                                'cantidad' => $cantidadTomada,
                                'precio_unitario_cobrado' => $precioCobro
                            ]);

                            $granTotalVenta += ($cantidadTomada * $precioCobro);
                        }
                    }
                }

                // Guardamos el total definitivo de la compra
                $venta->update(['total_pagado' => $granTotalVenta]);
                return $venta->id;
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Venta procesada con éxito. Inventario PEPS actualizado.',
                'venta_id' => $ventaId
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }
}