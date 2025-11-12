<?php

session_start();
include('Conexion.php');

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario']) && !isset($_SESSION['Usuario'])) {
    header('Location: Index.php');
    exit();
}

// Migrar de Usuario (mayúscula) a usuario (minúscula) si es necesario
if (isset($_SESSION['Usuario']) && !isset($_SESSION['usuario'])) {
    $_SESSION['usuario'] = $_SESSION['Usuario'];
    $_SESSION['nombre_completo'] = $_SESSION['Nombre_Completo'] ?? '';
    unset($_SESSION['Usuario']);
    unset($_SESSION['Nombre_Completo']);
}

$productosEjemplo = [];
$result = mysqli_query($conexion, "SELECT p.codigo, p.nombre, p.precio, COALESCE(s.cantidad, 0) as stock 
                                         FROM productos p 
                                         LEFT JOIN stock s ON s.codigo = p.codigo 
                                         ORDER BY p.codigo ASC");
if ($result) {
  while ($row = mysqli_fetch_assoc($result)) {
    $productosEjemplo[] = $row;
  }
}
mysqli_close($conexion);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="css/style.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3"
    crossorigin="anonymous" referrerpolicy="no-referrer" />
  <title>Punto de Venta</title>

  <script src="https://kit.fontawesome.com/4b8b6e1e6a.js" crossorigin="anonymous"></script>
</head>

<body>
  <header>
    <div style="display: flex; justify-content: space-between; align-items: center;">
      <h1 style="font-size:2.5em; letter-spacing:2px; text-align:ce">VentaFlex</h1>
      <div>
        <a href="Opciones.php" class="btn btn-secondary" style="margin-right: 10px;"><i class="fas fa-cog"></i> Opciones</a>
      </div>
    </div>
    <div style="margin-top:10px; font-size:1.1em; color:#f1f1f1; text-align:left">
      ¡Bienvenido, <strong><?php echo htmlspecialchars($_SESSION['usuario']); ?></strong>!
    </div>
  </header>

  <main>
    <section class="productos">
      <h2><i class="fas fa-barcode"></i> Escanear o Seleccionar Producto</h2>
      <div style="display:flex; flex-direction:column; gap:10px;">
        <input type="text" id="codigoProducto" placeholder="Escanea o ingresa código" autofocus>
        <select id="selectProducto">
          <option value="">-- Selecciona un producto --</option>
        </select>
        <button id="agregarProducto"><i class="fas fa-plus"></i> Agregar</button>
      </div>
    </section>

    <section class="carrito">
      <h2><i class="fas fa-shopping-cart"></i> Carrito</h2>
      <table>
        <thead>
          <tr>
            <th>Producto</th>
            <th>Cant.</th>
            <th>Precio</th>
            <th>Total</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody id="lista-carrito">
          <!-- Aquí van los productos -->
        </tbody>
      </table>
      <div class="total">
        <span style="font-weight:bold; font-size:1.2em;">Total:</span>
        <span style="font-size:1.2em; color:#64b5f6;">$<span id="total">0.00</span></span>
        <button class="btn-pagar" id="btnPagar"><i class="fas fa-credit-card"></i> Pagar</button>
      </div>
    </section>
  </main>


  <div id="ticket">
    <h3>Ticket de Venta</h3>
    <div id="detalle-ticket"></div>
    <p><strong>Total: $<span id="ticket-total">0.00</span></strong></p>
    <p style="text-align:center">¡Gracias por su compra!</p>
  </div>

  <!-- MODAL DE PAGO -->
  <div id="modalPago" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 9999; align-items: center; justify-content: center;">
    <div style="background: linear-gradient(135deg, #1e1e2e 0%, #2a2a3f 100%); padding: 40px; border-radius: 20px; width: 90%; max-width: 500px; box-shadow: 0 10px 50px rgba(0,0,0,0.5); border: 2px solid #4dd0e1;">
      <h2 style="text-align: center; color: #4dd0e1; margin-bottom: 30px; font-size: 2em;">
        <i class="fas fa-cash-register"></i> Procesar Pago
      </h2>
      
      <div style="background: rgba(77, 208, 225, 0.1); padding: 20px; border-radius: 10px; margin-bottom: 25px; border: 1px solid #4dd0e1;">
        <div style="display: flex; justify-content: space-between; font-size: 1.5em; color: #fff;">
          <span style="font-weight: bold;">Total a Pagar:</span>
          <span style="color: #4dd0e1; font-weight: bold;">$<span id="modalTotal">0.00</span></span>
        </div>
      </div>
      
      <div style="margin-bottom: 25px;">
        <label for="modalMontoPagado" style="display: block; font-weight: bold; margin-bottom: 10px; color: #81d4fa; font-size: 1.1em;">
          <i class="fas fa-money-bill-wave"></i> Monto Recibido:
        </label>
        <input type="number" id="modalMontoPagado" placeholder="Ingrese el monto" step="0.01" min="0" autofocus
               style="width: 100%; padding: 15px; font-size: 1.3em; border: 2px solid #4dd0e1; border-radius: 10px; background: #1e1e2e; color: #fff; text-align: center;">
      </div>
      
      <div id="modalCambioDisplay" style="display: none; padding: 25px; background: linear-gradient(135deg, #4caf50 0%, #2e7d32 100%); color: white; border-radius: 15px; margin-bottom: 25px; text-align: center; box-shadow: 0 5px 20px rgba(76, 175, 80, 0.4);">
        <div style="font-size: 1em; margin-bottom: 10px; opacity: 0.9;">Cambio a Entregar:</div>
        <div style="font-size: 3em; font-weight: bold; text-shadow: 2px 2px 4px rgba(0,0,0,0.3);">
          $<span id="modalCambioMonto">0.00</span>
        </div>
      </div>
      
      <div id="modalErrorDisplay" style="display: none; padding: 15px; background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%); color: white; border-radius: 10px; margin-bottom: 20px; text-align: center;">
        <i class="fas fa-exclamation-triangle"></i> <span id="modalErrorTexto">Monto insuficiente</span>
      </div>
      
      <div style="display: flex; gap: 15px;">
        <button id="btnConfirmarPago" style="flex: 1; padding: 15px; background: linear-gradient(135deg, #4caf50 0%, #2e7d32 100%); color: white; border: none; border-radius: 10px; font-size: 1.1em; font-weight: bold; cursor: pointer; box-shadow: 0 4px 15px rgba(76, 175, 80, 0.4);">
          <i class="fas fa-check-circle"></i> Confirmar Pago
        </button>
        <button id="btnCancelarPago" style="flex: 1; padding: 15px; background: linear-gradient(135deg, #666 0%, #444 100%); color: white; border: none; border-radius: 10px; font-size: 1.1em; font-weight: bold; cursor: pointer;">
          <i class="fas fa-times-circle"></i> Cancelar
        </button>
      </div>
    </div>
  </div>

</body>
<script>
  // Productos desde la base de datos
  const productosEjemplo = <?php echo json_encode($productosEjemplo, JSON_UNESCAPED_UNICODE); ?>;

  // Llenar el select con los productos
  const selectProducto = document.getElementById('selectProducto');
  productosEjemplo.forEach(p => {
    const option = document.createElement('option');
    option.value = p.codigo;
    option.textContent = `${p.nombre} ($${parseFloat(p.precio).toFixed(2)})`;
    option.dataset.stock = p.stock;
    selectProducto.appendChild(option);
  });

  // Al seleccionar un producto, poner el código en el input y agregar al carrito automáticamente
  selectProducto.addEventListener('change', function() {
    const codigoInput = document.getElementById('codigoProducto');
    codigoInput.value = this.value;
    if (this.value) {
      // Agregar al carrito automáticamente
      const producto = buscarProducto(this.value);
      if (producto) {
        const existente = carrito.find(item => item.codigo === producto.codigo);
        if (existente) {
          existente.cantidad += 1;
        } else {
          carrito.push({
            ...producto,
            cantidad: 1
          });
        }
        actualizarCarrito();
        codigoInput.value = '';
        this.value = '';
      }
    }
  });


  let carrito = [];

  function buscarProducto(codigo) {
    return productosEjemplo.find(p => p.codigo === codigo);
  }

  function actualizarCarrito() {
    const tbody = document.getElementById('lista-carrito');
    tbody.innerHTML = '';
    let total = 0;
    if (carrito.length === 0) {
      const tr = document.createElement('tr');
      tr.innerHTML = `<td colspan="4" style="color:#888; text-align:center;">No hay productos en el carrito</td>`;
      tbody.appendChild(tr);
    } else {
      carrito.forEach(item => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
        <td>${item.nombre}</td>
        <td>${item.cantidad}</td>
        <td>$${parseFloat(item.precio).toFixed(2)}</td>
        <td>$${(parseFloat(item.precio) * item.cantidad).toFixed(2)}</td>
        <td>
          <button class="btn btn-danger btn-sm" onclick="eliminarDelCarrito('${item.codigo}')">
            <i class="fas fa-trash"></i>
          </button>
        </td>
      `;
        tbody.appendChild(tr);
        total += parseFloat(item.precio) * item.cantidad;
      });
    }
    document.getElementById('total').textContent = total.toFixed(2);
  }

  document.getElementById('agregarProducto').addEventListener('click', function() {
    const codigo = document.getElementById('codigoProducto').value.trim();
    if (!codigo) return;
    const producto = buscarProducto(codigo);
    if (producto) {
      const stockDisponible = parseInt(producto.stock);
      const existente = carrito.find(item => item.codigo === producto.codigo);
      
      if (existente) {
        existente.cantidad += 1;
      } else {
        carrito.push({
          ...producto,
          cantidad: 1
        });
      }
      
      // Mostrar una notificación si el stock es bajo o insuficiente
      const cantidadActual = existente ? existente.cantidad : 1;
      if (cantidadActual > stockDisponible) {
        Swal.fire({
          icon: 'info',
          title: 'Stock insuficiente',
          text: `Stock actual: ${stockDisponible}. La venta generará stock negativo.`,
          toast: true,
          position: 'top-end',
          showConfirmButton: false,
          timer: 3000
        });
      }
      
      actualizarCarrito();
      document.getElementById('codigoProducto').value = '';
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: 'Artículo no encontrado'
      });
    }
  });

  document.getElementById('codigoProducto').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
      document.getElementById('agregarProducto').click();
      e.preventDefault();
    }
  });

  function eliminarDelCarrito(codigo) {
    const index = carrito.findIndex(item => item.codigo === codigo);
    if (index !== -1) {
      carrito.splice(index, 1);
      actualizarCarrito();
      Swal.fire({
        title: '¡Eliminado!',
        text: 'El artículo ha sido eliminado del carrito',
        icon: 'success',
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 1000
      });
    }
  }

  // Abrir modal de pago
  document.getElementById('btnPagar').addEventListener('click', function() {
    if (carrito.length === 0) {
      Swal.fire({
        icon: 'warning',
        title: 'Carrito vacío',
        text: 'Agrega productos al carrito antes de pagar'
      });
      return;
    }
    
    let total = carrito.reduce((sum, item) => sum + item.precio * item.cantidad, 0);
    document.getElementById('modalTotal').textContent = total.toFixed(2);
    document.getElementById('modalMontoPagado').value = '';
    document.getElementById('modalCambioDisplay').style.display = 'none';
    document.getElementById('modalErrorDisplay').style.display = 'none';
    document.getElementById('modalPago').style.display = 'flex';
    document.getElementById('modalMontoPagado').focus();
  });

  // Cerrar modal con botón cancelar
  document.getElementById('btnCancelarPago').addEventListener('click', function() {
    document.getElementById('modalPago').style.display = 'none';
  });

  // Cerrar modal al hacer clic fuera de él
  document.getElementById('modalPago').addEventListener('click', function(e) {
    if (e.target === this) {
      this.style.display = 'none';
    }
  });

  // Calcular cambio en tiempo real en el modal
  document.getElementById('modalMontoPagado').addEventListener('input', function() {
    const total = parseFloat(document.getElementById('modalTotal').textContent) || 0;
    const montoPagado = parseFloat(this.value) || 0;
    const cambioDisplay = document.getElementById('modalCambioDisplay');
    const errorDisplay = document.getElementById('modalErrorDisplay');
    const cambioMonto = document.getElementById('modalCambioMonto');
    
    if (montoPagado > 0) {
      if (montoPagado >= total) {
        const cambio = montoPagado - total;
        cambioMonto.textContent = cambio.toFixed(2);
        cambioDisplay.style.display = 'block';
        errorDisplay.style.display = 'none';
      } else {
        cambioDisplay.style.display = 'none';
        errorDisplay.style.display = 'block';
        const faltante = total - montoPagado;
        document.getElementById('modalErrorTexto').textContent = `Faltan $${faltante.toFixed(2)}`;
      }
    } else {
      cambioDisplay.style.display = 'none';
      errorDisplay.style.display = 'none';
    }
  });

  // Permitir confirmar con Enter en el input del modal
  document.getElementById('modalMontoPagado').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
      document.getElementById('btnConfirmarPago').click();
      e.preventDefault();
    }
  });

  // Confirmar pago desde el modal
  document.getElementById('btnConfirmarPago').addEventListener('click', function() {
    const total = parseFloat(document.getElementById('modalTotal').textContent) || 0;
    const montoPagado = parseFloat(document.getElementById('modalMontoPagado').value) || 0;
    
    if (montoPagado < total) {
      Swal.fire({
        icon: 'error',
        title: 'Monto insuficiente',
        text: `El monto recibido ($${montoPagado.toFixed(2)}) es menor que el total ($${total.toFixed(2)})`
      });
      return;
    }
    
    const cambio = montoPagado - total;
    
    // Cerrar modal
    document.getElementById('modalPago').style.display = 'none';
    
    // Enviar carrito al servidor para procesar la venta y descontar stock
    const payload = { items: carrito };

    fetch('ProcesarVenta.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        // Mostrar ticket con detalles de la venta
        let detalle = '';
        carrito.forEach(item => {
          detalle += `${item.nombre} x${item.cantidad} - $${(item.precio * item.cantidad).toFixed(2)}<br>`;
        });
        document.getElementById('detalle-ticket').innerHTML = detalle;
        document.getElementById('ticket-total').textContent = total.toFixed(2);
        document.getElementById('ticket').style.display = 'block';
        
        // Mostrar mensaje de éxito con el cambio
        Swal.fire({
          icon: 'success',
          title: '¡Venta procesada!',
          html: `
            <p><strong>Total:</strong> $${total.toFixed(2)}</p>
            <p><strong>Monto recibido:</strong> $${montoPagado.toFixed(2)}</p>
            <p><strong>Cambio:</strong> $${cambio.toFixed(2)}</p>
          `,
          confirmButtonText: 'Aceptar'
        });
        
        // Vaciar carrito local
        carrito = [];
        actualizarCarrito();
      } else {
        // Mostrar errores detallados si los hay
        let msg = 'No se pudo procesar la venta:\n' + (data.message || 'Error desconocido');
        if (data.errors && Array.isArray(data.errors)) {
          data.errors.forEach(e => {
            msg += '\n- ' + e;
          });
        }
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: msg
        });
      }
    })
    .catch(err => {
      console.error(err);
      Swal.fire({
        icon: 'error',
        title: 'Error de red',
        text: 'No se pudo conectar con el servidor'
      });
    });
  });

  actualizarCarrito();
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</body>

</html>