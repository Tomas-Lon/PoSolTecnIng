<h2>Realizar nueva compra</h2>
<div id="mensajes"></div>
<div id="dropzone" style="border:2px dashed #3498db; border-radius:8px; padding:32px; text-align:center; color:#2980b9; cursor:pointer; margin-bottom:18px; transition:background 0.2s;">
    <i class="fa fa-cloud-upload" style="font-size:2em;"></i><br>
    <b>Arrastra aquí tus archivos .csv</b><br>
    <span style="font-size:0.95em;">o haz clic para seleccionarlos</span>
</div>
<input type="file" id="fileInput" accept=".csv" multiple style="display:none;">
<ul id="listaArchivos" style="margin-bottom:18px; padding-left:18px;"></ul>
<button id="procesar" disabled>Procesar archivos</button>
<button id="continuarCompra" disabled style="background:#27ae60; display:none;">Continuar con la compra</button>
<div id="factura"></div>
<div id="edicionPedido" style="display:none; margin-top:24px;"></div>