<?php
session_start();
include('Conexion.php');

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario'])) {
    header('Location: Index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Opciones del Sistema - VentaFlex</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/Opciones.css">
</head>

<body>
    <div class="container py-5">
        <div class="card shadow-lg">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="mb-0"><i class="fas fa-cog"></i> Opciones del Sistema</h1>
                </div>

                <!-- Primera Fila -->
                <div class="row g-4 mb-4">
                    <!-- Opción 1: Ventas -->
                    <div class="col-md-4">
                        <div class="card h-100 option-card">
                            <div class="card-body text-center">
                                <div class="option-icon">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                                <h3 class="card-title">Punto de Venta</h3>
                                <p class="card-text">Realizar ventas</p>
                                <a href="Home.php" class="btn btn-primary w-100">
                                    <i class="fas fa-cash-register"></i> Ir a Ventas
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Opción 2: Agregar Producto -->
                    <div class="col-md-4">
                        <div class="card h-100 option-card">
                            <div class="card-body text-center">
                                <div class="option-icon">
                                    <i class="fas fa-plus-circle"></i>
                                </div>
                                <h3 class="card-title">Agregar Producto</h3>
                                <p class="card-text">Añadir nuevos productos</p>
                                <a href="AgregarProducto.php" class="btn btn-primary w-100">
                                    <i class="fas fa-box"></i> Agregar Producto
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Opción 3: Recibir -->
                    <div class="col-md-4">
                        <div class="card h-100 option-card">
                            <div class="card-body text-center">
                                <div class="option-icon">
                                    <i class="fas fa-truck-loading"></i>
                                </div>
                                <h3 class="card-title">Recibir Productos</h3>
                                <p class="card-text">Gestionar entradas</p>
                                <a href="Recibir.php" class="btn btn-primary w-100">
                                    <i class="fas fa-boxes"></i> Recibir Stock
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Segunda Fila -->
                <div class="row g-4">
                    <!-- Opción 4: Usuarios -->
                    <div class="col-md-4">
                        <a href="users.php" style="text-decoration: none; color: inherit;">
                            <div class="card h-100 option-card" style="border: 3px solid #6c63ff; box-shadow: 0 0 15px rgba(108, 99, 255, 0.3); cursor: pointer;">
                                <div class="card-body text-center">
                                    <div class="option-icon" style="color: #6c63ff; font-size: 3rem;">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <h3 class="card-title" style="color: #6c63ff; font-weight: bold;">👥 USUARIOS</h3>
                                    <p class="card-text">Administrar usuarios del sistema</p>
                                    <div class="btn btn-primary w-100" style="background-color: #6c63ff; border-color: #6c63ff;">
                                        <i class="fas fa-user-cog"></i> Gestionar Usuarios
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- Opción 5: Reportes -->
                    <div class="col-md-4">
                        <div class="card h-100 option-card">
                            <div class="card-body text-center">
                                <div class="option-icon">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                                <h3 class="card-title">Reportes</h3>
                                <p class="card-text">Ver reportes y estadísticas</p>
                                <a href="Reporte.php" class="btn btn-primary w-100">
                                    <i class="fas fa-file-alt"></i> Ver Reportes
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Opción 6: Configuración (placeholder) -->
                    <div class="col-md-4">
                        <div class="card h-100 option-card">
                            <div class="card-body text-center">
                                <div class="option-icon">
                                    <i class="fas fa-cogs"></i>
                                </div>
                                <h3 class="card-title">Configuración</h3>
                                <p class="card-text">Ajustes del sistema</p>
                                <a href="Configuracion.php" class="btn btn-secondary w-100">
                                    <i class="fas fa-wrench"></i> Configurar
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-end mt-4">
                    <a href="CerrarSesion.php" class="btn btn-danger">
                        <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>

</html>