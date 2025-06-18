<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detalles del pedido</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f8; color: #2c3e50; margin:0; padding:0; }
        .container { max-width: 700px; margin: 40px auto; background: #fff; border-radius: 14px; box-shadow: 0 2px 12px rgba(44,62,80,0.10); padding: 36px 36px 28px 36px; }
        h2 { color: #2980b9; margin-top: 0; }
        h3 { color: #27ae60; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { padding: 10px; border-bottom: 1px solid #eaf6fb; text-align: left; }
        th { background: #eaf6fb; color: #2980b9; }
        tr:last-child td { border-bottom: none; }
        .total { text-align: right; font-size: 1.2em; margin-top: 12px; }
        .btn { background: #2980b9; color: #fff; border: none; border-radius: 8px; padding: 12px 28px; font-size: 16px; cursor: pointer; transition: background 0.2s; }
        .btn:hover { background: #21618c; }
        .mensaje { background: #eafaf1; color: #218c5a; border: 1px solid #b2f2d7; border-radius: 6px; padding: 10px; margin-bottom: 18px; text-align: center; }
        .form-section { margin-bottom: 28px; padding: 18px 20px; background: #f8fafd; border-radius: 10px; box-shadow: 0 1px 4px rgba(41,128,185,0.04);}
        label { font-weight: bold; display: block; margin-bottom: 6px; color: #2c3e50; }
        select, input[type="text"], textarea { width: 100%; padding: 8px; border-radius: 6px; border: 1px solid #b2bec3; margin-bottom: 10px; font-size: 15px; }
        textarea { resize: vertical; min-height: 40px; }
        .facturacion-info { background: #eaf6fb; padding: 12px 18px; border-radius: 8px; margin-bottom: 18px; }
        .facturacion-info span { display: block; margin-bottom: 4px; color: #2980b9; }
        .fecha-entrega { background: #f9fbe7; color: #7e8c03; padding: 10px 16px; border-radius: 7px; margin-bottom: 18px; font-weight: 500; }
        @media (max-width: 700px) {
            .container { padding: 12px; }
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Detalles del pedido</h2>
    <div id="mensaje"></div>

    <div class="form-section">
        <label for="direccionEntrega">Dirección de entrega:</label>
        <select id="direccionEntrega">
            <option value="">Cargando direcciones...</option>
        </select>
    </div>

    <div class="form-section">
        <label for="medioPago">Medio de pago:</label>
        <select id="medioPago">
            <option value="tarjeta">Tarjeta de crédito/débito</option>
            <option value="efectivo">Efectivo contra entrega</option>
            <option value="transferencia">Transferencia bancaria</option>
        </select>
    </div>

    <div class="form-section">
        <label for="comentariosEntrega">Comentarios para la entrega:</label>
        <textarea id="comentariosEntrega" placeholder="Ejemplo: Hora de atención 8am-6pm en jornada continua"></textarea>
    </div>

    <div class="form-section facturacion-info" id="facturacionInfo">
        <h3>Información para facturación</h3>
        <span id="facturacionNombre"></span>
        <span id="facturacionDocumento"></span>
        <span id="facturacionCorreo"></span>
        <span id="facturacionTelefono"></span>
    </div>

    <div class="fecha-entrega" id="fechaEntregaAprox"></div>

    <div id="pedido"></div>
    <div id="resumenCantidad" style="font-weight:bold; margin-bottom:10px;"></div>
    <button class="btn" id="generarFacturaBtn">Generar factura</button>
</div>
<script>
// Recuperar el pedido desde sessionStorage
let pedido = [];
try {
    pedido = JSON.parse(sessionStorage.getItem('pedido')) || [];
} catch(e) {
    pedido = [];
}

const pedidoDiv = document.getElementById('pedido');
const mensajeDiv = document.getElementById('mensaje');
const generarFacturaBtn = document.getElementById('generarFacturaBtn');
const direccionSelect = document.getElementById('direccionEntrega');
const medioPagoSelect = document.getElementById('medioPago');
const comentariosEntrega = document.getElementById('comentariosEntrega');
const resumenCantidadDiv = document.getElementById('resumenCantidad');
const fechaEntregaAproxDiv = document.getElementById('fechaEntregaAprox');

function sumarDiasHabiles(fecha, diasHabiles) {
    let count = 0;
    let result = new Date(fecha);
    while (count < diasHabiles) {
        result.setDate(result.getDate() + 1);
        if (result.getDay() !== 0 && result.getDay() !== 6) {
            count++;
        }
    }
    return result;
}

// Mostrar pedido
if (pedido.length === 0) {
    pedidoDiv.innerHTML = "<div class='mensaje' style='color:red;'>No hay pedido para procesar.</div>";
    generarFacturaBtn.disabled = true;
    direccionSelect.disabled = true;
    medioPagoSelect.disabled = true;
} else {
    let total = pedido.reduce((acc, item) => acc + item.subtotal, 0);
    let totalProductos = pedido.length;
    let totalItems = pedido.reduce((acc, item) => acc + item.cantidad, 0);

    function formatNumber(n) {
        return n.toLocaleString('es-CO');
    }

    let html = `<table>
        <thead>
            <tr>
                <th>Referencia</th>
                <th>Producto</th>
                <th>Cantidad</th>
                <th>Precio Unitario</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>`;
    pedido.forEach(item => {
        html += `<tr>
            <td>${item.referencia}</td>
            <td>${item.nombre}</td>
            <td>${item.cantidad}</td>
            <td>$${item.precio}</td>
            <td>$${item.subtotal}</td>
        </tr>`;
    });
    html += `</tbody></table>
    <div class="total" style="color:#27ae60; font-size:1.4em; font-weight:bold; margin-top:14px;">
    Total a pagar: $${formatNumber(total)}
</div>`;
    pedidoDiv.innerHTML = html;
    resumenCantidadDiv.innerHTML = `
    <b>Total de productos distintos:</b> ${formatNumber(totalProductos)}<br>
    <b>Total de ítems:</b> ${formatNumber(totalItems)}<br>
`;
}

// Cargar direcciones del usuario vía AJAX
fetch('direcciones_usuario.php')
    .then(r => r.json())
    .then(direcciones => {
        direccionSelect.innerHTML = '';
        if (direcciones.length === 0) {
            direccionSelect.innerHTML = '<option value="">No tienes direcciones registradas</option>';
            direccionSelect.disabled = true;
            generarFacturaBtn.disabled = true;
        } else {
            direccionSelect.disabled = false;
            generarFacturaBtn.disabled = false;
            direcciones.forEach(dir => {
                direccionSelect.innerHTML += `<option value="${dir.id}">${dir.direccion}</option>`;
            });
        }
    })
    .catch(() => {
        direccionSelect.innerHTML = '<option value="">Error al cargar direcciones</option>';
        direccionSelect.disabled = true;
        generarFacturaBtn.disabled = true;
    });

// Cargar datos de facturación del usuario vía AJAX
fetch('facturacion_usuario.php')
    .then(r => r.json())
    .then(data => {
        document.getElementById('facturacionNombre').textContent = "Nombre: " + (data.nombre || '');
        document.getElementById('facturacionDocumento').textContent = "Documento: " + (data.documento || '');
        document.getElementById('facturacionCorreo').textContent = "Correo: " + (data.correo || '');
        document.getElementById('facturacionTelefono').textContent = "Teléfono: " + (data.telefono || '');
    });

// Calcular y mostrar fecha de entrega aproximada (6 días hábiles después de hoy)
function mostrarFechaEntregaAprox() {
    const hoy = new Date();
    const fechaEntrega = sumarDiasHabiles(hoy, 6);
    const opciones = { year: 'numeric', month: 'long', day: 'numeric' };
    fechaEntregaAproxDiv.textContent = "Fecha aproximada de entrega: " + fechaEntrega.toLocaleDateString('es-ES', opciones);
}
mostrarFechaEntregaAprox();

// Guardar y generar factura
generarFacturaBtn.onclick = function() {
    if (!direccionSelect.value) {
        mensajeDiv.innerHTML = "<div class='mensaje' style='color:red;'>Selecciona una dirección de entrega antes de generar la factura.</div>";
        return;
    }
    if (!medioPagoSelect.value) {
        mensajeDiv.innerHTML = "<div class='mensaje' style='color:red;'>Selecciona un medio de pago.</div>";
        return;
    }

    // Guardar datos adicionales en la factura
    let datosFactura = {
        productos: pedido,
        direccion_id: direccionSelect.value,
        direccion_texto: direccionSelect.options[direccionSelect.selectedIndex].text,
        medio_pago: medioPagoSelect.value,
        comentarios: comentariosEntrega.value,
        fecha_entrega_aprox: fechaEntregaAproxDiv.textContent.replace('Fecha aproximada de entrega: ', '')
    };

    // Guardar en sesión vía AJAX
    fetch('../factura/guardar_factura.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ factura: datosFactura })
    })
    .then(r => r.json())
    .then(res => {
        if (res.ok) {
            // Abrir la factura en una nueva pestaña
            window.open('../factura/generar_factura.php', '_blank');
        } else {
            mensajeDiv.innerHTML = "<div class='mensaje' style='color:red;'>Error al guardar la factura. Intenta de nuevo.</div>";
        }
    })
    .catch(() => {
        mensajeDiv.innerHTML = "<div class='mensaje' style='color:red;'>Error al guardar la factura. Intenta de nuevo.</div>";
    });
};
</script>
</body>
</html>