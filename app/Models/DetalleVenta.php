<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetalleVenta extends Model
{
    protected $table = 'detalle_ventas';

    protected $fillable = ['venta_id', 'lote_id', 'cantidad', 'precio_unitario_cobrado'];

    // Relación: El detalle pertenece a una venta madre
    public function venta()
    {
        return $this->belongsTo(Venta::class);
    }

    // Relación: El detalle sabe de qué lote exacto salió la mercancía
    public function lote()
    {
        return $this->belongsTo(LoteInventario::class, 'lote_id');
    }
}