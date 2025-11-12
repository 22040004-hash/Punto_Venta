<?php
session_start();
include('Conexion.php');

// Traemos items del stock desde la base de datos con JOIN a productos para obtener nombre y precio
$stock = [];
$result = mysqli_query($conexion, "SELECT s.id, s.codigo, p.nombre, s.cantidad, p.precio 
                                    FROM stock s 
                                    LEFT JOIN productos p ON s.codigo = p.codigo 
                                    ORDER BY s.id ASC");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $stock[] = $row;
    }
}
mysqli_close($conexion);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/Recibir.css">
    <title>Recibir Productos</title>
</head>

<body>
    <div class="container">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <h1>📦 Stock Recibido</h1>
            <div>
                <a href="AgregarProducto.php" class="btn" style="padding:8px 12px; background:#007bff; color:#fff; text-decoration:none; border-radius:4px; margin-right:8px;">Agregar Producto</a>
                <a href="Opciones.php" class="btn" style="padding:8px 12px; background:#6c757d; color:#fff; text-decoration:none; border-radius:4px;">Regresar</a>
            </div>
        </div>
        <div style="display:flex; gap:10px; margin:12px 0; align-items:center;">
            <input type="text" id="codigoProducto" placeholder="Escanea o ingresa código" style="padding:8px; width:220px;">
            <input type="number" id="cantidadRecibir" placeholder="Cantidad a recibir" min="1" style="padding:8px; width:160px;">
            <button id="agregarRecibo" style="padding:8px 12px;">Agregar</button>
        </div>

        <div id="recibir-message" style="margin-bottom:12px; color:#333;"></div>

        <table>
            <thead>
                <tr>
                    <th>Id</th>
                    <th>Codigo</th>
                    <th>Producto</th>
                    <th>Cantidad (recibida)</th>
                    <th>Precio</th>
                </tr>
            </thead>
            <tbody id="lista-productos">
                <!-- Las filas se generarán con JS -->
            </tbody>
        </table>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Traemos los items de stock desde PHP a JS

        const stock = <?php echo json_encode($stock); ?>;
        const tbody = document.getElementById('lista-productos');

        function buscarProducto(codigo) {
            return stock.find(p => String(p.codigo) === String(codigo));
        }

        function agregarRecibo(codigo, cantidadRecibida) {
            const producto = buscarProducto(codigo);
            if (!producto) {
                Swal.fire({
                    icon: "error",
                    title: "Articulo no encontrado",
                });
                return;
            }

            // Enviar POST para actualizar stock en el servidor
            fetch('RecibirGuardar.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `codigo=${encodeURIComponent(codigo)}&cantidad=${encodeURIComponent(cantidadRecibida)}`
                })
                .then(res => res.json())
                .then(data => {
                    const msg = document.getElementById('recibir-message');
                    if (!data.success) {
                        msg.style.color = 'red';
                        msg.innerHTML = '<strong>Error:</strong> ' + (data.message || 'Error desconocido');
                        if (data.sample) {
                            msg.innerHTML += '<br><em>Ejemplos de stock (primeras filas):</em><pre>' + JSON.stringify(data.sample, null, 2) + '</pre>';
                        }
                        return;
                    }
                    // Mostrar fila con la nueva cantidad
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                    <td>${producto.id}</td>
                    <td>${producto.codigo}</td>
                    <td>${producto.nombre}</td>
                    <td>${data.nueva_cantidad}</td>
                    <td>$${parseFloat(producto.precio).toFixed(2)}</td>
                `;
                    tbody.appendChild(tr);
                    msg.style.color = 'green';
                    msg.textContent = data.message + ' - Nueva cantidad: ' + data.nueva_cantidad;
                })
                .catch(err => {
                    console.error(err);
                    alert('Error de red al intentar actualizar el stock');
                });
        }

        document.getElementById('agregarRecibo').addEventListener('click', function() {
            const codigo = document.getElementById('codigoProducto').value.trim();
            const cantidad = parseInt(document.getElementById('cantidadRecibir').value, 10) || 0;
            if (!codigo) {
                Swal.fire("Ingrese o escanee el código del producto");
            }
            if (cantidad <= 0) {
                Swal.fire("Ingrese una cantidad válida");
                return;
            }
            agregarRecibo(codigo, cantidad);
            // limpiar inputs
            document.getElementById('codigoProducto').value = '';
            document.getElementById('cantidadRecibir').value = '';
            document.getElementById('codigoProducto').focus();
        });

        // Permitir Enter en el campo de código para agregar
        document.getElementById('codigoProducto').addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('agregarRecibo').click();
            }
        });

        // Renderizar productos iniciales en la tabla
        function renderizarStock() {
            tbody.innerHTML = '';
            stock.forEach(producto => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${producto.id}</td>
                    <td>${producto.codigo}</td>
                    <td>${producto.nombre || 'Sin nombre'}</td>
                    <td>${producto.cantidad}</td>
                    <td>$${producto.precio ? parseFloat(producto.precio).toFixed(2) : '0.00'}</td>
                `;
                tbody.appendChild(tr);
            });
        }

        // Cargar stock inicial al cargar la página
        renderizarStock();
    </script>

</body>

</html>