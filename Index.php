<?php include('Conexion.php'); ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="css/login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <title>Inicio de Sesion</title>
</head>

<body>
    <form action="InicioSesion_nuevo.php" method="post">
        <h1>INICIAR SESION</h1>
        <hr> <?php if (isset($_GET['error'])) {
                    echo '<p class="error">' . htmlspecialchars($_GET['error']) . '</p>';
                } elseif (isset($_GET['success'])) {
                    echo '<p class="success">' . htmlspecialchars($_GET['success']) . '</p>';
                } ?> <i class="fa-solid fa-user"></i> <label for="">Usuario</label> <input type="text" name="usuario" placeholder="Nombre de Usuario"> <i class="fa-solid fa-unlock"></i> <label for="">Contraseña</label> <input type="password" name="Contraseña" placeholder="Contraseña">
        <hr> <button type="submit">Iniciar Sesion</button>
    </form>
</body>

</html>