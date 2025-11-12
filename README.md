# 🛒 VentaFlex - Sistema de Punto de Venta

Sistema completo de punto de venta desarrollado en PHP y MySQL, diseñado para gestionar ventas, inventario, usuarios y generar reportes detallados.

## 📋 Tabla de Contenidos

- [Características](#características)
- [Requisitos del Sistema](#requisitos-del-sistema)
- [Instalación](#instalación)
- [Estructura de la Base de Datos](#estructura-de-la-base-de-datos)
- [Módulos del Sistema](#módulos-del-sistema)
- [Roles de Usuario](#roles-de-usuario)
- [Uso del Sistema](#uso-del-sistema)
- [Estructura del Proyecto](#estructura-del-proyecto)
- [Tecnologías Utilizadas](#tecnologías-utilizadas)

---

## ✨ Características

### 🎯 Funcionalidades Principales

- **Punto de Venta Interactivo**: Interfaz intuitiva para procesar ventas en tiempo real
- **Gestión de Inventario**: Control completo de productos y stock
- **Sistema de Usuarios**: Autenticación y gestión de usuarios con roles (Admin/Empleado)
- **Reportes Detallados**: Generación de reportes de ventas, entradas y salidas
- **Gestión de Stock**: Recepción y control de productos
- **Sistema de Roles**: Permisos diferenciados para administradores y empleados

### 🔐 Seguridad

- Autenticación de sesiones
- Validación de formularios
- Protección contra inyección SQL (prepared statements)
- Control de acceso basado en roles

---

## 💻 Requisitos del Sistema

- **Servidor Web**: Apache (incluido en XAMPP)
- **PHP**: Versión 7.4 o superior
- **MySQL**: Versión 5.7 o superior
- **Navegador Web**: Chrome, Firefox, Edge (últimas versiones)

### Software Recomendado

- **XAMPP** (para desarrollo local)
  - Apache 2.4
  - PHP 7.4+
  - MySQL 5.7+
  - phpMyAdmin

---

## 🚀 Instalación

### Paso 1: Clonar o Descargar el Proyecto

```bash
# Clonar el repositorio en la carpeta htdocs de XAMPP
cd c:\xampp\htdocs
# Descargar o copiar la carpeta Punto_Venta
```

### Paso 2: Configurar la Base de Datos

1. Iniciar XAMPP y activar Apache y MySQL
2. Abrir phpMyAdmin: `http://localhost/phpmyadmin`
3. Crear una nueva base de datos llamada `puntoventa`

```sql
CREATE DATABASE puntoventa CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
```

4. Crear las tablas necesarias:

```sql
USE puntoventa;

-- Tabla de usuarios
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(150) NOT NULL UNIQUE,
    nombre_completo VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    correo VARCHAR(255) NOT NULL UNIQUE,
    rol VARCHAR(20) DEFAULT 'empleado',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de productos
CREATE TABLE productos (
    codigo VARCHAR(100) PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    precio DECIMAL(10,2) NOT NULL
);

-- Tabla de stock
CREATE TABLE stock (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(100) NOT NULL,
    cantidad INT DEFAULT 0,
    FOREIGN KEY (codigo) REFERENCES productos(codigo)
);

-- Tabla de ventas
CREATE TABLE ventas (
    id_venta INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATETIME NOT NULL,
    usuario VARCHAR(150),
    total DECIMAL(10,2),
    estado VARCHAR(50) DEFAULT 'completada'
);

-- Tabla de detalles de venta
CREATE TABLE detalle_venta (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT,
    codigo VARCHAR(100),
    cantidad INT,
    precio DECIMAL(10,2),
    subtotal DECIMAL(10,2),
    FOREIGN KEY (venta_id) REFERENCES ventas(id_venta)
);

-- Tabla de entradas (recepción de productos)
CREATE TABLE entradas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATETIME NOT NULL,
    usuario VARCHAR(150),
    codigo VARCHAR(100),
    cantidad INT,
    nota TEXT
);

-- Tabla de salidas (ventas)
CREATE TABLE salidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATETIME NOT NULL,
    usuario VARCHAR(150),
    codigo VARCHAR(100),
    cantidad INT,
    venta_id INT NULL,
    nota TEXT
);
```

5. Insertar un usuario administrador inicial:

```sql
INSERT INTO usuarios (usuario, nombre_completo, password, correo, rol) 
VALUES ('admin', 'Administrador', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@ventaflex.com', 'admin');
-- Contraseña por defecto: "password" (deberás cambiarla después del primer login)
```

### Paso 3: Configurar la Conexión

El archivo `Conexion.php` ya está configurado con los valores por defecto de XAMPP:

```php
$host = "localhost";
$usuario = "root";
$pass = "";
$bd = "puntoventa";
```

Si tu configuración es diferente, modifica estos valores.

### Paso 4: Acceder al Sistema

Abrir el navegador y acceder a:
```
http://localhost/Punto_Venta/Index.php
```

**Credenciales iniciales:**
- Usuario: `admin`
- Contraseña: `password`

---

## 🗄️ Estructura de la Base de Datos

### Tablas Principales

| Tabla | Descripción |
|-------|-------------|
| `usuarios` | Almacena información de usuarios del sistema |
| `productos` | Catálogo de productos disponibles |
| `stock` | Inventario actual de productos |
| `ventas` | Registro de transacciones de venta |
| `detalle_venta` | Detalles de productos vendidos por transacción |
| `entradas` | Historial de recepción de productos |
| `salidas` | Historial de salidas de productos (ventas) |

---

## 📦 Módulos del Sistema

### 1. **Autenticación** 
- `Index.php` - Página de inicio de sesión
- `InicioSesion_nuevo.php` - Procesamiento de login
- `CerrarSesion.php` - Cierre de sesión

### 2. **Punto de Venta**
- `Home.php` - Interfaz principal de ventas
- `ProcesarVenta.php` - Procesamiento de transacciones de venta

### 3. **Gestión de Productos**
- `AgregarProducto.php` - Registro de nuevos productos
- `Recibir.php` - Recepción de stock (entradas)
- `RecibirGuardar.php` - Procesamiento de entradas

### 4. **Gestión de Usuarios** 👥
- `users.php` - Lista de usuarios
- `Registrar.php` - Registro de nuevos usuarios
- `EditarUsuario.php` - Modificación de usuarios
- `EliminarUsuario.php` - Eliminación de usuarios
- `agregar_rol_usuarios.php` - Asignación de roles
- `verificar_rol.php` - Verificación de permisos

### 5. **Reportes** 📊
- `Reporte.php` - Generación de reportes
- `GenerarReporte.php` - Procesamiento de reportes

### 6. **Panel de Control**
- `Opciones.php` - Menú principal del sistema

---

## 👥 Roles de Usuario

### Administrador (`admin`)
Permisos completos:
- ✅ Gestión de usuarios (crear, editar, eliminar)
- ✅ Gestión de productos
- ✅ Realizar ventas
- ✅ Recibir stock
- ✅ Generar reportes
- ✅ Acceso a todas las funcionalidades

### Empleado (`empleado`)
Permisos limitados:
- ✅ Realizar ventas
- ✅ Ver lista de usuarios
- ❌ Crear/editar/eliminar usuarios
- ✅ Consultar productos
- ✅ Generar reportes básicos

---

## 🎮 Uso del Sistema

### Realizar una Venta

1. Iniciar sesión en el sistema
2. Desde `Opciones.php`, seleccionar "Punto de Venta"
3. En `Home.php`:
   - Escanear o buscar productos
   - Agregar productos al carrito
   - Especificar cantidades
   - Revisar el total
   - Confirmar la venta
4. El sistema automáticamente:
   - Reduce el stock
   - Registra la venta
   - Genera el detalle de venta
   - Crea registros en `salidas`

### Recibir Stock

1. Ir a `Opciones.php` → "Recibir Stock"
2. En `Recibir.php`:
   - Escanear o ingresar código de producto
   - Especificar cantidad recibida
   - Confirmar entrada
3. El sistema actualiza:
   - Stock del producto
   - Tabla `entradas` con el registro

### Agregar Producto Nuevo

1. Ir a `Opciones.php` → "Agregar Producto"
2. Completar formulario:
   - Código del producto
   - Nombre
   - Precio
   - Cantidad inicial
3. El sistema crea:
   - Registro en `productos`
   - Registro en `stock`

### Generar Reportes

1. Ir a `Opciones.php` → "Reportes"
2. Seleccionar tipo de reporte:
   - **Entradas**: Productos recibidos
   - **Salidas**: Productos vendidos
   - **Ventas**: Transacciones completas
3. Especificar rango de fechas
4. Generar y exportar (PDF/Excel si está configurado)

---

## 📁 Estructura del Proyecto

```
Punto_Venta/
│
├── Index.php                    # Página de inicio/login
├── InicioSesion_nuevo.php      # Autenticación
├── CerrarSesion.php            # Cerrar sesión
├── Conexion.php                # Configuración de BD
│
├── Home.php                    # Punto de venta principal
├── ProcesarVenta.php          # Procesamiento de ventas
│
├── Opciones.php               # Menú principal
│
├── AgregarProducto.php        # Agregar productos
├── Recibir.php                # Recepción de stock
├── RecibirGuardar.php         # Guardar entradas
│
├── users.php                  # Lista de usuarios
├── Registrar.php              # Registro de usuarios
├── EditarUsuario.php          # Edición de usuarios
├── EliminarUsuario.php        # Eliminación de usuarios
├── agregar_rol_usuarios.php   # Gestión de roles
├── verificar_rol.php          # Verificación de permisos
│
├── Reporte.php                # Generación de reportes
├── GenerarReporte.php         # Procesamiento de reportes
│
└── Css/                       # Estilos
    ├── style.css              # Estilos del punto de venta
    ├── Login.css              # Estilos de login
    ├── Opciones.css           # Estilos del menú
    ├── Users.css              # Estilos de usuarios
    ├── AgregarProducto.css    # Estilos de productos
    ├── Recibir.css            # Estilos de recepción
    ├── Registro.css           # Estilos de registro
    └── reporte.css            # Estilos de reportes
```

---

## 🛠️ Tecnologías Utilizadas

### Frontend
- **HTML5**: Estructura de páginas
- **CSS3**: Estilos personalizados
- **JavaScript**: Interactividad y validaciones
- **Bootstrap 5.1.3**: Framework CSS responsivo
- **Font Awesome 6.4.0**: Iconos

### Backend
- **PHP 7.4+**: Lógica del servidor
- **MySQL**: Base de datos relacional
- **MySQLi**: Extensión para conexión a BD

### Herramientas de Desarrollo
- **XAMPP**: Servidor local de desarrollo
- **phpMyAdmin**: Gestión de base de datos

---

## 🔧 Configuración Avanzada

### Modificar Parámetros de Conexión

Editar `Conexion.php`:
```php
$host = "tu_servidor";      // localhost o IP del servidor
$usuario = "tu_usuario";    // usuario de MySQL
$pass = "tu_contraseña";    // contraseña de MySQL
$bd = "puntoventa";         // nombre de la base de datos
```

### Cambiar Contraseñas de Usuario

Las contraseñas se almacenan encriptadas con `password_hash()`. Para cambiar una contraseña:

```php
$nueva_password = password_hash("tu_nueva_contraseña", PASSWORD_DEFAULT);
```

Luego actualizar en la base de datos o usar la función de edición de usuarios.

---

## 📝 Notas Importantes

1. **Seguridad**: Cambia las credenciales por defecto antes de usar en producción
2. **Respaldos**: Realiza backups regulares de la base de datos
3. **Permisos**: Asigna roles apropiadamente a cada usuario
4. **Stock**: Verifica el inventario regularmente
5. **Reportes**: Genera reportes periódicos para auditoría

---

## 🐛 Solución de Problemas

### Error de Conexión a la Base de Datos
- Verificar que MySQL esté activo en XAMPP
- Revisar credenciales en `Conexion.php`
- Confirmar que la base de datos `puntoventa` existe

### No Aparecen Productos en el Punto de Venta
- Verificar que existan productos en la tabla `productos`
- Confirmar que tienen stock en la tabla `stock`

### No Puedo Iniciar Sesión
- Verificar que el usuario existe en la tabla `usuarios`
- Confirmar que la contraseña esté correctamente encriptada
- Revisar que las sesiones de PHP estén habilitadas

---

## 👨‍💻 Desarrollo y Mantenimiento

### Agregar Nuevas Funcionalidades

1. Crear archivo PHP con la nueva funcionalidad
2. Agregar validaciones de sesión y rol
3. Incluir `Conexion.php` para acceso a BD
4. Crear estilos CSS correspondientes
5. Agregar enlace en `Opciones.php`

### Buenas Prácticas

- Usar prepared statements para todas las consultas SQL
- Validar y sanitizar todas las entradas de usuario
- Mantener la sesión segura
- Documentar cambios importantes
- Realizar pruebas antes de implementar en producción

---

## 📄 Licencia

Este proyecto es de código abierto y está disponible para uso educativo y comercial.

---

## 📞 Soporte

Para reportar problemas o sugerencias, contactar al equipo de desarrollo.

---

**VentaFlex** - Sistema de Punto de Venta © 2025


