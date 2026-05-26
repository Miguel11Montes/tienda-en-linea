<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $fillable = ['codigo_barras', 'nombre'];

    // Relación: Un producto puede tener muchos lotes ingresados
    public function lotes()
    {
        return $this->hasMany(LoteInventario::class);
    }
}