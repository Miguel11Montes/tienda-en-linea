<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Venta extends Model
{
    protected $fillable = ['total_pagado'];

    // Relación: Una venta tiene muchos detalles de artículos vendidos
    public function detalles()
    {
        return $this->hasMany(DetalleVenta::class);
    }
}