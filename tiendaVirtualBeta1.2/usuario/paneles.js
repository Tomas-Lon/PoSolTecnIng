function cargarPanel(url, inicializador) {
    fetch(url)
        .then(r => r.text())
        .then(html => {
            document.getElementById('contenido-compra').innerHTML = html;
            if (typeof inicializador === "function") inicializador();
        })
        .catch(error => {
            console.error("Error al cargar el panel:", error);
            document.getElementById('contenido-compra').innerHTML = `<div class="mensaje" style="color:red;">No se pudo cargar el contenido.</div>`;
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

function inicializarNuevaCompra() {
    let pedido = [];
    let total = 0;
    let archivosSeleccionados = [];

    const dropzone = document.getElementById("dropzone");
    const fileInput = document.getElementById("fileInput");
    const listaArchivos = document.getElementById("listaArchivos");
    const botonProcesar = document.getElementById("procesar");
    const botonContinuar = document.getElementById("continuarCompra");
    const mensajes = document.getElementById("mensajes");
    const facturaDiv = document.getElementById("factura");
    const edicionDiv = document.getElementById("edicionPedido");

    if (!(dropzone && fileInput && botonProcesar && botonContinuar && mensajes && facturaDiv && edicionDiv && listaArchivos)) {
        return;
    }

    botonProcesar.disabled = true;
    botonContinuar.disabled = true;
    botonContinuar.style.display = "none";

    // Dropzone: click para abrir file dialog
    dropzone.addEventListener("click", () => {
        fileInput.value = "";
        fileInput.click();
    });

    // Dropzone: drag & drop
    dropzone.addEventListener("dragover", e => {
        e.preventDefault();
        dropzone.style.background = "#eaf6fb";
    });
    dropzone.addEventListener("dragleave", e => {
        e.preventDefault();
        dropzone.style.background = "";
    });
    dropzone.addEventListener("drop", e => {
        e.preventDefault();
        dropzone.style.background = "";
        const nuevos = Array.from(e.dataTransfer.files).filter(f => f.name.endsWith('.csv'));
        agregarArchivos(nuevos);
    });

    // File input: selección manual
    fileInput.addEventListener("change", () => {
        const nuevos = Array.from(fileInput.files).filter(f => f.name.endsWith('.csv'));
        agregarArchivos(nuevos);
    });

    // Agregar archivos a la lista interna y actualizar vista
    function agregarArchivos(nuevos) {
        let agregados = 0;
        nuevos.forEach(file => {
            if (!archivosSeleccionados.some(f => f.name === file.name && f.size === file.size)) {
                archivosSeleccionados.push(file);
                agregados++;
            }
        });
        actualizarListaArchivos();
        if (archivosSeleccionados.length < 1) {
            botonProcesar.disabled = true;
            mensajes.innerHTML = "<div class='mensaje' style='color:red;'>Debes seleccionar al menos 1 archivo .csv para procesar.</div>";
        } else {
            botonProcesar.disabled = false;
            mensajes.innerHTML = agregados > 0 ? `<div class='mensaje' style='color:green;'>${agregados} archivo(s) agregado(s).</div>` : "";
        }
        botonContinuar.style.display = "none";
    }

    // Mostrar lista de archivos y permitir quitar
    function actualizarListaArchivos() {
        listaArchivos.innerHTML = "";
        archivosSeleccionados.forEach((file, idx) => {
            const li = document.createElement("li");
            li.textContent = file.name + " ";
            const btn = document.createElement("button");
            btn.textContent = "Quitar";
            btn.style = "margin-left:8px; color:#fff; background:#e74c3c; border:none; border-radius:4px; padding:2px 8px; cursor:pointer;";
            btn.onclick = () => {
                archivosSeleccionados.splice(idx, 1);
                actualizarListaArchivos();
                if (archivosSeleccionados.length < 1) {
                    botonProcesar.disabled = true;
                    mensajes.innerHTML = "<div class='mensaje' style='color:red;'>Debes seleccionar al menos 1 archivo .csv para procesar.</div>";
                }
                botonContinuar.style.display = "none";
            };
            li.appendChild(btn);
            listaArchivos.appendChild(li);
        });
    }

    botonProcesar.addEventListener("click", () => {
        facturaDiv.innerHTML = "";
        edicionDiv.style.display = "none";
        botonContinuar.disabled = true;
        botonContinuar.style.display = "none";
        pedido = [];
        total = 0;

        if (archivosSeleccionados.length < 1) {
            mensajes.innerHTML = "<div class='mensaje' style='color:red;'>Debes seleccionar al menos 1 archivo .csv para procesar.</div>";
            return;
        }

        let productosTemp = {};
        let archivosProcesados = 0;
        let codigosNoEncontrados = [];

        archivosSeleccionados.forEach(file => {
            const reader = new FileReader();
            reader.onload = event => {
                const text = event.target.result.trim();
                const rows = text.split("\n").filter(r => r.trim() !== "").slice(1);
                rows.forEach(row => {
                    const [ref, cantStr] = row.split(",").map(s => s.trim());
                    const cantidad = parseInt(cantStr);
                    if (!ref || isNaN(cantidad) || cantidad < 1) return;
                    if (!productosTemp[ref]) productosTemp[ref] = 0;
                    productosTemp[ref] += cantidad;
                });
                archivosProcesados++;
                if (archivosProcesados === archivosSeleccionados.length) {
                    const refs = Object.keys(productosTemp);
                    let pendientes = refs.length;
                    if (pendientes === 0) {
                        facturaDiv.innerHTML = "<div class='mensaje' style='color:red;'>Los archivos CSV no tienen datos válidos.</div>";
                        return;
                    }
                    pedido = [];
                    codigosNoEncontrados = [];
                    refs.forEach(ref => {
                        obtenerProducto(ref, producto => {
                            if (!producto.error) {
                                pedido.push({
                                    referencia: ref,
                                    nombre: producto.nombre,
                                    cantidad: productosTemp[ref],
                                    precio: producto.precio,
                                    subtotal: producto.precio * productosTemp[ref]
                                });
                            } else {
                                codigosNoEncontrados.push(ref);
                            }
                            pendientes--;
                            if (pendientes === 0) {
                                renderPedidoResumen();
                                botonContinuar.disabled = pedido.length === 0;
                                botonContinuar.style.display = pedido.length > 0 ? "inline-block" : "none";
                                if (codigosNoEncontrados.length > 0) {
                                    mensajes.innerHTML = `<div class='mensaje' style='color:red;'>Los siguientes códigos no se encontraron: ${codigosNoEncontrados.join(", ")}</div>`;
                                } else {
                                    mensajes.innerHTML = "";
                                }
                                if (typeof window.actualizarResumenCantidad === "function") window.actualizarResumenCantidad();
                            }
                        });
                    });
                }
            };
            reader.readAsText(file);
        });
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
        <div style="margin-top:8px; font-weight:bold;">Cantidad de ítems: ${pedido.length}</div>
        <div style="margin-top:16px;">
            <button class="btn" id="editarPedidoBtn" style="background:#f39c12;">Editar pedido</button>
            <span style="float:right;font-size:1.1em;"><b>Total: $<span id="totalPedido">${total}</span></b></span>
        </div>`;
        facturaDiv.innerHTML = html;

        document.getElementById("editarPedidoBtn").onclick = mostrarEdicionPedido;

        botonContinuar.disabled = pedido.length === 0;
        if (typeof window.actualizarResumenCantidad === "function") window.actualizarResumenCantidad();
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
                <td><input type="number" min="1" value="${item.cantidad}" class="cantidad-input" style="width:60px;"></td>
                <td>$${item.precio}</td>
                <td class="subtotal">$${item.subtotal}</td>
                <td><button class="btn eliminar-btn" style="background:#e74c3c;">Eliminar</button></td>
            </tr>`;
        });
        html += `</tbody></table>
        <div style="margin-top:16px;">
            <button class="btn" id="agregarProductoBtn" style="background:#27ae60;">Añadir producto</button>
            <button class="btn" id="finalizarEdicionBtn" style="background:#2980b9;">Finalizar edición</button>
            <span style="float:right;font-size:1.1em;"><b>Total: $<span id="totalPedido">${total}</span></b></span>
        </div>`;
        edicionDiv.innerHTML = edicionDiv.firstChild.outerHTML + html;

        edicionDiv.querySelectorAll('.cantidad-input').forEach(input => {
            input.addEventListener('change', function() {
                const idx = parseInt(this.closest('tr').dataset.idx);
                let val = parseInt(this.value);
                if (isNaN(val) || val < 1) {
                    this.value = pedido[idx].cantidad;
                    return;
                }
                pedido[idx].cantidad = val;
                pedido[idx].subtotal = pedido[idx].precio * val;
                renderPedidoEditable();
                if (typeof window.actualizarResumenCantidad === "function") window.actualizarResumenCantidad();
            });
        });

        edicionDiv.querySelectorAll('.eliminar-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const idx = parseInt(this.closest('tr').dataset.idx);
                pedido.splice(idx, 1);
                renderPedidoEditable();
                if (typeof window.actualizarResumenCantidad === "function") window.actualizarResumenCantidad();
            });
        });

        edicionDiv.querySelector('#agregarProductoBtn').onclick = () => {
            if (document.getElementById("formAgregarProducto")) return;
            mostrarFormularioAgregar();
        };

        edicionDiv.querySelector('#finalizarEdicionBtn').onclick = () => {
            edicionDiv.style.display = "none";
            renderPedidoResumen();
            botonContinuar.disabled = pedido.length === 0;
            botonContinuar.style.display = pedido.length > 0 ? "inline-block" : "none";
            if (typeof window.actualizarResumenCantidad === "function") window.actualizarResumenCantidad();
        };

        document.getElementById("totalPedido").textContent = total;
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

        document.getElementById("cancelarAgregar").onclick = () => {
            document.getElementById("formAgregarProducto").remove();
        };

        document.getElementById("confirmarAgregar").onclick = () => {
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
            obtenerProducto(ref, producto => {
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
                    renderPedidoEditable();
                    if (typeof window.actualizarResumenCantidad === "function") window.actualizarResumenCantidad();
                }
            });
        };
    }

    botonContinuar.addEventListener("click", () => {
        const cantidadArticulos = pedido.reduce((acc, item) => acc + item.cantidad, 0);
        sessionStorage.setItem('pedido', JSON.stringify(pedido));
        sessionStorage.setItem('cantidadArticulos', cantidadArticulos);
        if (typeof window.actualizarResumenCantidad === "function") window.actualizarResumenCantidad();
        window.location.href = 'pasarela_pago.php';
    });

    function obtenerProducto(referencia, callback) {
        const xhr = new XMLHttpRequest();
        xhr.open("GET", `productos.php?ref=${referencia}`, true);
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4) {
                if (xhr.status === 200) {
                    try {
                        const producto = JSON.parse(xhr.responseText);
                        callback(producto);
                    } catch (e) {
                        callback({ error: "Producto inválido o mal formateado." });
                    }
                } else {
                    callback({ error: "No se pudo obtener información del producto." });
                }
            }
        };
        xhr.send();
    }

    if (typeof window.actualizarResumenCantidad === "function") window.actualizarResumenCantidad();
}

function inicializarHistorialPedidos() {}
function inicializarPersonalizarCuenta() {}
function inicializarSoporte() {}

inicializarMenu();
cargarPanel('nueva_compra.php', inicializarNuevaCompra);