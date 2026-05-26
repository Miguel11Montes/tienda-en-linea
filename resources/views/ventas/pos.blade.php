@extends('adminlte::page')

@section('title', 'Punto de Venta POS')

@section('content_header')
    <h1><i class="fas fa-shopping-cart text-success"></i> Terminal Punto de Venta (POS)</h1>
@stop

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="row">
    <div class="col-lg-8">
        {{-- Caja de Escaneo de la pistola --}}
        <div class="card card-dark shadow-sm mb-3">
            <div class="card-body p-2 bg-dark">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-warning text-dark fw-bold"><i class="fas fa-barcode"></i> SCANNER ACTIVO</span>
                    </div>
                    <input type="text" id="pistola_input" class="form-control form-control-lg text-bold" 
                           autofocus autocomplete="off" placeholder="Pasa la pistola sobre el código de barras...">
                </div>
            </div>
        </div>

        {{-- Tabla de artículos --}}
        <div class="card card-outline card-success shadow-sm">
            <div class="card-body p-0" style="max-height: 450px; overflow-y: auto;">
                <table class="table table-hover m-0 align-middle">
                    <thead class="table-light text-uppercase font-weight-bold" style="font-size: 0.85rem;">
                        <tr>
                            <th>Código</th>
                            <th>Descripción</th>
                            <th class="text-center" style="width: 120px;">Cantidad</th>
                            <th class="text-right">Precio Est.</th>
                            <th class="text-right">Subtotal</th>
                            <th class="text-center">Quitar</th>
                        </tr>
                    </thead>
                    <tbody id="carrito_body">
                        <tr id="carrito_vacio">
                            <td colspan="6" class="text-center py-5 text-muted">
                                <h5><i class="fas fa-shopping-basket fa-2x mb-3 text-gray"></i><br>Ningún producto escaneado. ¡Dispara la pistola!</h5>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-success card-outline shadow-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold"><i class="fas fa-receipt"></i> Resumen de Cuenta</h3>
            </div>
            <div class="card-body">
                <div class="text-center bg-dark rounded p-3 mb-4">
                    <span class="text-muted text-uppercase small d-block">Total a Cobrar</span>
                    <h1 class="display-4 font-weight-bold text-success m-0" id="gran_total">$0.00</h1>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Artículos en Carrito:</span>
                    <strong id="total_articulos" class="text-dark">0 unidades</strong>
                </div>
                <hr>

                <button id="btn_cobrar" class="btn btn-success btn-lg btn-block py-3 font-weight-bold shadow" disabled>
                    <i class="fas fa-money-bill-wave"></i> COBRAR VENTA (ENTER)
                </button>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    const pistolaInput = document.getElementById('pistola_input');
    const carritoBody = document.getElementById('carrito_body');
    const carritoVacio = document.getElementById('carrito_vacio');
    const granTotalElement = document.getElementById('gran_total');
    const totalArticulosElement = document.getElementById('total_articulos');
    const btnCobrar = document.getElementById('btn_cobrar');

    let carrito = [];

    // Forzar foco continuo para la pistola lectora
    document.addEventListener('click', (e) => {
        if (e.target.tagName !== 'INPUT') {
            pistolaInput.focus();
        }
    });

    // Capturar evento 'Enter' que envía la pistola automáticamente
    pistolaInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const codigo = this.value.trim();
            if (codigo.length > 0) {
                agregarAlCarrito(codigo);
            }
            this.value = '';
        }
    });

    // Buscar el producto mediante API e inyectarlo al carrito local
    async function agregarAlCarrito(codigo) {
        const existente = carrito.find(item => item.codigo_barras === codigo);
        if (existente) {
            existente.cantidad += 1;
            actualizarTabla();
            return;
        }

        try {
            // Reutilizamos el buscador del controlador de inventario
            const response = await fetch(`/api/productos/buscar/${codigo}`);
            const data = await response.json();

            if (data.existe) {
                // Hacemos una consulta rápida para traer el precio vigente de venta
                const resPrecio = await fetch(`/api/verificar-precio/${codigo}`);
                const dataPrecio = await resPrecio.json();

                carrito.push({
                    codigo_barras: codigo,
                    nombre: data.nombre,
                    cantidad: 1,
                    precio: parseFloat(dataPrecio.precio)
                });
                actualizarTabla();
                toastr.success('Artículo agregado.');
            } else {
                toastr.error('El código escaneado no está registrado en el sistema.');
            }
        } catch (error) {
            console.error(error);
        }
    }

    // Renderizar los cambios en la pantalla
    function actualizarTabla() {
        if (carrito.length === 0) {
            carritoVacio.style.display = '';
            btnCobrar.disabled = true;
            granTotalElement.textContent = '$0.00';
            totalArticulosElement.textContent = '0 unidades';
            return;
        }

        carritoVacio.style.display = 'none';
        btnCobrar.disabled = false;

        let html = '';
        let totalDinero = 0;
        let totalUnidades = 0;

        carrito.forEach((item, index) => {
            const subtotal = item.cantidad * item.precio;
            totalDinero += subtotal;
            totalUnidades += item.cantidad;

            html += `
                <tr>
                    <td><code>${item.codigo_barras}</code></td>
                    <td class="text-secondary font-weight-bold">${item.nombre}</td>
                    <td class="text-center">
                        <input type="number" class="form-control form-control-sm text-center font-weight-bold mx-auto" 
                               value="${item.cantidad}" min="1" style="width: 70px;"
                               onchange="cambiarCantidad(${index}, this.value)">
                    </td>
                    <td class="text-right">$${item.precio.toFixed(2)}</td>
                    <td class="text-right font-weight-bold text-dark">$${subtotal.toFixed(2)}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-danger" onclick="eliminarItem(${index})"><i class="fas fa-trash-alt"></i></button>
                    </td>
                </tr>
            `;
        });

        carritoBody.innerHTML = html;
        granTotalElement.textContent = `$${totalDinero.toFixed(2)}`;
        totalArticulosElement.textContent = `${totalUnidades} unidades`;
    }

    function cambiarCantidad(index, valor) {
        const cant = parseInt(valor);
        if (cant > 0) {
            carrito[index].cantidad = cant;
            actualizarTabla();
        }
    }

    function eliminarItem(index) {
        carrito.splice(index, 1);
        actualizarTabla();
    }

    // Enviar el carrito al controlador de Laravel para aplicar PEPS en MariaDB
    btnCobrar.addEventListener('click', async () => {
        if (carrito.length === 0) return;

        btnCobrar.disabled = true;
        btnCobrar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> PROCESANDO...';

        try {
            const response = await fetch('/ventas/procesar', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ productos: carrito })
            });

            const res = await response.json();

            if (res.status === 'success') {
                Swal.fire('¡Venta Exitosa!', res.message, 'success'); // Alerta SweetAlert nativa en AdminLTE
                carrito = [];
                actualizarTabla();
            } else {
                Swal.fire('Error de Inventario', res.message, 'error');
                btnCobrar.disabled = false;
                btnCobrar.innerHTML = '<i class="fas fa-money-bill-wave"></i> COBRAR VENTA (ENTER)';
            }
        } catch (error) {
            Swal.fire('Error de Sistema', 'No se pudo comunicar con el servidor.', 'error');
            btnCobrar.disabled = false;
            btnCobrar.innerHTML = '<i class="fas fa-money-bill-wave"></i> COBRAR VENTA (ENTER)';
        }
    });
</script>
@stop