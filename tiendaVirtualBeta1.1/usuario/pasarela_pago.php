<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Pasarela de Pago</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f8; color: #2c3e50; margin:0; padding:0; }
        .container { max-width: 600px; margin: 40px auto; background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(44,62,80,0.08); padding: 32px; }
        h2 { color: #2980b9; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { padding: 10px; border-bottom: 1px solid #eaf6fb; text-align: left; }
        th { background: #eaf6fb; color: #2980b9; }
        tr:last-child td { border-bottom: none; }
        .total { text-align: right; font-size: 1.2em; margin-top: 12px; }
        .btn { background: #27ae60; color: #fff; border: none; border-radius: 8px; padding: 12px 28px; font-size: 16px; cursor: pointer; transition: background 0.2s; }
        .btn:hover { background: #219150; }
        .mensaje { background: #eafaf1; color: #218c5a; border: 1px solid #b2f2d7; border-radius: 6px; padding: 10px; margin-bottom: 18px; text-align: center; }
        .direccion { margin-bottom: 18px; }
        label { font-weight: bold; }
        select { padding: 8px; border-radius: 6px; border: 1px solid #b2bec3; }
    </style>
</head>
<body>
<div class="container">
    <h2>Pasarela de Pago</h2>
    <div id="mensaje"></div>
    <div class="direccion">
        <label for="direccionEntrega">Dirección de entrega:</label>
        <select id="direccionEntrega">
            <option value="">Cargando direcciones...</option>
        </select>
    </div>
    <div id="pedido"></div>
    <button class="btn" id="pagarBtn">Pagar</button>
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
const pagarBtn = document.getElementById('pagarBtn');
const direccionSelect = document.getElementById('direccionEntrega');

if (pedido.length === 0) {
    pedidoDiv.innerHTML = "<div class='mensaje' style='color:red;'>No hay pedido para procesar.</div>";
    pagarBtn.disabled = true;
    direccionSelect.disabled = true;
} else {
    let total = pedido.reduce((acc, item) => acc + item.subtotal, 0);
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
    <div class="total"><b>Total a pagar: $${total}</b></div>`;
    pedidoDiv.innerHTML = html;
}

// Cargar direcciones del usuario vía AJAX
fetch('direcciones_usuario.php')
    .then(r => r.json())
    .then(direcciones => {
        direccionSelect.innerHTML = '';
        if (direcciones.length === 0) {
            direccionSelect.innerHTML = '<option value="">No tienes direcciones registradas</option>';
            direccionSelect.disabled = true;
            pagarBtn.disabled = true;
        } else {
            direccionSelect.disabled = false;
            pagarBtn.disabled = false;
            direcciones.forEach(dir => {
                direccionSelect.innerHTML += `<option value="${dir.id}">${dir.direccion}</option>`;
            });
        }
    })
    .catch(() => {
        direccionSelect.innerHTML = '<option value="">Error al cargar direcciones</option>';
        direccionSelect.disabled = true;
        pagarBtn.disabled = true;
    });

pagarBtn.onclick = function() {
    if (!direccionSelect.value) {
        mensajeDiv.innerHTML = "<div class='mensaje' style='color:red;'>Selecciona una dirección de entrega antes de pagar.</div>";
        return;
    }
    mensajeDiv.innerHTML = "<div class='mensaje'>¡Pago simulado realizado con éxito! (Aquí iría la integración real con la pasarela de pago)<br>Dirección seleccionada: " + direccionSelect.options[direccionSelect.selectedIndex].text + "</div>";
    pagarBtn.disabled = true;
};
</script>
</body>
</html>