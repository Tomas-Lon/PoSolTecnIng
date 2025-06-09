<?php
session_start();
$data = json_decode(file_get_contents('php://input'), true);
if (isset($data['factura'])) {
    $_SESSION['factura'] = $data['factura'];
    echo json_encode(['ok' => true]);
} else {
    echo json_encode(['ok' => false]);
}
?>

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
    window.open('descargar_compra.php', '_blank');
});
</script>

<button id="descargarPDF" disabled>Descargar PDF</button>