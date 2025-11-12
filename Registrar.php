<?php
session_start();
include('Conexion.php');

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario'])) {
    header('Location: Index.php');
    exit();
}

// Verificar si el usuario tiene rol de administrador
$usuario_actual = $_SESSION['usuario'];
$query_rol = mysqli_query($conexion, "SELECT rol FROM usuarios WHERE usuario = '$usuario_actual'");
$rol_usuario = 'empleado';

if ($query_rol && mysqli_num_rows($query_rol) > 0) {
    $row_rol = mysqli_fetch_assoc($query_rol);
    $rol_usuario = $row_rol['rol'] ?? 'empleado';
}

// Si no es admin, redirigir
if ($rol_usuario !== 'admin') {
    header('Location: users.php');
    exit();
}

function validar($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $usuario = validar($_POST['usuario'] ?? $_POST['username'] ?? '');
    $nombre_completo = validar($_POST['nombre_completo'] ?? $_POST['Nombre Completo'] ?? '');
    $password = $_POST['password'] ?? '';
    $correo = validar($_POST['correo'] ?? $_POST['email'] ?? '');

    if (empty($usuario) || empty($nombre_completo) || empty($password) || empty($correo)) {
        $error = 'Todos los campos son obligatorios.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo no tiene un formato válido.';
    } else {
        // comprobar si usuario o correo ya existen
        $check = mysqli_prepare($conexion, "SELECT id_usuario FROM usuarios WHERE usuario = ? OR correo = ? LIMIT 1");
        if (!$check) {
            $error = 'Error en la consulta: ' . mysqli_error($conexion);
        } else {
            mysqli_stmt_bind_param($check, 'ss', $usuario, $correo);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);
            if (mysqli_stmt_num_rows($check) > 0) {
                $error = 'El usuario o correo ya están registrados.';
                mysqli_stmt_close($check);
            } else {
                mysqli_stmt_close($check);
                // insertar usuario
                $pass_md5 = md5($password);
                $insert = mysqli_prepare($conexion, "INSERT INTO usuarios (usuario, contraseña, nombre_completo, correo) VALUES (?, ?, ?, ?)");
                if (!$insert) {
                    $error = 'Error en la preparación del INSERT: ' . mysqli_error($conexion);
                } else {
                    mysqli_stmt_bind_param($insert, 'ssss', $usuario, $pass_md5, $nombre_completo, $correo);
                    if (mysqli_stmt_execute($insert)) {
                        $success = 'Usuario registrado correctamente.';
                        mysqli_stmt_close($insert);
                    } else {
                        $error = 'Error al ejecutar INSERT: ' . mysqli_stmt_error($insert) . ' - ' . mysqli_error($conexion);
                        mysqli_stmt_close($insert);
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/Registro.css">
    <title>Registro</title>
</head>
<body>

    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
        <h2>Crear cuenta</h2>
        <p>Inicia tu registro</p>

        <div style="background: #e3f2fd; padding: 10px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #1976d2;">
            <strong>👤 Administrador:</strong> <?php echo htmlspecialchars($_SESSION['nombre_completo'] ?? $_SESSION['usuario']); ?>
        </div>

        <?php if (!empty($error)): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <p class="success"><?php echo htmlspecialchars($success); ?></p>
        <?php endif; ?>

        <div class="input-wrapper">
            <input type="text" name="usuario" placeholder="Nombre Usuario" value="<?php echo isset($usuario) ? htmlspecialchars($usuario) : ''; ?>">
        </div>

        <div class="input-wrapper">
            <input type="text" name="nombre_completo" placeholder="Nombre Completo" value="<?php echo isset($nombre_completo) ? htmlspecialchars($nombre_completo) : ''; ?>">
        </div>

        <div class="input-wrapper">
            <input type="password" name="password" placeholder="Contraseña">
        </div>

        <div class="input-wrapper">
            <input type="email" name="correo" placeholder="Correo Electrónico" value="<?php echo isset($correo) ? htmlspecialchars($correo) : ''; ?>">
        </div>

        <div style="display:flex; gap:10px;">
            <input class="btn" type="submit" name="register" value="Registrar">
            <a class="btn btn-secondary" href="users.php">Regresar</a>
        </div>

    </form>

</body>
</html>