@extends('adminlte::page')

@section('title', 'Reporte de Ganancias')

@section('content_header')
    <h1><i class="fas fa-chart-line text-chart"></i> Reporte Financiero de Utilidades</h1>
@stop

@section('content')
<div class="card card-outline card-dark shadow-sm">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('reportes.ganancias') }}" class="row g-3 align-items-center justify-content-end">
            <div class="col-md-3">
                <div class="input-group input-group-sm">
                    <div class="input-group-prepend"><span class="input-group-text">Desde</span></div>
                    <input type="date" name="fecha_inicio" class="form-control" value="{{ $fechaInicio }}">
                </div>
            </div>
            <div class="col-md-3">
                <div class="input-group input-group-sm">
                    <div class="input-group-prepend"><span class="input-group-text">Hasta</span></div>
                    <input type="date" name="fecha_fin" class="form-control" value="{{ $fechaFin }}">
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-dark btn-sm btn-block">
                    <i class="fas fa-filter"></i> Filtrar Rango
                </button>
            </div>
        </form>
    </div>
</div>

<div class="row">
    <div class="col-lg-4 col-6">
        <div class="small-box bg-info shadow-sm">
            <div class="inner">
                <h3>${{ number_format($totalIngresos, 2) }}</h3>
                <p>Ingreso Total (Caja)</p>
            </div>
            <div class="icon"><i class="fas fa-cash-register"></i></div>
        </div>
    </div>
    
    <div class="col-lg-4 col-6">
        <div class="small-box bg-secondary shadow-sm">
            <div class="inner">
                <h3>${{ number_format($totalCostos, 2) }}</h3>
                <p>Costo de Mercancía Vendida</p>
            </div>
            <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
        </div>
    </div>

    <div class="col-lg-4 col-12">
        <div class="small-box bg-success shadow-sm">
            <div class="inner">
                <h3>${{ number_format($utilidadNeta, 2) }}</h3>
                <p>Utilidad Neta Real (Margen: {{ number_format($margenReal, 1) }}%)</p>
            </div>
            <div class="icon"><i class="fas fa-wallet"></i></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card card-outline card-success shadow-sm">
            <div class="card-header border-0">
                <h3 class="card-title font-weight-bold text-secondary">
                    <i class="fas fa-star text-warning"></i> Top 10 Productos Más Rentables del Periodo
                </h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover m-0 align-middle">
                        <thead class="thead-light text-uppercase small">
                            <tr>
                                <th>Nombre del Producto</th>
                                <th class="text-center">Unidades Desplazadas</th>
                                <th class="text-right">Ingresos en Caja</th>
                                <th class="text-right">Costo de Adquisición</th>
                                <th class="text-right text-success font-weight-bold">Utilidad Neta Generada</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($productosRentables as $nombre => $valores)
                                <tr>
                                    <td class="font-weight-bold text-dark">{{ $nombre }}</td>
                                    <td class="text-center font-weight-bold text-muted">{{ $valores['unidades'] }} u</td>
                                    <td class="text-right">${{ number_format($valores['ingresos'], 2) }}</td>
                                    <td class="text-right text-muted">${{ number_format($valores['costos'], 2) }}</td>
                                    <td class="text-right font-weight-bold text-success" style="font-size: 1.05rem;">
                                        +${{ number_format($valores['ganancia'], 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="fas fa-chart-bar fa-3x mb-3 text-gray"></i><br>
                                        <h5>No se registran transacciones en este rango de fechas.</h5>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white text-muted text-right small">
                Volumen operativo total: <strong>{{ $totalUnidades }} unidades</strong> vendidas.
            </div>
        </div>
    </div>
</div>
@stop