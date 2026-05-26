<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoteInventario extends Model
{
    // Le indicamos el nombre exacto de la tabla con guion bajo
    protected $table = 'lotes_inventario'; 

    protected $fillable = [
        'producto_id', 
        'cantidad_inicial', 
        'cantidad_actual', 
        'precio_compra', 
        'precio_venta'
    ];

    // Relación: Un lote pertenece a un producto
    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }
}