<?php
include('Conexion.php');

// --- Verificar si el formulario fue enviado ---
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tipo = $_POST['tipo_reporte'];
    $fechaInicio = $_POST['fecha'];
    $fechaFin = $_POST['fecha2'];

    // --- Validar campos ---
    if (empty($tipo) || empty($fechaInicio) || empty($fechaFin)) {
        die("❌ Error: Faltan datos del formulario.");
    }

    // --- Determinar tabla según el tipo de reporte ---
    switch ($tipo) {
        case 'entradas':
            $tabla = 'Entradas';
            break;
        case 'salidas':
            $tabla = 'Salidas';
            break;
        case 'inventario':
            $tabla = 'Inventario';
            break;
        default:
            die("❌ Tipo de reporte no válido.");
    }

    // --- Consulta SQL por rango de fechas ---
    $sql = "SELECT * FROM $tabla WHERE Fecha BETWEEN '$fechaInicio' AND '$fechaFin' ORDER BY Fecha ASC";
    $resultado = mysqli_query($conexion, $sql);

    if (!$resultado) {
        die("❌ Error en la consulta: " . mysqli_error($conexion));
    }

    $datos = [];
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $datos[] = $fila;
    }

    mysqli_close($conexion);
} else {
    die("❌ Acceso no permitido.");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reporte de <?= ucfirst($tipo) ?></title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f4f4f4;
      margin: 40px;
    }
    h1 {
      color: #6c63ff;
      text-transform: capitalize;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      background: white;
      border-radius: 10px;
      overflow: hidden;
    }
    th, td {
      padding: 10px;
      text-align: center;
      border-bottom: 1px solid #ddd;
    }
    th {
      background-color: #6c63ff;
      color: white;
    }
    tr:hover {
      background-color: #f1f1f1;
    }
    a {
      display: inline-block;
      margin-top: 20px;
      background: #6c63ff;
      color: white;
      text-decoration: none;
      padding: 10px 20px;
      border-radius: 5px;
    }
    a:hover {
      background: #5a52d5;
    }
  </style>
</head>
<body>

  <h1>Reporte de <?= ucfirst($tipo) ?></h1>
  <p>📅 Desde <b><?= htmlspecialchars($fechaInicio) ?></b> hasta <b><?= htmlspecialchars($fechaFin) ?></b></p>

  <?php if (count($datos) > 0): ?>
    <table>
      <thead>
        <tr>
          <?php foreach (array_keys($datos[0]) as $columna): ?>
            <th><?= htmlspecialchars($columna) ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($datos as $fila): ?>
          <tr>
            <?php foreach ($fila as $valor): ?>
              <td><?= htmlspecialchars($valor) ?></td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p>No hay registros de <?= htmlspecialchars($tipo) ?> en el rango de fechas seleccionado.</p>
  <?php endif; ?>

  <a href="ReporteEntradas.php">⬅️ Volver</a>

</body>
</html>
