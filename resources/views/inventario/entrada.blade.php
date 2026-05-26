@extends('adminlte::page')

@section('title', 'Entrada de Almacén')

@section('content_header')
    <h1><i class="fas fa-box-open text-primary"></i> Registro de Entradas (Lotes PEPS)</h1>
@stop

@section('content')
<div class="row">
    <div class="col-md-8 mx-auto">
        
        {{-- Alertas nativas de AdminLTE --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <h5><i class="icon fas fa-check"></i> ¡Éxito!</h5>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <h5><i class="icon fas fa-ban"></i> Error</h5>
                {{ session('error') }}
            </div>
        @endif

        {{-- Tarjeta/Card componente de AdminLTE --}}
        <div class="card card-outline card-primary shadow">
            <div class="card-header">
                <h3 class="card-title">Escanee el consumible para ingresar stock</h3>
            </div>
            
            <form action="{{ route('inventario.entrada.guardar') }}" method="POST">
                @csrf
                <div class="card-body">
                    
                    {{-- Campo Código de Barras (Donde dispara la pistola) --}}
                    <div class="form-group">
                        <label for="codigo_barras"><i class="fas fa-barcode"></i> Código de Barras</label>
                        <input type="text" name="codigo_barras" id="codigo_barras" 
                               class="form-control form-control-lg @error('codigo_barras') is-invalid @enderror" 
                               value="{{ old('codigo_barras') }}" autofocus autocomplete="off" required
                               placeholder="Dispara la pistola lectora aquí...">
                        @error('codigo_barras')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Campo Nombre del Producto --}}
                    <div class="form-group">
                        <label for="nombre"><i class="fas fa-tag"></i> Nombre del Producto</label>
                        <input type="text" name="nombre" id="nombre" 
                               class="form-control @error('nombre') is-invalid @enderror" 
                               value="{{ old('nombre') }}" required placeholder="Nombre del consumible">
                        <small id="info_producto" class="form-text text-muted">Si el producto es nuevo, escriba su nombre. Si ya existe, se autocompletará.</small>
                        @error('nombre')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="row">
                        {{-- Campo Cantidad --}}
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="cantidad"><i class="fas fa-calculator"></i> Cantidad Recibida</label>
                                <input type="number" name="cantidad" id="cantidad" min="1" 
                                       class="form-control @error('cantidad') is-invalid @enderror" 
                                       value="{{ old('cantidad') }}" required placeholder="Ej: 50">
                                @error('cantidad')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        {{-- Campo Precio de Compra --}}
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="precio_compra"><i class="fas fa-dollar-sign"></i> Precio de Compra (Costo)</label>
                                <input type="number" name="precio_compra" id="precio_compra" step="0.01" min="0.01"
                                       class="form-control @error('precio_compra') is-invalid @enderror" 
                                       value="{{ old('precio_compra') }}" required placeholder="0.00">
                                @error('precio_compra')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Cuadro Informativo del 30% automático (Componente Callout de AdminLTE) --}}
                    <div class="callout callout-info mt-3 bg-light">
                        <h5><i class="fas fa-percentage text-info"></i> Margen de Utilidad Protegido</h5>
                        <p class="m-0">El sistema calculará automáticamente un <strong>30% de ganancia</strong> sobre el costo de compra ingresado para fijar el precio final de venta en la terminal (POS).</p>
                    </div>

                </div>

                <div class="card-footer text-right">
                    <button type="submit" class="btn btn-primary btn-lg px-5">
                        <i class="fas fa-save"></i> Guardar Entrada
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>
@stop

{{-- Sección de JavaScript para la interactividad de la pistola y AJAX --}}
@section('js')
<script>
    const inputCodigo = document.getElementById('codigo_barras');
    const inputNombre = document.getElementById('nombre');

    // Forzar el enfoque en el campo del código de barras al hacer clic en la tarjeta
    document.addEventListener('click', (e) => {
        // Evita quitar el foco si el usuario está escribiendo el nombre o las cantidades manualmente
        if (e.target.tagName !== 'INPUT') {
            inputCodigo.focus();
        }
    });

    // Escuchar el disparo de la pistola (Detecta el salto de línea 'Enter')
    inputCodigo.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault(); // Evita que se envíe el formulario incompleto
            const codigo = this.value.trim();

            if (codigo.length > 0) {
                buscarProductoBD(codigo);
            }
        }
    });

    // Consultar a MariaDB mediante la API si el código ya tiene un nombre registrado
    async function buscarProductoBD(codigo) {
        try {
            const response = await fetch(`/api/productos/buscar/${codigo}`);
            const data = await response.json();

            if (data.existe) {
                inputNombre.value = data.nombre;
                inputNombre.readOnly = true; // Bloqueamos el campo porque ya existe
                document.getElementById('cantidad').focus(); // Saltamos al campo cantidad automáticamente
                toastr.success('Producto encontrado en el catálogo.'); // Alerta Toast nativa de AdminLTE
            } else {
                inputNombre.value = '';
                inputNombre.readOnly = false; // Lo habilitamos para escribir el nombre del producto nuevo
                inputNombre.focus();
                toastr.info('Producto nuevo detectado. Asigne un nombre.');
            }
        } catch (error) {
            console.error("Error en la consulta AJAX:", error);
        }
    }
</script>
@stop