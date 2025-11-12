<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
include('Conexion.php');

$response = ['success' => false, 'message' => '', 'errors' => []];

// Only accept JSON POST
$raw = file_get_contents('php://input');
if (!$raw) {
    $response['message'] = 'No se recibió información';
    echo json_encode($response);
    exit;
}
$data = json_decode($raw, true);
if (!is_array($data) || !isset($data['items']) || !is_array($data['items'])) {
    $response['message'] = 'Formato de datos inválido';
    echo json_encode($response);
    exit;
}

$items = $data['items'];
if (count($items) === 0) {
    $response['message'] = 'El carrito está vacío';
    echo json_encode($response);
    exit;
}

// Validate session user
$usuario = isset($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
if (!$usuario) {
    $response['message'] = 'Usuario no autenticado';
    echo json_encode($response);
    exit;
}

// Start transaction
mysqli_autocommit($conexion, false);
$ok = true;
$errors = [];

// Crear tabla `salidas` si no existe (registro de salidas de producto)
$createSalidasSQL = "CREATE TABLE IF NOT EXISTS salidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATETIME NOT NULL,
    usuario VARCHAR(150),
    codigo VARCHAR(100),
    cantidad INT,
    venta_id INT NULL,
    nota TEXT
)";
@mysqli_query($conexion, $createSalidasSQL);


// We'll build a map of stock updates and check availability
foreach ($items as $it) {
    // Esperamos {codigo, cantidad}
    $codigo = isset($it['codigo']) ? $it['codigo'] : null;
    $cantidad = isset($it['cantidad']) ? intval($it['cantidad']) : 0;
    if ($codigo === null || $cantidad <= 0) {
        $errors[] = "Producto con código $codigo tiene cantidad inválida";
        $ok = false;
        continue;
    }

    // Buscar stock por codigo
    $sel = mysqli_prepare($conexion, "SELECT id, cantidad FROM stock WHERE codigo = ? LIMIT 1");
    if (!$sel) {
        $errors[] = 'Error al preparar SELECT stock: ' . mysqli_error($conexion);
        $ok = false;
        break;
    }
    mysqli_stmt_bind_param($sel, 's', $codigo);
    mysqli_stmt_execute($sel);
    mysqli_stmt_bind_result($sel, $stock_id, $stock_qty);
    if (!mysqli_stmt_fetch($sel)) {
        // Si no existe registro en stock, crear uno con cantidad 0 para permitir la salida (stock puede volverse negativo)
        mysqli_stmt_close($sel);
        $ins = mysqli_prepare($conexion, "INSERT INTO stock (codigo, cantidad) VALUES (?, 0)");
        if ($ins) {
            mysqli_stmt_bind_param($ins, 's', $codigo);
            if (mysqli_stmt_execute($ins)) {
                $stock_id = mysqli_insert_id($conexion);
                $stock_qty = 0;
            } else {
                $errors[] = "No se pudo crear registro de stock para $codigo: " . mysqli_stmt_error($ins);
                $ok = false;
                mysqli_stmt_close($ins);
                continue;
            }
            mysqli_stmt_close($ins);
        } else {
            $errors[] = 'Error al preparar INSERT stock: ' . mysqli_error($conexion);
            $ok = false;
            continue;
        }
    } else {
        mysqli_stmt_close($sel);
    }

    // Permitimos stock negativo, solo registramos una advertencia en el log si existe
    if ($stock_qty < $cantidad) {
        error_log("Venta con stock negativo - Código: $codigo, Stock actual: $stock_qty, Solicitado: $cantidad");
    }
}

if (!$ok) {
    mysqli_rollback($conexion);
    mysqli_autocommit($conexion, true);
    $response['message'] = 'Validación de stock falló';
    $response['errors'] = $errors;
    echo json_encode($response);
    exit;
}

