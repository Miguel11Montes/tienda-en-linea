<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DetalleVenta;
use Carbon\Carbon;

class ReporteController extends Controller
{
    /**
     * Calcula y muestra las utilidades netas reales basándose en los lotes PEPS vendidos.
     */
    public function gananciasReales(Request $request)
    {
        // 1. Filtro de fechas (Por defecto, muestra los últimos 30 días)
        $fechaInicio = $request->input('fecha_inicio') 
            ? Carbon::parse($request->input('fecha_inicio'))->startOfDay() 
            : Carbon::now()->subDays(30)->startOfDay();
            
        $fechaFin = $request->input('fecha_fin') 
            ? Carbon::parse($request->input('fecha_fin'))->endOfDay() 
            : Carbon::now()->endOfDay();

        // 2. Traer el detalle de las ventas en ese rango con sus respectivos lotes y productos
        $detalles = DetalleVenta::with(['lote.producto', 'venta'])
            ->whereHas('venta', function ($query) use ($fechaInicio, $fechaFin) {
                $query->whereBetween('created_at', [$fechaInicio, $fechaFin]);
            })
            ->get();

        // 3. Inicializar variables para las tarjetas métricas (KPIs)
        $totalIngresos = 0; 
        $totalCostos = 0;   
        $totalUnidades = 0;
        $rentabilidadProductos = [];

        // 4. Procesar el algoritmo financiero fila por fila
        foreach ($detalles as $detalle) {
            $cantidad = $detalle->cantidad;
            $precioVentaCobrado = (float) $detalle->precio_unitario_cobrado;
            $precioCompraOriginal = (float) $detalle->lote->precio_compra;

            $subtotalVenta = $cantidad * $precioVentaCobrado;
            $subtotalCosto = $cantidad * $precioCompraOriginal;

            $totalIngresos += $subtotalVenta;
            $totalCostos += $subtotalCosto;
            $totalUnidades += $cantidad;

            // Agrupar datos por producto para saber cuál deja más dinero neto
            $nombreProducto = $detalle->lote->producto->nombre;
            if (!isset($rentabilidadProductos[$nombreProducto])) {
                $rentabilidadProductos[$nombreProducto] = [
                    'unidades' => 0,
                    'ingresos' => 0,
                    'costos' => 0,
                    'ganancia' => 0
                ];
            }

            $rentabilidadProductos[$nombreProducto]['unidades'] += $cantidad;
            $rentabilidadProductos[$nombreProducto]['ingresos'] += $subtotalVenta;
            $rentabilidadProductos[$nombreProducto]['costos'] += $subtotalCosto;
            $rentabilidadProductos[$nombreProducto]['ganancia'] += ($subtotalVenta - $subtotalCosto);
        }

        // Utilidad Neta Real
        $utilidadNeta = $totalIngresos - $totalCostos;
        $margenReal = $totalIngresos > 0 ? ($utilidadNeta / $totalIngresos) * 100 : 0;

        // Ordenar los productos de mayor a menor ganancia generada
        uasort($rentabilidadProductos, function ($a, $b) {
            return $b['ganancia'] <=> $a['ganancia'];
        });

        return view('reportes.ganancias', [
            'totalIngresos' => $totalIngresos,
            'totalCostos' => $totalCostos,
            'utilidadNeta' => $utilidadNeta,
            'totalUnidades' => $totalUnidades,
            'margenReal' => $margenReal,
            'productosRentables' => array_slice($rentabilidadProductos, 0, 10), // Top 10
            'fechaInicio' => $fechaInicio->format('Y-m-d'),
            'fechaFin' => $fechaFin->format('Y-m-d')
        ]);
    }
}