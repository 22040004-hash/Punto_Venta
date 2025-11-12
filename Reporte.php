<?php
session_start();
include('Conexion.php');

// --- INICIALIZAR VARIABLES ---
$tipo_reporte = $_POST['tipo_reporte'] ?? '';
$fecha_desde = $_POST['fecha_desde'] ?? '';
$fecha_hasta = $_POST['fecha_hasta'] ?? '';
$datos = [];
$tabla = '';

// Variables de debug y totales
$error_consulta = '';
$total_registros = 0;
$total_cantidad = 0;
$total_valor = 0;

// --- CONSULTA SEGÚN EL TIPO DE REPORTE ---
if ($tipo_reporte === 'entradas') {
  // Reporte de entradas
  $query = "SELECT fecha AS 'Fecha', 
                   usuario AS 'Usuario', 
                   codigo AS 'Código', 
                   cantidad AS 'Cantidad' 
            FROM entradas 
            WHERE 1=1";
  
  if (!empty($fecha_desde) && !empty($fecha_hasta)) {
    $query .= " AND fecha BETWEEN '$fecha_desde 00:00:00' AND '$fecha_hasta 23:59:59'";
  }
  
  $query .= " ORDER BY fecha DESC";
  $result = mysqli_query($conexion, $query);
  
  if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
      $datos[] = $row;
      $total_cantidad += (int)$row['Cantidad']; // Sumar cantidades
    }
    $total_registros = count($datos);
  } else {
    $error_consulta = mysqli_error($conexion);
  }
  
} elseif ($tipo_reporte === 'salidas') {
  // Reporte de salidas
  $query = "SELECT fecha AS 'Fecha', 
                   usuario AS 'Usuario', 
                   codigo AS 'Código', 
                   cantidad AS 'Cantidad' 
            FROM salidas 
            WHERE 1=1";
  
  if (!empty($fecha_desde) && !empty($fecha_hasta)) {
    $query .= " AND fecha BETWEEN '$fecha_desde 00:00:00' AND '$fecha_hasta 23:59:59'";
  }
  
  $query .= " ORDER BY fecha DESC";
  $result = mysqli_query($conexion, $query);
  
  if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
      $datos[] = $row;
      $total_cantidad += (int)$row['Cantidad']; // Sumar cantidades
    }
    $total_registros = count($datos);
  } else {
    $error_consulta = mysqli_error($conexion);
  }
  
} elseif ($tipo_reporte === 'ventas') {
  // Reporte de ventas: resumen por venta (id, fecha, usuario, total)
  $query = "SELECT v.id AS 'ID', v.fecha_total AS 'Fecha', v.usuario AS 'Usuario', 
                   COALESCE(SUM(vi.cantidad * p.precio), 0) AS 'Total' 
            FROM ventas v 
            LEFT JOIN venta_items vi ON vi.venta_id = v.id 
            LEFT JOIN productos p ON p.codigo = vi.codigo 
            WHERE 1=1";

  if (!empty($fecha_desde) && !empty($fecha_hasta)) {
    $query .= " AND v.fecha_total BETWEEN '$fecha_desde 00:00:00' AND '$fecha_hasta 23:59:59'";
  }

  $query .= " GROUP BY v.id ORDER BY v.fecha_total DESC";
  $result = mysqli_query($conexion, $query);

  if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
      // Asegurar tipo numérico en Total
      $row['Total'] = (float)$row['Total'];
      $datos[] = $row;
      $total_valor += (float)$row['Total']; // Sumar totales de ventas
    }
    $total_registros = count($datos);
  } else {
    $error_consulta = mysqli_error($conexion);
  }
  
} elseif ($tipo_reporte === 'inventario') {
  // Reporte de inventario (stock actual)
  $query = "SELECT codigo AS 'Código', 
                   cantidad AS 'Cantidad', 
                   fecha_actualizacion AS 'Última Actualización' 
            FROM stock 
            ORDER BY codigo ASC";
  
  $result = mysqli_query($conexion, $query);
  
  if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
      $datos[] = $row;
      $total_cantidad += (int)$row['Cantidad']; // Sumar cantidades
    }
    $total_registros = count($datos);
  } else {
    $error_consulta = mysqli_error($conexion);
  }
}

mysqli_close($conexion);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="css/reporte.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <title>Reportes - Sistema de Punto de Venta</title>
  
  <script>
    function exportarExcel() {
      const table = document.getElementById('reporteTable');
      if (!table) {
        alert('No hay tabla para exportar');
        return;
      }

      let html = table.outerHTML;
      const blob = new Blob(['\ufeff' + html], {
        type: 'application/vnd.ms-excel'
      });

      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      
      const tipoReporte = '<?= $tipo_reporte ?>';
      const fecha = new Date().toISOString().split('T')[0];
      link.download = `reporte_${tipoReporte}_${fecha}.xls`;
      
      link.click();
      URL.revokeObjectURL(url);
    }
  </script>
</head>
<body>

