@extends('adminlte::page')

@section('title', 'Corte e Historial Diario')

@section('content_header')
    <h1><i class="fas fa-history text-primary"></i> Ventas y Corte del Día</h1>
@stop

@section('content')
<div class="row">
    {{-- Tarjeta del Corte de Caja --}}
    <div class="col-md-4">
        <div class="card card-outline card-success shadow-sm">
            <div class="card-body text-center">
                <h5 class="text-muted text-uppercase small font-weight-bold">Total Acumulado Hoy</h5>
                <h1 class="display-4 font-weight-bold text-success">${{ number_format($totalDelDia, 2) }}</h1>
                <p class="text-secondary mb-0"><i class="fas fa-calendar-day"></i> Fecha: {{ date('d/m/Y') }}</p>
            </div>
        </div>
    </div>

    {{-- Tabla de las ventas procesadas --}}
    <div class="col-md-8">
        <div class="card card-dark shadow-sm">
            <div class="card-header">
                <h3 class="card-title font-weight-bold"><i class="fas fa-list"></i> Registro de Folios</h3>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover m-0">
                    <thead class="table-light">
                        <tr>
                            <th>Folio</th>
                            <th>Hora</th>
                            <th>Artículos vendidos</th>
                            <th class="text-right">Total Cobrado</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ventas as $v)
                        <tr>
                            <td><code>#{{ $v->id }}</code></td>
                            <td>{{ $v->created_at->format('h:i A') }}</td>
                            <td>
                                <ul class="list-unstyled mb-0 small text-secondary">
                                    @foreach($v->detalles as $d)
                                        <li>• {{ $d->cantidad }}x {{ $d->lote->producto->nombre }}</li>
                                    @endforeach
                                </ul>
                            </td>
                            <td class="text-right font-weight-bold text-dark">${{ number_format($v->total_pagado, 2) }}</td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-info" onclick="reimprimirTicket({{ $v->id }})">
                                    <i class="fas fa-print"></i> Ticket
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                <i class="fas fa-cash-register fa-2x mb-2"></i><br>No se han registrado ventas el día de hoy.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    function reimprimirTicket(ventaId) {
        // Llama a la misma ruta que genera el formato térmico que creamos hace un momento
        window.open(`/ventas/ticket/${ventaId}`, '_blank', 'width=400,height=600');
    }
</script>
@stop