// If validation passed, decrement stock (and record sale if possible)
// Optional: insert into ventas / venta_items if those tables exist
$venta_id = null;
try {
    // Attempt to create a venta record (best-effort)
    $createVenta = mysqli_prepare($conexion, "INSERT INTO ventas (usuario, fecha_total) VALUES (?, NOW())");
    if ($createVenta) {
        mysqli_stmt_bind_param($createVenta, 's', $usuario);
        mysqli_stmt_execute($createVenta);
        $venta_id = mysqli_insert_id($conexion);
        mysqli_stmt_close($createVenta);
    }
} catch (Exception $e) {
    // ignore, continue
}

foreach ($items as $it) {
    $codigo = $it['codigo'];
    $cantidad = intval($it['cantidad']);

    // Decrement stock by id found earlier
    $sel = mysqli_prepare($conexion, "SELECT id, cantidad FROM stock WHERE codigo = ? LIMIT 1");
    mysqli_stmt_bind_param($sel, 's', $codigo);
    mysqli_stmt_execute($sel);
    mysqli_stmt_bind_result($sel, $stock_id, $stock_qty);
    mysqli_stmt_fetch($sel);
    mysqli_stmt_close($sel);

    $upd = mysqli_prepare($conexion, "UPDATE stock SET cantidad = cantidad - ? WHERE id = ?");
    if (!$upd) {
        $errors[] = 'Error al preparar UPDATE para ' . $codigo . ': ' . mysqli_error($conexion);
        $ok = false;
        break;
    }
    mysqli_stmt_bind_param($upd, 'ii', $cantidad, $stock_id);
    if (!mysqli_stmt_execute($upd)) {
        $errors[] = 'Error al ejecutar UPDATE para ' . $codigo . ': ' . mysqli_stmt_error($upd);
        mysqli_stmt_close($upd);
        $ok = false;
        break;
    }
    $affected = mysqli_stmt_affected_rows($upd);
    mysqli_stmt_close($upd);
    if ($affected <= 0) {
        // Si no afectó filas algo inusual ocurrió; marcar error
        $errors[] = "No se pudo descontar stock para $codigo; operación no afectó filas";
        $ok = false;
        break;
    }

    // Insert venta_item if table exists and venta_id was created
    if ($venta_id) {
        $insItem = mysqli_prepare($conexion, "INSERT INTO venta_items (venta_id, codigo, cantidad) VALUES (?, ?, ?)");
        if ($insItem) {
            mysqli_stmt_bind_param($insItem, 'isi', $venta_id, $codigo, $cantidad);
            @mysqli_stmt_execute($insItem);
            mysqli_stmt_close($insItem);
        }
    }

    // Registrar la salida en la tabla `salidas` (requerido)
    $insSalida = mysqli_prepare($conexion, "INSERT INTO salidas (fecha, usuario, codigo, cantidad, venta_id) VALUES (NOW(), ?, ?, ?, ?)");
    if (!$insSalida) {
        $errors[] = 'Error al preparar INSERT en salidas: ' . mysqli_error($conexion);
        $ok = false;
        break;
    }
    
    mysqli_stmt_bind_param($insSalida, 'ssii', $usuario, $codigo, $cantidad, $venta_id);
    if (!mysqli_stmt_execute($insSalida)) {
        $errors[] = 'Error al registrar salida para ' . $codigo . ': ' . mysqli_stmt_error($insSalida);
        mysqli_stmt_close($insSalida);
        $ok = false;
        break;
    }
    mysqli_stmt_close($insSalida);
}

if ($ok) {
    mysqli_commit($conexion);
    mysqli_autocommit($conexion, true);
    $response['success'] = true;
    $response['message'] = 'Venta procesada correctamente';
    echo json_encode($response);
    exit;
} else {
    mysqli_rollback($conexion);
    mysqli_autocommit($conexion, true);
    $response['message'] = 'Error durante el procesamiento';
    $response['errors'] = $errors;
    echo json_encode($response);
    exit;
}

?>