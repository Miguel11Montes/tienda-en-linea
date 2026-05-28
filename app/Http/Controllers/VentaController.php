<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Producto;
use App\Models\LoteInventario;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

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

    // === METODO FALTA: Busca el producto en el POS para la pistola lectora ===
    public function buscarProducto($codigo)
    {
        // 1. Buscar si el producto existe
        $producto = Producto::where('codigo_barras', $codigo)->first();

        if (!$producto) {
            return response()->json([
                'encontrado' => false,
                'mensaje' => 'Producto no registrado en el sistema.'
            ], 404);
        }

        // 2. Buscar el lote PEPS más antiguo que tenga mercancía disponible
        $loteActivo = LoteInventario::where('producto_id', $producto->id)
            ->where('cantidad_actual', '>', 0)
            ->orderBy('created_at', 'asc')
            ->first();

        if (!$loteActivo) {
            return response()->json([
                'encontrado' => false,
                'mensaje' => "El producto '{$producto->nombre}' no tiene stock disponible en ningún lote."
            ], 400);
        }

        // 3. Responder en formato JSON limpio para que JavaScript lo agregue a la tabla
        return response()->json([
            'encontrado' => true,
            'id' => $producto->id,
            'nombre' => $producto->nombre,
            'codigo_barras' => $producto->codigo_barras,
            'precio' => $loteActivo->precio_venta,
            'stock_maximo' => $loteActivo->cantidad_actual
        ]);
    }

    // Genera la vista limpia del ticket lista para mandar a la ticketera
    public function imprimirTicket($id)
    {
        // Traer la venta con sus detalles cargando los productos correspondientes
        $venta = Venta::with('detalles.lote.producto')->findOrFail($id);

        return view('ventas.ticket', compact('venta'));
    }

public function historialDelDia()
{
    // Obtener la fecha de hoy
    $hoy = Carbon::today();

    // Buscar las ventas de hoy con sus detalles de productos sacados de los lotes PEPS
    $ventas = Venta::with('detalles.lote.producto')
        ->whereDate('created_at', $hoy)
        ->orderBy('created_at', 'desc')
        ->get();

    // Sumar el total de dinero ingresado hoy
    $totalDelDia = $ventas->sum('total_pagado');

    //return view('ventas.historial', compact('ventas', $totalDelDia));
    return view('ventas.historial', compact('ventas', 'totalDelDia'));
}
}