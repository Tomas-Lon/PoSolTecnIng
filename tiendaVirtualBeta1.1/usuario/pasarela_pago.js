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

// Cargar direcciones del usuario vía AJAX (sin alias)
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
    mensajeDiv.innerHTML = "<div class='mensaje'>¡Pago simulado realizado con éxito!<br>Dirección seleccionada: " + direccionSelect.options[direccionSelect.selectedIndex].text + "</div>";
    pagarBtn.disabled = true;
};