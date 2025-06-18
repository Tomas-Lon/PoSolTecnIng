function cargarPanel(url, inicializador) {
    fetch(url)
        .then(r => r.text())
        .then(html => {
            document.getElementById('contenido-compra').innerHTML = html;
            if (typeof inicializador === "function") inicializador();
        });
}

function inicializarMenu() {
    document.querySelectorAll('.menu-link').forEach(link => {
        link.onclick = function() {
            document.querySelectorAll('.menu-link').forEach(l => l.classList.remove('active'));
            link.classList.add('active');
            const panel = link.getAttribute('data-panel');
            if (panel === 'nueva_compra.php') {
                cargarPanel('nueva_compra.php', inicializarNuevaCompra);
            } else if (panel === 'historial_pedidos.php') {
                cargarPanel('historial_pedidos.php', inicializarHistorialPedidos);
            } else if (panel === 'personalizar_cuenta.php') {
                cargarPanel('personalizar_cuenta.php', inicializarPersonalizarCuenta);
            } else if (panel === 'soporte.php') {
                cargarPanel('soporte.php', inicializarSoporte);
            }
        };
    });
}

// Lógica para el panel de Nueva Compra (idéntica al <script> de nueva_compra.php)
function inicializarNuevaCompra() {
    let pedido = [];
    let total = 0;

    const abrirArchivo = document.getElementById("abrirArchivo");
    const fileInput = document.getElementById("fileInput");
    const botonProcesar = document.getElementById("procesar");
    const botonContinuar = document.getElementById("continuarCompra");
    const mensajes = document.getElementById("mensajes");
    const facturaDiv = document.getElementById("factura");
    const edicionDiv = document.getElementById("edicionPedido");

    if (!(abrirArchivo && fileInput && botonProcesar && botonContinuar && mensajes && facturaDiv && edicionDiv)) {
        return;
    }

    // Oculta el botón de continuar al cargar el panel
    botonContinuar.style.display = "none";

    abrirArchivo.addEventListener("click", function() {
        fileInput.value = "";
        fileInput.click();
    });

    fileInput.addEventListener("change", function() {
        const nuevos = Array.from(fileInput.files).filter(file => file.name.endsWith('.csv'));
        if (nuevos.length === 0) {
            alert("Por favor, selecciona archivos .csv válidos.");
            return;
        }
        botonProcesar.disabled = false;
        mensajes.innerHTML = "";
        nuevos.forEach(file => {
            const mensaje = document.createElement("div");
            mensaje.className = "mensaje";
            mensaje.textContent = `✅ Archivo "${file.name}" cargado correctamente.`;
            mensajes.appendChild(mensaje);
        });
        fileInput.dataset.filename = nuevos[0].name;
    });

    botonProcesar.addEventListener("click", function() {
        facturaDiv.innerHTML = "";
        edicionDiv.style.display = "none";
        botonContinuar.style.display = "none";
        pedido = [];
        total = 0;
        const file = fileInput.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function(event) {
            const text = event.target.result.trim();
            const rows = text.split("\n").slice(1);
            let pendientes = rows.length;
            if (pendientes === 0) {
                facturaDiv.innerHTML = "<div class='mensaje' style='color:red;'>El archivo CSV está vacío o no tiene datos.</div>";
                return;
            }
            rows.forEach(row => {
                const [ref, cantStr] = row.split(",").map(s => s.trim());
                const cantidad = parseInt(cantStr);
                obtenerProducto(ref, (producto) => {
                    if (!producto.error && !isNaN(cantidad) && cantidad > 0) {
                        pedido.push({
                            referencia: ref,
                            nombre: producto.nombre,
                            cantidad: cantidad,
                            precio: producto.precio,
                            subtotal: producto.precio * cantidad
                        });
                    }
                    pendientes--;
                    if (pendientes === 0) {
                        renderPedidoResumen();
                        // Solo muestra el botón si hay productos válidos
                        botonContinuar.style.display = (pedido.length > 0) ? "inline-block" : "none";
                        botonContinuar.disabled = pedido.length === 0;
                    }
                });
            });
        };
        reader.readAsText(file);
    });

    function renderPedidoResumen() {
        total = pedido.reduce((acc, item) => acc + item.subtotal, 0);
        let html = `<h3>Resumen del pedido</h3>
        <table>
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
        pedido.forEach((item) => {
            html += `<tr>
                <td>${item.referencia}</td>
                <td>${item.nombre}</td>
                <td>${item.cantidad}</td>
                <td>$${item.precio}</td>
                <td>$${item.subtotal}</td>
            </tr>`;
        });
        html += `</tbody></table>
        <div style="margin-top:16px;">
            <button class="btn" id="editarPedidoBtn" style="background:#f39c12;">Editar pedido</button>
            <span style="float:right;font-size:1.1em;"><b>Total: $<span id="totalPedido">${total}</span></b></span>
        </div>`;
        facturaDiv.innerHTML = html;

        document.getElementById("editarPedidoBtn").onclick = function() {
            mostrarEdicionPedido();
        };
    }

    function mostrarEdicionPedido() {
        edicionDiv.style.display = "block";
        edicionDiv.innerHTML = `<div class="mensaje" style="background:#fffbe6;color:#b88700;">
            <b>Modo edición:</b> Estás editando el pedido actual. Haz clic en "Finalizar edición" para guardar los cambios.
        </div>`;
        renderPedidoEditable();
    }

    function renderPedidoEditable() {
        total = pedido.reduce((acc, item) => acc + item.subtotal, 0);
        let html = `
        <table>
            <thead>
                <tr>
                    <th>Referencia</th>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Precio Unitario</th>
                    <th>Subtotal</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>`;
        pedido.forEach((item, idx) => {
            html += `<tr data-idx="${idx}">
                <td>${item.referencia}</td>
                <td>${item.nombre}</td>
                <td>
                    <input type="number" min="1" value="${item.cantidad}" class="cantidad-input" style="width:60px;">
                </td>
                <td>$${item.precio}</td>
                <td class="subtotal">$${item.subtotal}</td>
                <td>
                    <button class="btn eliminar-btn" style="background:#e74c3c;">Eliminar</button>
                </td>
            </tr>`;
        });
        html += `</tbody></table>
        <div style="margin-top:16px;">
            <button class="btn" id="agregarProductoBtn" style="background:#27ae60;">Añadir producto</button>
            <button class="btn" id="finalizarEdicionBtn" style="background:#2980b9;">Finalizar edición</button>
            <span style="float:right;font-size:1.1em;"><b>Total: $<span id="totalPedido">${total}</span></b></span>
        </div>`;
        edicionDiv.innerHTML += html;

        // Eventos para inputs de cantidad
        edicionDiv.querySelectorAll('.cantidad-input').forEach((input, idx) => {
            input.addEventListener('change', function() {
                let val = parseInt(this.value);
                if (isNaN(val) || val < 1) {
                    this.value = pedido[idx].cantidad;
                    return;
                }
                pedido[idx].cantidad = val;
                pedido[idx].subtotal = pedido[idx].precio * val;
                edicionDiv.innerHTML = `<div class="mensaje" style="background:#fffbe6;color:#b88700;">
                    <b>Modo edición:</b> Estás editando el pedido actual. Haz clic en "Finalizar edición" para guardar los cambios.
                </div>`;
                renderPedidoEditable();
            });
        });

        // Evento para eliminar producto
        edicionDiv.querySelectorAll('.eliminar-btn').forEach((btn, idx) => {
            btn.addEventListener('click', function() {
                pedido.splice(idx, 1);
                edicionDiv.innerHTML = `<div class="mensaje" style="background:#fffbe6;color:#b88700;">
                    <b>Modo edición:</b> Estás editando el pedido actual. Haz clic en "Finalizar edición" para guardar los cambios.
                </div>`;
                renderPedidoEditable();
            });
        });

        // Evento para añadir producto
        edicionDiv.querySelector('#agregarProductoBtn').onclick = function() {
            mostrarFormularioAgregar();
        };

        // Evento para finalizar edición
        edicionDiv.querySelector('#finalizarEdicionBtn').onclick = function() {
            edicionDiv.style.display = "none";
            renderPedidoResumen();
            botonContinuar.disabled = pedido.length === 0;
        };

        // Actualizar total
        document.getElementById("totalPedido").textContent = pedido.reduce((acc, item) => acc + item.subtotal, 0);
    }

    function mostrarFormularioAgregar() {
        let formHtml = `
        <div id="formAgregarProducto" style="margin-top:18px; background:#eaf6fb; padding:18px; border-radius:8px;">
            <label>Referencia:</label>
            <input type="text" id="nuevaReferencia" style="width:120px;">
            <label>Cantidad:</label>
            <input type="number" id="nuevaCantidad" min="1" value="1" style="width:60px;">
            <button class="btn" id="confirmarAgregar" style="background:#27ae60;">Agregar</button>
            <button class="btn" id="cancelarAgregar" style="background:#b2bec3;color:#2c3e50;">Cancelar</button>
            <div id="agregarMensaje" style="margin-top:8px;color:#e74c3c;"></div>
        </div>`;
        edicionDiv.insertAdjacentHTML('beforeend', formHtml);

        document.getElementById("cancelarAgregar").onclick = function() {
            document.getElementById("formAgregarProducto").remove();
        };
        document.getElementById("confirmarAgregar").onclick = function() {
            const ref = document.getElementById("nuevaReferencia").value.trim();
            const cantidad = parseInt(document.getElementById("nuevaCantidad").value);
            if (!ref || isNaN(cantidad) || cantidad < 1) {
                document.getElementById("agregarMensaje").textContent = "Referencia y cantidad válidas requeridas.";
                return;
            }
            if (pedido.some(item => item.referencia === ref)) {
                document.getElementById("agregarMensaje").textContent = "Ese producto ya está en el pedido.";
                return;
            }
            obtenerProducto(ref, (producto) => {
                if (producto.error) {
                    document.getElementById("agregarMensaje").textContent = producto.error;
                } else {
                    pedido.push({
                        referencia: ref,
                        nombre: producto.nombre,
                        cantidad: cantidad,
                        precio: producto.precio,
                        subtotal: producto.precio * cantidad
                    });
                    edicionDiv.innerHTML = `<div class="mensaje" style="background:#fffbe6;color:#b88700;">
                        <b>Modo edición:</b> Estás editando el pedido actual. Haz clic en "Finalizar edición" para guardar los cambios.
                    </div>`;
                    renderPedidoEditable();
                }
            });
        };
    }

    botonContinuar.addEventListener("click", function() {
        // Guarda el pedido en sessionStorage y redirige a la pasarela de pago
        sessionStorage.setItem('pedido', JSON.stringify(pedido));
        window.location.href = 'pasarela_pago.php';
    });

    function obtenerProducto(referencia, callback) {
        const xhr = new XMLHttpRequest();
        xhr.open("GET", `productos.php?ref=${referencia}`, true);
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4 && xhr.status === 200) {
                const producto = JSON.parse(xhr.responseText);
                callback(producto);
            }
        };
        xhr.send();
    }
}

// Inicializadores para otros paneles (puedes dejarlos vacíos o agregar lógica si lo necesitas)
function inicializarHistorialPedidos() {}
function inicializarPersonalizarCuenta() {}
function inicializarSoporte() {}

inicializarMenu();
cargarPanel('nueva_compra.php', inicializarNuevaCompra);