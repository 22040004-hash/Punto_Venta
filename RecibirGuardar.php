<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
include('Conexion.php');

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Método no permitido';
    echo json_encode($response);
    exit;
}

$codigo = isset($_POST['codigo']) ? trim($_POST['codigo']) : '';
$cantidad = isset($_POST['cantidad']) ? intval($_POST['cantidad']) : 0;

if ($codigo === '' || $cantidad <= 0) {
    $response['message'] = 'Código o cantidad inválidos';
    echo json_encode($response);
    exit;
}

// Primero buscar el item en stock por codigo
$found = false;
$item_id = null;
$current_qty = null;
$sel = mysqli_prepare($conexion, "SELECT id, codigo, cantidad FROM stock WHERE codigo = ? LIMIT 1");
if ($sel) {
    mysqli_stmt_bind_param($sel, 's', $codigo);
    mysqli_stmt_execute($sel);
    mysqli_stmt_bind_result($sel, $res_id, $res_codigo, $res_cantidad);
    if (mysqli_stmt_fetch($sel)) {
        $found = true;
        $item_id = $res_id;
        $current_qty = $res_cantidad;
    }
    mysqli_stmt_close($sel);
}

// Si no se encontró por codigo, intentar buscar por id si codigo es numérico
if (!$found && is_numeric($codigo)) {
    $maybe_id = intval($codigo);
    $sel2 = mysqli_prepare($conexion, "SELECT id, codigo, cantidad FROM stock WHERE id = ? LIMIT 1");
    if ($sel2) {
        mysqli_stmt_bind_param($sel2, 'i', $maybe_id);
        mysqli_stmt_execute($sel2);
        mysqli_stmt_bind_result($sel2, $res_id2, $res_codigo2, $res_cantidad2);
        if (mysqli_stmt_fetch($sel2)) {
            $found = true;
            $item_id = $res_id2;
            $current_qty = $res_cantidad2;
            $codigo = $res_codigo2; // normalizar codigo
        }
        mysqli_stmt_close($sel2);
    }
}

if (!$found) {
    // Devolver algunas filas de ejemplo para ayudar al diagnóstico
    $sample = [];
    $r = mysqli_query($conexion, "SELECT id, codigo, nombre, cantidad FROM stock LIMIT 10");
    if ($r) {
        while ($row = mysqli_fetch_assoc($r)) $sample[] = $row;
    }
    $response['message'] = 'No se encontró el item en stock para el código proporcionado.';
    $response['sample'] = $sample;
    echo json_encode($response);
    exit;
}

// Usar id para UPDATE (más seguro)
$update = mysqli_prepare($conexion, "UPDATE stock SET cantidad = cantidad + ? WHERE id = ?");
if (!$update) {
    $response['message'] = 'Error en preparación UPDATE: ' . mysqli_error($conexion);
    echo json_encode($response);
    exit;
}
mysqli_stmt_bind_param($update, 'ii', $cantidad, $item_id);
if (!mysqli_stmt_execute($update)) {
    $response['message'] = 'Error al ejecutar UPDATE: ' . mysqli_stmt_error($update);
    mysqli_stmt_close($update);
    echo json_encode($response);
    exit;
}
$affected = mysqli_stmt_affected_rows($update);
mysqli_stmt_close($update);

if ($affected <= 0) {
    $response['message'] = 'No se pudo actualizar el stock (affected rows = 0).';
    echo json_encode($response);
    exit;
}

// Obtener la nueva cantidad por id
$sel3 = mysqli_prepare($conexion, "SELECT cantidad FROM stock WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($sel3, 'i', $item_id);
mysqli_stmt_execute($sel3);
mysqli_stmt_bind_result($sel3, $nueva_cantidad);
mysqli_stmt_fetch($sel3);
mysqli_stmt_close($sel3);

// Intentar registrar la entrada en tabla 'entradas' si existe (no fatales)
if ($stmt = mysqli_prepare($conexion, "INSERT INTO entradas (codigo, cantidad, fecha, usuario) VALUES (?, ?, NOW(), ?)") ) {
    $usuario = isset($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
    mysqli_stmt_bind_param($stmt, 'sis', $codigo, $cantidad, $usuario);
    @mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

mysqli_close($conexion);

$response['success'] = true;
$response['message'] = 'Stock actualizado';
$response['nueva_cantidad'] = intval($nueva_cantidad);

echo json_encode($response);
exit;

?>
