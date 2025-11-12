<?php
session_start();
include('Conexion.php');

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario'])) {
    $response['message'] = 'No autorizado';
    echo json_encode($response);
    exit();
}

// Verificar si el usuario es administrador
$usuario_actual = $_SESSION['usuario'];
$query_rol = mysqli_query($conexion, "SELECT rol FROM usuarios WHERE usuario = '$usuario_actual'");
$rol_usuario = 'empleado';

if ($query_rol && mysqli_num_rows($query_rol) > 0) {
    $row_rol = mysqli_fetch_assoc($query_rol);
    $rol_usuario = $row_rol['rol'] ?? 'empleado';
}

if ($rol_usuario !== 'admin') {
    $response['message'] = 'No tienes permisos para eliminar usuarios';
    echo json_encode($response);
    exit();
}

// Obtener ID del usuario a eliminar
$id_usuario = isset($_POST['id_usuario']) ? intval($_POST['id_usuario']) : 0;

if ($id_usuario <= 0) {
    $response['message'] = 'ID de usuario inválido';
    echo json_encode($response);
    exit();
}

// No permitir eliminar el primer usuario (admin principal)
if ($id_usuario === 1) {
    $response['message'] = 'No se puede eliminar el administrador principal';
    echo json_encode($response);
    exit();
}

// No permitir que el usuario se elimine a sí mismo
$query_self = mysqli_query($conexion, "SELECT id_usuario FROM usuarios WHERE usuario = '$usuario_actual' AND id_usuario = $id_usuario");
if ($query_self && mysqli_num_rows($query_self) > 0) {
    $response['message'] = 'No puedes eliminar tu propia cuenta';
    echo json_encode($response);
    exit();
}

// Eliminar el usuario
$query_delete = mysqli_prepare($conexion, "DELETE FROM usuarios WHERE id_usuario = ?");
mysqli_stmt_bind_param($query_delete, 'i', $id_usuario);

if (mysqli_stmt_execute($query_delete)) {
    $response['success'] = true;
    $response['message'] = 'Usuario eliminado correctamente';
} else {
    $response['message'] = 'Error al eliminar usuario: ' . mysqli_error($conexion);
}

mysqli_stmt_close($query_delete);
mysqli_close($conexion);

echo json_encode($response);
?>
