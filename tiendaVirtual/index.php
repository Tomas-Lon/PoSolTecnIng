<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.html");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tienda Virtual - Drag & Drop</title>
    <style>
        #dropzone {
            width: 100%;
            padding: 40px;
            margin-top: 20px;
            border: 3px dashed #888;
            text-align: center;
            font-size: 18px;
            color: #555;
        }
        table, th, td {
            border: 1px solid black;
            border-collapse: collapse;
            padding: 6px;
        }
        .mensaje {
            margin-top: 10px;
            color: green;
        }
        .logout {
            margin-top: 10px;
        }
    </style>
</head>
<body>
<h2>Bienvenido, <?php echo htmlspecialchars($_SESSION['usuario']); ?> | <a class="logout" href="logout.php">Cerrar sesión</a></h2>
<h2>Arrastra tus archivos CSV aquí</h2>
<div id="dropzone">Suelta aquí tus archivos .csv</div>
<button id="procesar" disabled>Procesar Archivos</button>
<button id="descargarPDF" disabled>Descargar PDF</button>
<div id="mensajes"></div>
<br>
<div id="factura"></div>

<script>
    let archivos = [];

    const dropzone = document.getElementById("dropzone");
    const botonProcesar = document.getElementById("procesar");
    const botonDescargarPDF = document.getElementById("descargarPDF");
    const mensajes = document.getElementById("mensajes");

    dropzone.addEventListener("dragover", function(e) {
        e.preventDefault();
        dropzone.style.borderColor = "green";
    });

    dropzone.addEventListener("dragleave", function() {
        dropzone.style.borderColor = "#888";
    });

    dropzone.addEventListener("drop", function(e) {
        e.preventDefault();
        dropzone.style.borderColor = "#888";

        const nuevos = Array.from(e.dataTransfer.files).filter(file => file.name.endsWith('.csv'));
        if (nuevos.length === 0) {
            alert("Por favor, suelta archivos .csv válidos.");
            return;
        }

        archivos = archivos.concat(nuevos);
        botonProcesar.disabled = archivos.length === 0;

        nuevos.forEach(file => {
            const mensaje = document.createElement("div");
            mensaje.className = "mensaje";
            mensaje.textContent = `✅ Archivo "${file.name}" cargado correctamente.`;
            mensajes.appendChild(mensaje);
        });
    });

    botonProcesar.addEventListener("click", function() {
        archivos.forEach(file => {
            const reader = new FileReader();
            reader.onload = function(event) {
                const text = event.target.result.trim();
                const rows = text.split("\n").slice(1);
                let total = 0;
                let html = `<h3>Factura generada para ${file.name}:</h3><table>
                        <tr><th>Referencia</th><th>Producto</th><th>Cantidad</th><th>Precio Unitario</th><th>Total</th></tr>`;

                let procesadas = 0;
                rows.forEach(row => {
                    const [ref, cantStr] = row.split(",").map(s => s.trim());
                    const cantidad = parseInt(cantStr);

                    obtenerProducto(ref, (producto) => {
                        if (producto.error) {
                            html += `<tr><td colspan="5" style="color:red;">${producto.error}: ${ref}</td></tr>`;
                        } else {
                            const subtotal = producto.precio * cantidad;
                            total += subtotal;
                            html += `<tr>
                              <td>${ref}</td>
                              <td>${producto.nombre}</td>
                              <td>${cantidad}</td>
                              <td>$${producto.precio}</td>
                              <td>$${subtotal}</td>
                            </tr>`;
                        }
                        procesadas++;
                        if (procesadas === rows.length) {
                            html += `<tr><td colspan="4"><strong>Total a pagar</strong></td><td><strong>$${total}</strong></td></tr>`;
                            html += "</table>";
                            document.getElementById("factura").innerHTML += html;
                            botonDescargarPDF.disabled = false; // Habilitar botón de descarga
                        }
                    });
                });
            };
            reader.readAsText(file);
        });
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

    botonDescargarPDF.addEventListener("click", function() {
        // Lógica para descargar la factura como PDF
        // Puedes usar una biblioteca como jsPDF para generar el PDF en el cliente
        // o redirigir a una página PHP que genere el PDF en el servidor
        window.open('descargar_compra.php', '_blank');
    });
</script>
</body>
</html>
