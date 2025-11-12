<?php
session_start();
include('Conexion.php');

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario'])) {
    header('Location: Index.php');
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
    header('Location: users.php');
    exit();
}

// Obtener ID del usuario a editar
$id_usuario = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_usuario <= 0) {
    header('Location: users.php');
    exit();
}

// Obtener datos del usuario
$query = mysqli_prepare($conexion, "SELECT * FROM usuarios WHERE id_usuario = ?");
mysqli_stmt_bind_param($query, 'i', $id_usuario);
mysqli_stmt_execute($query);
$result = mysqli_stmt_get_result($query);
$usuario_editar = mysqli_fetch_assoc($result);
mysqli_stmt_close($query);

if (!$usuario_editar) {
    header('Location: users.php');
    exit();
}

// Procesar formulario de edición
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $nombre_completo = trim($_POST['nombre_completo'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';
    $rol = $_POST['rol'] ?? 'empleado';
    
    if (empty($usuario) || empty($nombre_completo) || empty($correo)) {
        $error = 'Todos los campos son obligatorios excepto la contraseña';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo no tiene un formato válido';
    } else {
        // Verificar si el usuario o correo ya existen (excepto el actual)
        $check = mysqli_prepare($conexion, "SELECT id_usuario FROM usuarios WHERE (usuario = ? OR correo = ?) AND id_usuario != ? LIMIT 1");
        mysqli_stmt_bind_param($check, 'ssi', $usuario, $correo, $id_usuario);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);
        
        if (mysqli_stmt_num_rows($check) > 0) {
            $error = 'El usuario o correo ya están registrados';
        } else {
            // Actualizar usuario
            if (!empty($password)) {
                // Si se proporciona nueva contraseña
                $password_hash = md5($password);
                $update = mysqli_prepare($conexion, "UPDATE usuarios SET usuario = ?, contraseña = ?, nombre_completo = ?, correo = ?, rol = ? WHERE id_usuario = ?");
                mysqli_stmt_bind_param($update, 'sssssi', $usuario, $password_hash, $nombre_completo, $correo, $rol, $id_usuario);
            } else {
                // Sin cambiar contraseña
                $update = mysqli_prepare($conexion, "UPDATE usuarios SET usuario = ?, nombre_completo = ?, correo = ?, rol = ? WHERE id_usuario = ?");
                mysqli_stmt_bind_param($update, 'ssssi', $usuario, $nombre_completo, $correo, $rol, $id_usuario);
            }
            
            if (mysqli_stmt_execute($update)) {
                $success = 'Usuario actualizado correctamente';
                // Recargar datos del usuario
                $query_reload = mysqli_prepare($conexion, "SELECT * FROM usuarios WHERE id_usuario = ?");
                mysqli_stmt_bind_param($query_reload, 'i', $id_usuario);
                mysqli_stmt_execute($query_reload);
                $result_reload = mysqli_stmt_get_result($query_reload);
                $usuario_editar = mysqli_fetch_assoc($result_reload);
                mysqli_stmt_close($query_reload);
            } else {
                $error = 'Error al actualizar usuario: ' . mysqli_error($conexion);
            }
            mysqli_stmt_close($update);
        }
        mysqli_stmt_close($check);
    }
}

mysqli_close($conexion);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #000000 0%, #1a237e 50%, #0d47a1 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .edit-container {
            max-width: 600px;
            margin: 50px auto;
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .edit-container h2 {
            color: #1976d2;
            margin-bottom: 30px;
            text-align: center;
        }
        .form-label {
            font-weight: 600;
            color: #333;
        }
        .btn-primary {
            background: linear-gradient(135deg, #1976d2 0%, #0d47a1 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #1565c0 0%, #0a3d91 100%);
        }
        .btn-secondary {
            background: linear-gradient(135deg, #212121 0%, #000000 100%);
            border: 2px solid #1976d2;
        }
        .alert {
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <div class="edit-container">
        <h2><i class="fas fa-user-edit"></i> Editar Usuario</h2>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label for="usuario" class="form-label">
                    <i class="fas fa-user"></i> Nombre de Usuario
                </label>
                <input type="text" class="form-control" id="usuario" name="usuario" 
                       value="<?= htmlspecialchars($usuario_editar['usuario']) ?>" required>
            </div>

            <div class="mb-3">
                <label for="nombre_completo" class="form-label">
                    <i class="fas fa-id-card"></i> Nombre Completo
                </label>
                <input type="text" class="form-control" id="nombre_completo" name="nombre_completo" 
                       value="<?= htmlspecialchars($usuario_editar['nombre_completo']) ?>" required>
            </div>

            <div class="mb-3">
                <label for="correo" class="form-label">
                    <i class="fas fa-envelope"></i> Correo Electrónico
                </label>
                <input type="email" class="form-control" id="correo" name="correo" 
                       value="<?= htmlspecialchars($usuario_editar['correo']) ?>" required>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">
                    <i class="fas fa-lock"></i> Nueva Contraseña <small class="text-muted">(dejar vacío para no cambiar)</small>
                </label>
                <input type="password" class="form-control" id="password" name="password">
            </div>

            <div class="mb-3">
                <label for="rol" class="form-label">
                    <i class="fas fa-user-shield"></i> Rol
                </label>
                <select class="form-select" id="rol" name="rol" required <?= $id_usuario === 1 ? 'disabled' : '' ?>>
                    <option value="empleado" <?= $usuario_editar['rol'] === 'empleado' ? 'selected' : '' ?>>👤 Empleado</option>
                    <option value="admin" <?= $usuario_editar['rol'] === 'admin' ? 'selected' : '' ?>>🔑 Administrador</option>
                </select>
                <?php if ($id_usuario === 1): ?>
                    <small class="text-muted">No se puede cambiar el rol del administrador principal</small>
                    <input type="hidden" name="rol" value="admin">
                <?php endif; ?>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
                <a href="users.php" class="btn btn-secondary flex-fill">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
        </form>
    </div>
</body>
</html>