<div class="container-report">
    <h1 class="page-title">📊 Sistema de Reportes</h1>
    
    <!-- FORMULARIO DE FILTRO -->
    <form method="post">
      <h2 style="margin-bottom: 25px; color: #333; font-size: 1.8em;">
        <i class="fas fa-filter"></i> Generar Reporte
      </h2>

      <div class="form-grid">
        <div class="form-group">
          <label for="tipo_reporte">
            <i class="fas fa-file-alt"></i> Tipo de reporte:
          </label>
          <select name="tipo_reporte" id="tipo_reporte" required>
            <option value="">-- Selecciona una opción --</option>
            <option value="entradas" <?= $tipo_reporte === 'entradas' ? 'selected' : '' ?>>📥 Entradas de Productos</option>
            <option value="salidas" <?= $tipo_reporte === 'salidas' ? 'selected' : '' ?>>📤 Salidas de Productos</option>
            <option value="ventas" <?= $tipo_reporte === 'ventas' ? 'selected' : '' ?>>💳 Ventas</option>
            <option value="inventario" <?= $tipo_reporte === 'inventario' ? 'selected' : '' ?>>📦 Inventario Actual</option>
          </select>
        </div>

        <div class="form-group">
          <label for="fecha_desde">
            <i class="fas fa-calendar-alt"></i> Desde el día: <em>(opcional)</em>
          </label>
          <input type="date" id="fecha_desde" name="fecha_desde" value="<?= $fecha_desde ?>">
        </div>

        <div class="form-group">
          <label for="fecha_hasta">
            <i class="fas fa-calendar-check"></i> Hasta el día: <em>(opcional)</em>
          </label>
          <input type="date" id="fecha_hasta" name="fecha_hasta" value="<?= $fecha_hasta ?>">
        </div>
      </div>

      <div class="btn-group">
        <button type="submit">
          <i class="fas fa-chart-line"></i> Generar Reporte
        </button>
        <a href="Opciones.php" class="btn btn-secondary">
          <i class="fas fa-arrow-left"></i> Regresar
        </a>
      </div>
    </form>

    <!-- MENSAJES DE ESTADO -->
    <?php if (!empty($error_consulta)): ?>
      <div class="alert alert-error">
        <i class="fas fa-exclamation-circle" style="font-size: 1.5em;"></i>
        <div>
          <strong>Error en la consulta:</strong><br>
          <?= htmlspecialchars($error_consulta) ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($tipo_reporte)): ?>
      <div class="alert alert-success">
        <i class="fas fa-check-circle" style="font-size: 1.5em;"></i>
        <div style="flex: 1;">
          <strong>Reporte Generado:</strong> <?= ucfirst($tipo_reporte) ?><br>
          <div style="margin-top: 8px; display: flex; gap: 20px; flex-wrap: wrap;">
            <span><i class="fas fa-list"></i> <strong><?= $total_registros ?></strong> registros</span>
            <?php if ($total_cantidad > 0): ?>
              <span><i class="fas fa-boxes"></i> <strong><?= number_format($total_cantidad) ?></strong> unidades</span>
            <?php endif; ?>
            <?php if ($total_valor > 0): ?>
              <span><i class="fas fa-dollar-sign"></i> <strong>$<?= number_format($total_valor, 2) ?></strong></span>
            <?php endif; ?>
            <?php if (!empty($fecha_desde) && !empty($fecha_hasta)): ?>
              <span><i class="fas fa-calendar"></i> <?= date('Y/m/d', strtotime($fecha_desde)) ?> - <?= date('Y/m/d', strtotime($fecha_hasta)) ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- TABLA DE RESULTADOS -->
    <?php if (empty($tipo_reporte)): ?>
      <div class="table-container">
        <div class="empty-state">
          <i class="fas fa-file-invoice"></i>
          <h3>Selecciona un tipo de reporte</h3>
          <p style="color: #666; margin-top: 10px;">Elige el tipo de reporte que deseas generar y presiona el botón.</p>
        </div>
      </div>
    <?php elseif (empty($datos)): ?>
      <div class="table-container">
        <div class="empty-state alert-warning">
          <i class="fas fa-inbox"></i>
          <h3>No hay datos para mostrar</h3>
          <p>No se encontraron registros para el tipo de reporte seleccionado.</p>
          <?php if ($tipo_reporte === 'entradas'): ?>
            <p style="margin-top: 15px;">💡 <strong>Sugerencia:</strong> Ve a <a href="Recibir.php" style="color: #6c63ff;">Recibir Productos</a> para registrar entradas.</p>
          <?php elseif ($tipo_reporte === 'salidas'): ?>
            <p style="margin-top: 15px;">💡 <strong>Sugerencia:</strong> Ve a <a href="Home.php" style="color: #6c63ff;">Punto de Venta</a> para realizar ventas.</p>
          <?php elseif ($tipo_reporte === 'inventario'): ?>
            <p style="margin-top: 15px;">💡 <strong>Sugerencia:</strong> Ve a <a href="AgregarProducto.php" style="color: #6c63ff;">Agregar Producto</a> para agregar productos.</p>
          <?php endif; ?>
        </div>
      </div>
    <?php else: ?>
      <div class="table-container">
        <div class="table-header-actions print-hide">
          <h3 style="margin: 0; color: #333;">
            <i class="fas fa-table"></i> Resultados del Reporte
          </h3>
          <div style="display: flex; gap: 10px;">
            <button type="button" class="btn-export" onclick="window.print()">
              <i class="fas fa-print"></i> Imprimir
            </button>
            <button type="button" class="btn-export" onclick="exportarExcel()">
              <i class="fas fa-file-excel"></i> Exportar Excel
            </button>
          </div>
        </div>
        <div class="table-scroll">
          <table id="reporteTable">
            <thead>
              <tr>
                <?php 
                  $columnas = array_keys($datos[0]);
                  $iconos = [
                    'codigo' => 'fa-barcode',
                    'Código' => 'fa-barcode',
                    'nombre' => 'fa-box',
                    'Producto' => 'fa-box',
                    'cantidad' => 'fa-sort-numeric-up',
                    'Cantidad' => 'fa-sort-numeric-up',
                    'Cantidad Actual' => 'fa-cubes',
                    'Stock Actual' => 'fa-cubes',
                    'precio' => 'fa-dollar-sign',
                    'Precio Unitario' => 'fa-dollar-sign',
                    'Valor Total' => 'fa-calculator',
                    'Total' => 'fa-calculator',
                    'total' => 'fa-calculator',
                    'fecha' => 'fa-calendar',
                    'Fecha' => 'fa-calendar',
                    'Última Actualización' => 'fa-clock'
                  ];
                ?>
                <?php foreach ($columnas as $columna): ?>
                  <th>
                    <?php 
                      $icono = $iconos[$columna] ?? 'fa-table';
                      echo '<i class="fas ' . $icono . '"></i> ';
                      echo htmlspecialchars($columna);
                    ?>
                  </th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($datos as $index => $fila): ?>
                <tr class="<?= $index % 2 === 0 ? 'row-even' : 'row-odd' ?>">
                  <?php foreach ($fila as $key => $valor): ?>
                    <?php if ($key === 'Precio Unitario' || $key === 'Valor Total'): ?>
                      <td class="text-right price-cell">$<?= number_format((float)$valor, 2) ?></td>
                    <?php elseif ($key === 'Cantidad' || $key === 'Cantidad Actual' || $key === 'Stock Actual'): ?>
                      <td class="text-center"><span class="badge-quantity"><?= number_format((float)$valor, 0) ?></span></td>
                    <?php elseif ($key === 'Código' || $key === 'codigo'): ?>
                      <td><span class="badge-code"><?= htmlspecialchars($valor ?? 'N/A') ?></span></td>
                    <?php elseif ($key === 'Producto' || $key === 'nombre'): ?>
                      <td class="product-name"><?= htmlspecialchars($valor ?? 'N/A') ?></td>
                    <?php elseif (strpos(strtolower($key), 'fecha') !== false): ?>
                      <td class="text-center"><span class="date-text"><?= $valor ? date('Y/m/d H:i', strtotime($valor)) : 'N/A' ?></span></td>
                    <?php else: ?>
                      <td><?= htmlspecialchars($valor ?? 'N/A') ?></td>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
              
              <!-- FILA DE TOTALES -->
              <?php if (!empty($datos)): ?>
                <tr class="totals-row">
                  <?php 
                    $num_columnas = count($columnas);
                  ?>
                  
                  <?php if ($tipo_reporte === 'inventario'): ?>
                    <!-- Total para inventario -->
                    <td colspan="3" class="text-right"><strong><i class="fas fa-calculator"></i> TOTALES:</strong></td>
                    <td class="text-center"><span class="badge-quantity"><?= number_format($total_cantidad) ?></span></td>
                    <td></td>
                    <td class="text-right"><strong>$<?= number_format($total_valor, 2) ?></strong></td>
                    <td></td>
                  <?php elseif ($tipo_reporte === 'entradas'): ?>
                    <!-- Total para entradas -->
                    <td colspan="2" class="text-right"><strong><i class="fas fa-calculator"></i> TOTAL ENTRADAS:</strong></td>
                    <td class="text-center"><span class="badge-quantity"><?= number_format($total_cantidad) ?></span></td>
                    <td colspan="<?= $num_columnas - 3 ?>"></td>
                  <?php elseif ($tipo_reporte === 'salidas'): ?>
                    <!-- Total para salidas -->
                    <td colspan="2" class="text-right"><strong><i class="fas fa-calculator"></i> TOTAL SALIDAS:</strong></td>
                    <td class="text-center"><span class="badge-quantity"><?= number_format($total_cantidad) ?></span></td>
                    <td colspan="<?= $num_columnas - 3 ?>"></td>
                  <?php elseif ($tipo_reporte === 'ventas'): ?>
                    <!-- Total para ventas -->
                    <td colspan="2" class="text-right"><strong><i class="fas fa-calculator"></i> TOTAL VENTAS:</strong></td>
                    <td class="text-center"><span class="badge-quantity"><?= number_format($total_registros) ?></span></td>
                    <td class="text-right"><strong>$<?= number_format($total_valor, 2) ?></strong></td>
                    <td colspan="<?= max(0, $num_columnas - 4) ?>"></td>
                  <?php endif; ?>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </main>

</body>
</html>
