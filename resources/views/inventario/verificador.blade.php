@extends('adminlte::page')

@section('title', 'Verificador de Precios')

@section('content_header')
    <h1><i class="fas fa-search-dollar text-warning"></i> Verificador de Precios</h1>
@stop

@section('content')
<div class="row">
    <div class="col-md-10 mx-auto">
        
        {{-- Tarjeta principal estilo módulo de pasillo --}}
        <div class="card card-dark shadow-lg">
            <div class="card-body text-center py-5" style="background-color: #1a202c; min-height: 450px; display: flex; align-items: center; justify-content: center;">
                
                {{-- Input oculto que recibe el disparo de la pistola lectora --}}
                <input type="text" id="pistola_verificador" autofocus autocomplete="off" style="position: absolute; opacity: 0; top: -100px;">

                {{-- CONTENEDOR 1: ESPERA (Estado inicial) --}}
                <div id="pantalla_espera" class="w-100">
                    <div class="mb-4 text-warning">
                        <i class="fas fa-barcode fa-6x animate-pulse"></i>
                    </div>
                    <h2 class="text-white font-weight-bold mb-2">POR FAVOR ESCANEE UN PRODUCTO</h2>
                    <p class="text-muted text-uppercase" style="letter-spacing: 2px;">Pasa el código de barras por la pistola lectora</p>
                </div>

                {{-- CONTENEDOR 2: RESULTADO (Dinámico por JavaScript) --}}
                <div id="pantalla_resultado" class="w-100" style="display: none;">
                    <h2 id="res_nombre" class="text-light font-weight-bold px-3 mb-3" style="font-size: 2.5rem;">Cargando...</h2>
                    
                    <div class="my-4">
                        <h1 id="res_precio" class="font-weight-bold m-0" style="font-size: 7rem; color: #10b981; text-shadow: 0 0 20px rgba(16,185,129,0.3);">
                            $0.00
                        </h1>
                    </div>

                    <div id="res_stock" class="h4 font-weight-bold"></div>
                </div>

            </div>
            <div class="card-footer text-muted text-center bg-light small">
                <i class="fas fa-info-circle"></i> El sistema mantendrá el enfoque de la pistola de forma automática. No requiere usar el ratón.
            </div>
        </div>

    </div>
</div>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    const inputPistola = document.getElementById('pistola_verificador');
    const pEspera = document.getElementById('pantalla_espera');
    const pResultado = document.getElementById('pantalla_resultado');
    const txtNombre = document.getElementById('res_nombre');
    const txtPrecio = document.getElementById('res_precio');
    const txtStock = document.getElementById('res_stock');

    let temporizadorLimpieza;

    // Forzar el enfoque en el input para la pistola pase lo que pase
    document.addEventListener('click', () => inputPistola.focus());
    document.addEventListener('keydown', () => inputPistola.focus());

    // Capturar el disparo de la pistola (Detecta el Enter automático)
    inputPistola.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const codigo = this.value.trim();
            if (codigo.length > 0) {
                consultarPrecioLote(codigo);
            }
            this.value = ''; // Limpiar para el siguiente escaneo
        }
    });

    async function consultarPrecioLote(codigo) {
        clearTimeout(temporizadorLimpieza); // Cancelar limpieza si escanean otro producto rápido

        try {
            const response = await fetch(`/api/verificar-precio/${codigo}`);
            
            if (!response.ok) throw new Error('No encontrado');
            
            const data = await response.json();

            // Rellenar datos de éxito
            txtNombre.textContent = data.nombre;
            txtPrecio.textContent = `$${parseFloat(data.precio).toFixed(2)}`;
            txtPrecio.style.color = '#10b981'; // Verde para éxito
            
            if (data.con_stock) {
                txtStock.textContent = "✓ Artículo Disponible";
                txtStock.className = "h4 font-weight-bold text-success";
            } else {
                txtStock.textContent = "⚠️ Sin existencias físicas momentáneamente";
                txtStock.className = "h4 font-weight-bold text-warning";
            }

            // En lugar de toastr, usamos una alerta sutil de SweetAlert que no requiere clics y se borra sola
            Swal.fire({
                icon: 'success',
                title: 'Verificado',
                position: 'top-end',
                showConfirmButton: false,
                timer: 1000,
                toast: true
            });

        } catch (error) {
            console.error(error);
            // Manejar códigos no registrados directamente en la pantalla gigante del pasillo
            txtNombre.textContent = "Código de barras no registrado";
            txtPrecio.textContent = "---";
            txtPrecio.style.color = '#dc3545'; // Rojo para error
            txtStock.textContent = "Por favor, consulte con el administrador.";
            txtStock.className = "h4 font-weight-bold text-danger";
            
            // Notificación sutil de error en la esquina
            Swal.fire({
                icon: 'error',
                title: 'No encontrado',
                position: 'top-end',
                showConfirmButton: false,
                timer: 1500,
                toast: true
            });
        }

        // Intercambiar pantallas visuales
        pEspera.style.display = 'none';
        pResultado.style.display = 'block';

        // Auto-limpieza: Regresa al estado de espera tras 5 segundos de inactividad
        temporizadorLimpieza = setTimeout(() => {
            pResultado.style.display = 'none';
            pEspera.style.display = 'block';
        }, 5000);
    }
</script>
@stop