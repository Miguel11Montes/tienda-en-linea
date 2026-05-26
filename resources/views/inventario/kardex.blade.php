@extends('adminlte::page')

@section('title', 'Kardex PEPS')

@section('content_header')
    <h1><i class="fas fa-book text-info"></i> Reporte de Kardex (Lotes PEPS)</h1>
@stop

@section('content')
<div class="row">
    <div class="col-12">
        
        <div class="card card-outline card-info shadow-sm">
            <div class="card-header border-0">
                <h3 class="card-title">Historial y desglose de existencias por capas (FIFO)</h3>
                <div class="card-tools">
                    <a href="{{ route('inventario.entrada.vista') }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus"></i> Nueva Entrada
                    </a>
                </div>
            </div>
            
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover m-0 align-middle">
                        <thead class="bg-light text-uppercase" style="font-size: 0.8rem; letter-spacing: 0.5px;">
                            <tr>
                                <th>Fecha Entrada</th>
                                <th>Código Barras</th>
                                <th>Descripción</th>
                                <th class="text-center bg-secondary text-white py-2" style="width: 110px;">Cant. Inicial</th>
                                <th class="text-center bg-danger text-white py-2" style="width: 110px;">Vendidos</th>
                                <th class="text-center bg-success text-white py-2" style="width: 110px;">Stock Actual</th>
                                <th>Costo Compra</th>
                                <th>P. Venta (+30%)</th>
                                <th class="text-center">Estado Lote</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lotes as $lote)
                                @php
                                    $unidadesVendidas = $lote->cantidad_inicial - $lote->cantidad_actual;
                                @endphp
                                <tr>
                                    <td>{{ $lote->created_at->format('d/m/Y H:i') }}</td>
                                    <td><code class="text-dark font-weight-bold">{{ $lote->producto->codigo_barras }}</code></td>
                                    <td class="text-secondary font-weight-bold">{{ $lote->producto->nombre }}</td>
                                    <td class="text-center font-weight-bold">{{ $lote->cantidad_inicial }}</td>
                                    <td class="text-center text-danger font-weight-bold">{{ $unidadesVendidas }}</td>
                                    <td class="text-center text-success font-weight-bold bg-light" style="font-size: 1.05rem;">
                                        {{ $lote->cantidad_actual }}
                                    </td>
                                    <td>${{ number_format($lote->precio_compra, 2) }}</td>
                                    <td class="text-primary font-weight-bold">${{ number_format($lote->precio_venta, 2) }}</td>
                                    <td class="text-center">
                                        @if($lote->cantidad_actual === 0)
                                            <span class="badge badge-danger p-2 text-uppercase"><i class="fas fa-times-circle"></i> Agotado</span>
                                        @elseif($lote->cantidad_actual < $lote->cantidad_inicial)
                                            <span class="badge badge-warning p-2 text-uppercase"><i class="fas fa-hourglass-half"></i> En Consumo</span>
                                        @else
                                            <span class="badge badge-success p-2 text-uppercase"><i class="fas fa-check-circle"></i> Intacto</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <i class="fas fa-folder-open fa-3x mb-3 text-gray"></i><br>
                                        <h5>No hay registros de lotes ingresados en el Kardex actualmente.</h5>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Paginación nativa de Bootstrap adaptada por AdminLTE --}}
            @if($lotes->hasPages())
                <div class="card-footer bg-white clearfix">
                    <div class="float-right m-0">
                        {{ $lotes->links() }}
                    </div>
                </div>
            @endif
        </div>

    </div>
</div>
@stop