<?php
session_start();
include('Conexion.php');

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = trim($_POST['codigo'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $precio = floatval($_POST['precio'] ?? 0);
    $cantidad = intval($_POST['cantidad'] ?? 0);

    if ($codigo === '' || $nombre === '' || $precio <= 0 || $cantidad < 0) {
        $error = 'Completa todos los campos correctamente.';
    } else {
        // iniciar transacción
        mysqli_begin_transaction($conexion);
        try {
            // insertar en productos
            $pstmt = mysqli_prepare($conexion, "INSERT INTO productos (codigo, nombre, precio) VALUES (?, ?, ?)");
            if (!$pstmt) throw new Exception('Error prepare productos: ' . mysqli_error($conexion));
            mysqli_stmt_bind_param($pstmt, 'ssd', $codigo, $nombre, $precio);
            if (!mysqli_stmt_execute($pstmt)) throw new Exception('Error insertar productos: ' . mysqli_stmt_error($pstmt));
            mysqli_stmt_close($pstmt);

            // insertar en stock
            $spstmt = mysqli_prepare($conexion, "INSERT INTO stock (codigo, cantidad) VALUES (?, ?)");
            if (!$spstmt) throw new Exception('Error prepare stock: ' . mysqli_error($conexion));
            mysqli_stmt_bind_param($spstmt, 'si', $codigo, $cantidad);
            if (!mysqli_stmt_execute($spstmt)) throw new Exception('Error insertar stock: ' . mysqli_stmt_error($spstmt));
            mysqli_stmt_close($spstmt);

            mysqli_commit($conexion);
            $success = 'Producto agregado correctamente.';
        } catch (Exception $e) {
            mysqli_rollback($conexion);
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Agregar Producto</title>
  <link rel="stylesheet" href="css/AgregarProducto.css">
</head>
<body>
  <div style="max-width:600px;margin:20px auto;">
    <h2>Agregar Producto</h2>
    <?php if ($error): ?><p style="color:red"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
    <?php if ($success): ?><p style="color:green"><?php echo htmlspecialchars($success); ?></p><?php endif; ?>
    <form method="post">
      <div class="input-wrapper"><input type="text" name="codigo" placeholder="Código" required></div>
      <div class="input-wrapper"><input type="text" name="nombre" placeholder="Nombre" required></div>
      <div class="input-wrapper"><input type="number" step="0.01" name="precio" placeholder="Precio" required></div>
      <div class="input-wrapper"><input type="number" name="cantidad" placeholder="Cantidad inicial" required></div>
      <div style="display:flex;gap:10px"><button type="submit" class="btn">Agregar</button> <a class="btn btn-secondary" href="opciones.php">Volver</a></div>
    </form>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>
