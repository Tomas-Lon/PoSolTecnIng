<button id="descargarPDF" disabled>Descargar PDF</button>
<script>
fetch('guardar_factura.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({factura: factura})
}).then(response => response.json())
  .then(data => {
      if (data.ok) {
          document.getElementById('descargarPDF').disabled = false;
      }
  });

document.getElementById('descargarPDF').addEventListener('click', function() {
    window.open('generar_factura.php', '_blank');
});
</script>