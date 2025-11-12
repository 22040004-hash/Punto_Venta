<?php
include('Conexion.php');

// Verificar si la columna 'rol' existe
$check = mysqli_query($conexion, "SHOW COLUMNS FROM usuarios LIKE 'rol'");

if (mysqli_num_rows($check) > 0) {
    echo "✅ La columna 'rol' YA EXISTE en la tabla usuarios\n\n";
    
    // Mostrar usuarios con sus roles
    $result = mysqli_query($conexion, "SELECT id_usuario, usuario, nombre_completo, rol FROM usuarios ORDER BY id_usuario ASC");
    
    echo " USUARIOS Y SUS ROLES:\n";
    echo "========================\n";
    while ($row = mysqli_fetch_assoc($result)) {
        $badge = ($row['rol'] === 'admin') ? '🔑 ADMIN' : '👤 EMPLEADO';
        echo "ID: " . $row['id_usuario'] . " | Usuario: " . $row['usuario'] . " | Rol: " . $badge . "\n";
    }
    
} else {
    echo " La columna 'rol' NO EXISTE\n";
    echo "ℹ Ejecuta: http://localhost/Punto_Venta/agregar_rol_usuarios.php\n";
}

mysqli_close($conexion);
?>
