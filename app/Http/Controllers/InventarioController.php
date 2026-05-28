<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Producto;
use App\Models\LoteInventario;
use Illuminate\Support\Facades\DB;

class InventarioController extends Controller
{
    // Renderiza la vista de AdminLTE para entradas
    public function vistaEntrada()
    {
        return view('inventario.entrada');
    }

    // Procesa el formulario del nuevo lote
    public function registrarEntrada(Request $request)
    {
        $request->validate([
            'codigo_barras' => 'required|string|max:50',
            'nombre' => 'required|string|max:150',
            'cantidad' => 'required|integer|min:1',
            'precio_compra' => 'required|numeric|min:0.01',
        ]);

        try {
            DB::transaction(function () use ($request) {
                // 1. Busca el producto, si no existe lo crea
                $producto = Producto::firstOrCreate(
                    ['codigo_barras' => $request->codigo_barras],
                    ['nombre' => $request->nombre]
                );

                // 2. Calcula la ganancia del 30% automático
                $precioVenta = $request->precio_compra * 1.30;

                // 3. Registra el lote en MariaDB (Kardex PEPS)
                LoteInventario::create([
                    'producto_id' => $producto->id,
                    'cantidad_inicial' => $request->cantidad,
                    'cantidad_actual' => $request->cantidad,
                    'precio_compra' => $request->precio_compra,
                    'precio_venta' => $precioVenta,
                ]);
            });

            return redirect()->route('inventario.entrada.vista')->with('success', '¡Lote registrado correctamente con el +30% de ganancia!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error al guardar: ' . $e->getMessage())->withInput();
        }
    }

    // API rápida para que la pistola autocomplete el nombre si el producto ya existe (Usada en entradas)
    public function buscarProducto($codigo)
    {
        $producto = Producto::where('codigo_barras', $codigo)->first();
        return response()->json([
            'existe' => (bool)$producto,
            'nombre' => $producto ? $producto->nombre : ''
        ]);
    }

    // Muestra el reporte del Kardex por lotes dentro de AdminLTE
    public function reporteKardex()
    {
        // Obtenemos los lotes con sus productos usando Eager Loading para mayor velocidad
        $lotes = LoteInventario::with('producto')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('inventario.kardex', compact('lotes'));
    }

    // Renderiza la vista del verificador
    public function vistaVerificador()
    {
        return view('inventario.verificador');
    }

    // 🌟 API CORREGIDA: Calcula el stock sumando todas las capas PEPS para el verificador
    public function consultarPrecioVerificador($codigo)
    {
        $producto = Producto::where('codigo_barras', $codigo)->first();

        if (!$producto) {
            return response()->json(['encontrado' => false], 404);
        }

        // 1. Sumar las existencias reales de TODOS los lotes vigentes de este producto
        $stockTotalGlobal = LoteInventario::where('producto_id', $producto->id)->sum('cantidad_actual');

        // 2. Buscar el lote activo según PEPS (el más antiguo que conserve stock) para mostrar su precio de venta
        $loteActivo = LoteInventario::where('producto_id', $producto->id)
            ->where('cantidad_actual', '>', 0)
            ->orderBy('created_at', 'asc')
            ->first();

        // 3. Si por alguna razón todo está en 0, usamos el último lote registrado para tener una referencia de precio
        if (!$loteActivo) {
            $loteActivo = LoteInventario::where('producto_id', $producto->id)
                ->orderBy('created_at', 'desc')
                ->first();
        }

        return response()->json([
            'encontrado' => true,
            'nombre' => $producto->nombre,
            'precio' => $loteActivo ? number_format($loteActivo->precio_venta, 2, '.', '') : '0.00',
            'con_stock' => $stockTotalGlobal > 0 // 🔥 Ahora evalúa la suma total. Si da 29, será TRUE de inmediato.
        ]);
    }
}