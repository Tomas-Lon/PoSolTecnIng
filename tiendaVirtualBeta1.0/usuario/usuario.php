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
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f4f6f8;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 900px;
            margin: 30px auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(44,62,80,0.08);
            padding: 30px 40px 40px 40px;
        }
        h2 {
            color: #2c3e50;
            margin-top: 0;
        }
        #dropzone {
            width: 100%;
            padding: 50px 20px;
            margin: 30px 0 10px 0;
            border: 3px dashed #3498db;
            border-radius: 12px;
            background: #eaf6fb;
            text-align: center;
            font-size: 20px;
            color: #2980b9;
            transition: border-color 0.3s, background 0.3s, color 0.3s;
        }
        #dropzone.dragover {
            border-color: #27ae60;
            background: #d4f9e2;
            color: #27ae60;
        }
        button {
            background: #3498db;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 12px 24px;
            font-size: 16px;
            margin: 10px 5px 20px 0;
            cursor: pointer;
            transition: background 0.2s;
            box-shadow: 0 2px 6px rgba(44,62,80,0.07);
        }
        button:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
        }
        button:hover:not(:disabled) {
            background: #217dbb;
        }
        table {
            width: 100%;
            margin: 30px 0 0 0;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(44,62,80,0.07);
            overflow: hidden;
        }
        th, td {
            border: 1px solid #dfe6e9;
            padding: 10px 8px;
            text-align: center;
        }
        th {
            background: #3498db;
            color: #fff;
        }
        tr:nth-child(even) {
            background: #f4f6f8;
        }
        .mensaje {
            margin: 10px 0;
            color: #27ae60;
            font-weight: 500;
        }
        .logout {
            float: right;
            margin-top: 0;
            font-size: 15px;
            color: #e74c3c;
            text-decoration: none;
            transition: color 0.2s;
        }
        .logout:hover {
            color: #c0392b;
        }
        #factura h3 {
            color: #217dbb;
            margin-top: 30px;
        }
        #mensajes {
            margin-bottom: 10px;
        }
        @media (max-width: 700px) {
            .container {
                padding: 15px 5vw;
            }
            table, th, td {
                font-size: 14px;
            }
            #dropzone {
                font-size: 16px;
                padding: 30px 5px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h2>
        Bienvenido, <?php echo htmlspecialchars($_SESSION['usuario']); ?>
        <a class="logout" href="logout.php">Cerrar sesión</a>
    </h2>
    <h2>Arrastra tus archivos CSV aquí</h2>
    <div id="dropzone">Suelta aquí tus archivos .csv</div>
    <div id="mensajes"></div>
    <button id="procesar">Procesar archivos</button>
    <button id="descargarPDF" disabled>Descargar PDF</button>
    <div id="factura"></div>
</div>
<script>
    let archivos = [];

    const dropzone = document.getElementById("dropzone");
    const botonProcesar = document.getElementById("procesar");
    const botonDescargarPDF = document.getElementById("descargarPDF");
    const mensajes = document.getElementById("mensajes");

    dropzone.addEventListener("dragover", function(e) {
        e.preventDefault();
        dropzone.classList.add("dragover");
    });

    dropzone.addEventListener("dragleave", function() {
        dropzone.classList.remove("dragover");
    });

    dropzone.addEventListener("drop", function(e) {
        e.preventDefault();
        dropzone.classList.remove("dragover");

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
        document.getElementById("factura").innerHTML = ""; // Limpia facturas anteriores
        archivos.forEach(file => {
            const reader = new FileReader();
            reader.onload = function(event) {
                const text = event.target.result.trim();
                const rows = text.split("\n").slice(1);
                let total = 0;
                let html = `<h3>Factura generada para ${file.name}:</h3><table>
                        <tr><th>Referencia</th><th>Producto</th><th>Cantidad</th><th>Precio Unitario</th><th>Total</th></tr>`;

                let procesadas = 0;
                let factura = [];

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
                            factura.push({
                                referencia: ref,
                                nombre: producto.nombre,
                                cantidad: cantidad,
                                precio: producto.precio,
                                subtotal: subtotal
                            });
                        }
                        procesadas++;
                        if (procesadas === rows.length) {
                            html += `<tr><td colspan="4"><strong>Total a pagar</strong></td><td><strong>$${total}</strong></td></tr>`;
                            html += "</table>";
                            document.getElementById("factura").innerHTML += html;

                            fetch('guardar_factura.php', {
                                method: 'POST',
                                headers: {'Content-Type': 'application/json'},
                                body: JSON.stringify({factura: factura})
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.ok) {
                                    botonDescargarPDF.disabled = false;
                                } else {
                                    alert("No se pudo guardar la factura.");
                                }
                            });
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
        window.open('generar_factura.php', '_blank');
    });
</script>
</body>
</html>
