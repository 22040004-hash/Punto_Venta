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
$rol_usuario = 'empleado'; // Por defecto

if ($query_rol && mysqli_num_rows($query_rol) > 0) {
    $row_rol = mysqli_fetch_assoc($query_rol);
    $rol_usuario = $row_rol['rol'] ?? 'empleado';
}

$es_admin = ($rol_usuario === 'admin');

$usuarios = [];
$result = mysqli_query($conexion, "SELECT * FROM usuarios ORDER BY id_usuario ASC");
if ($result) {
  while ($row = mysqli_fetch_assoc($result)) {
    $usuarios[] = $row;
  }
}
mysqli_close($conexion);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Usuarios</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/Users.css">
</head>

<body>

  <main class="container mt-5">
    <div class="card shadow-lg p-4">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0"><i class="fas fa-users"></i> Lista de Usuarios</h2>
        <?php if ($es_admin): ?>
          <a href="Registrar.php" class="btn btn-primary"><i class="fas fa-user-plus"></i> Agregar Usuario</a>
        <?php else: ?>
          <span class="badge bg-warning text-dark"><i class="fas fa-eye"></i> Solo Lectura</span>
        <?php endif; ?>
      </div>

      <?php if (!$es_admin): ?>
        <div class="alert alert-warning" role="alert">
          <i class="fas fa-info-circle"></i> <strong>Aviso:</strong> Solo el administrador puede agregar, editar o eliminar usuarios.
        </div>
      <?php endif; ?>

      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table-header">
            <tr>
              <th>ID</th>
              <th>Usuario</th>
              <th>Nombre Completo</th>
              <th>Correo</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody id="lista-carrito">
            <!-- Aquí van los usuarios -->
          </tbody>
        </table>
      </div>

      <div class="text-center mt-4">
        <a href="Opciones.php" class="btn btn-logout">
          <i class="fas fa-sign-out-alt"></i> Regresar a Punto de Venta
        </a>
      </div>
    </div>
  </main>
  
  <script>
    const usuarios = <?php echo json_encode($usuarios); ?>;
    const esAdmin = <?php echo json_encode($es_admin); ?>;
    const tbody = document.getElementById('lista-carrito');

    // Función para eliminar usuario
    function eliminarUsuario(id, nombre) {
      if (!confirm(`¿Estás seguro de eliminar al usuario "${nombre}"?\n\nEsta acción no se puede deshacer.`)) {
        return;
      }

      const formData = new FormData();
      formData.append('id_usuario', id);

      fetch('EliminarUsuario.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          alert('✅ ' + data.message);
          location.reload(); // Recargar la página
        } else {
          alert('❌ ' + data.message);
        }
      })
      .catch(error => {
        alert('❌ Error al eliminar usuario: ' + error);
      });
    }

    // Función para editar usuario
    function editarUsuario(id) {
      window.location.href = `EditarUsuario.php?id=${id}`;
    }

    if (usuarios.length === 0) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center">No hay usuarios registrados</td></tr>';
    } else {
      usuarios.forEach(usuario => {
        const tr = document.createElement('tr');
        
        let accionesHtml = '';
        if (esAdmin) {
          accionesHtml = `
            <button class="btn btn-sm btn-info" onclick="editarUsuario(${usuario.id_usuario})" title="Editar">
              <i class="fas fa-edit"></i>
            </button>
            <button class="btn btn-sm btn-danger" onclick="eliminarUsuario(${usuario.id_usuario}, '${usuario.usuario.replace(/'/g, "\\'")}')" title="Eliminar">
              <i class="fas fa-trash"></i>
            </button>
          `;
        } else {
          accionesHtml = '<span class="text-muted"><i class="fas fa-lock"></i> Sin permisos</span>';
        }
        
        tr.innerHTML = `
          <td>${usuario.id_usuario}</td>
          <td><strong>${usuario.usuario}</strong></td>
          <td>${usuario.nombre_completo}</td>
          <td>${usuario.correo}</td>
          <td>${accionesHtml}</td>
        `;
        tbody.appendChild(tr);
      });
    }
    </script>
</body>
</html>
