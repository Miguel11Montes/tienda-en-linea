<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ticket Venta #{{ $venta->id }}</title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; font-size: 12px; width: 280px; margin: 0; padding: 10px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .linea { border-top: 1px dashed #000; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; }
        .total { font-size: 14px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="text-center">
        <h3>MI TIENDITA S.A.</h3>
        <p>Folio Recibo: #{{ $venta->id }}<br>
        Fecha: {{ $venta->created_at->format('d/m/Y H:i') }}</p>
    </div>
    
    <div class="linea"></div>
    
    <table>
        <thead>
            <tr>
                <th>Cant</th>
                <th align="left">Descrip</th>
                <th align="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($venta->detalles as $detalle)
            <tr>
                <td align="center">{{ $detalle->cantidad }}</td>
                <td>{{ substr($detalle->lote->producto->nombre, 0, 15) }}</td>
                <td align="right">${{ number_format($detalle->cantidad * $detalle->precio_unitario_cobrado, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    
    <div class="linea"></div>
    
    <table>
        <tr class="total">
            <td>TOTAL:</td>
            <td align="right">${{ number_format($venta->total_pagado, 2) }}</td>
        </tr>
    </table>
    
    <div class="linea"></div>
    <p class="text-center">¡Gracias por su compra!<br>Conserve su recibo</p>

    <script>
        // Dispara la ventana de impresión del sistema operativo en automático
        window.print();
        // Cierra la pestaña solita después de mandar a imprimir
        window.onafterprint = function() { window.close(); }
    </script>
</body>
</html>