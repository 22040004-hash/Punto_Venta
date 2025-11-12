<?php
session_start();
include("Conexion.php");

if (isset($_POST['usuario']) && isset($_POST['Contraseña'])) {

    function validar($data)
    {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }

    $usuario = validar($_POST['usuario']);
    $Contraseña = validar($_POST['Contraseña']);

    if (empty($usuario)) {
        header("Location: Index.php?error=El usuario es requerido");
        exit();
    } elseif (empty($Contraseña)) {
        header("Location: Index.php?error=La contraseña es requerida");
        exit();
    } else {
        // 🔐 Encriptamos la contraseña con md5
        $Contraseña = md5($Contraseña);

        // DEBUG: Mostrar información
        error_log("Usuario ingresado: $usuario");
        error_log("Contraseña MD5: $Contraseña");

        // Consulta SQL (usando nombres de columnas en minúsculas)
        $sql = "SELECT * FROM usuarios WHERE usuario='$usuario' AND contraseña='$Contraseña'";
        error_log("SQL: $sql");
        $resultado = mysqli_query($conexion, $sql);

        // Verificar si hubo error en la consulta
        if (!$resultado) {
            header("Location: Index.php?error=Error en la consulta: " . mysqli_error($conexion));
            exit();
        }

        if (mysqli_num_rows($resultado) === 1) {
            $row = mysqli_fetch_assoc($resultado);

            // Si encontramos el usuario, iniciamos sesión directamente
            $_SESSION['usuario'] = $row['usuario'];
            $_SESSION['nombre_completo'] = $row['nombre_completo'];
            $_SESSION['id_usuario'] = $row['id_usuario'];

            header("Location: Home.php");
            exit();
        } else {
            header("Location: Index.php?error=Usuario o contraseña incorrectos");
            exit();
        }
    }
} else {
    header("Location: Index.php");
    exit();
}
?>
