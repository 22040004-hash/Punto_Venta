<?php
include('Conexion.php');

// Verificar si la columna 'rol' ya existe
$checkColumn = mysqli_query($conexion, "SHOW COLUMNS FROM usuarios LIKE 'rol'");

if (mysqli_num_rows($checkColumn) == 0) {
    // Agregar columna 'rol' si no existe
    $alterTable = "ALTER TABLE usuarios ADD COLUMN rol VARCHAR(20) DEFAULT 'empleado' AFTER correo";
    
    if (mysqli_query($conexion, $alterTable)) {
        echo "✅ Columna 'rol' agregada exitosamente.<br>";
        
        // Actualizar el primer usuario como administrador
        $updateAdmin = "UPDATE usuarios SET rol = 'admin' WHERE id_usuario = 1 LIMIT 1";
        
        if (mysqli_query($conexion, $updateAdmin)) {
            echo "✅ Primer usuario configurado como administrador.<br>";
        } else {
            echo "❌ Error al configurar administrador: " . mysqli_error($conexion) . "<br>";
        }
        
    } else {
        echo "❌ Error al agregar columna: " . mysqli_error($conexion) . "<br>";
    }
} else {
    echo "ℹ️ La columna 'rol' ya existe en la tabla usuarios.<br>";
}

// Mostrar usuarios actuales con sus roles
echo "<br><h3>Usuarios en el sistema:</h3>";
$result = mysqli_query($conexion, "SELECT id_usuario, usuario, nombre_completo, rol FROM usuarios");

if ($result) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>Usuario</th><th>Nombre</th><th>Rol</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id_usuario'] . "</td>";
        echo "<td>" . $row['usuario'] . "</td>";
        echo "<td>" . $row['nombre_completo'] . "</td>";
        echo "<td><strong>" . $row['rol'] . "</strong></td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "❌ Error al listar usuarios: " . mysqli_error($conexion);
}

mysqli_close($conexion);

echo "<br><br><a href='users.php'>← Ir a Lista de Usuarios</a>";
?>
