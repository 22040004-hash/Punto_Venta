<?php
$host = "localhost";
$usuario = "root";
$pass = "";
$bd = "puntoventa";

$conexion = mysqli_connect($host, $usuario, $pass, $bd);

// Verificar conexión
if (!$conexion) {
    die(" Error en la conexión con la base de datos: " . mysqli_connect_error());
} else {
    // echo "✅ Conexión exitosa a la base de datos."; // puedes descomentar esto para probar
}
?>
