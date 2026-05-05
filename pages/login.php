<?php
// Conexión a la BD
include '../includes/conexion.php';

// Iniciar sesión
session_start();

// Variables para mensajes
$mensaje = "";

// Procesar login
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $nombre_usuario = trim($_POST['nombre_usuario']);
    $contraseña = $_POST['contraseña'];

    // Consulta para verificar usuario y obtener su rol automáticamente (usando prepared statements)
    $sql = "SELECT u.idUsuario, u.nombre_usuario, u.contraseña, tu.rango 
            FROM usuario u 
            JOIN tipo_usuario tu ON u.tipo_usuario = tu.tipo_usuario 
            WHERE u.nombre_usuario = ? AND u.contraseña = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $mensaje = "Error en la preparación de la consulta: " . $conn->error;
    } else {
        $stmt->bind_param("ss", $nombre_usuario, $contraseña);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $usuario = $result->fetch_assoc();
            $_SESSION['idUsuario'] = $usuario['idUsuario'];
            $_SESSION['nombre_usuario'] = $usuario['nombre_usuario'];
            $_SESSION['rol'] = $usuario['rango']; // Guardar el rol (Médico o Secretario) automáticamente

            // Redirigir al dashboard correspondiente según el rol
            if ($_SESSION['rol'] === "Médico") {
                header("Location: http://localhost/tobi/pages/dashboard.php");
            } else {
                header("Location: http://localhost/tobi/pages/dashboard_secretario.php");
            }
            exit();
        } else {
            $mensaje = "Nombre de usuario o contraseña incorrectos.";
        }
        $stmt->close();
    }
}

// Procesar creación de usuario (asignar rol seleccionado por el usuario con prepared statements)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['crear_usuario'])) {
    $nuevo_usuario = trim($_POST['nuevo_usuario']);
    $nueva_contraseña = $_POST['nueva_contraseña']; // Guardar contraseña en texto plano
    $tipo_usuario = $_POST['tipo_usuario']; // Obtener el ID del rol seleccionado del formulario

    // Verificar si el usuario ya existe
    $sql_check = "SELECT * FROM usuario WHERE nombre_usuario = ?";
    $stmt_check = $conn->prepare($sql_check);
    if (!$stmt_check) {
        $mensaje = "Error en la preparación de la consulta de verificación: " . $conn->error;
    } else {
        $stmt_check->bind_param("s", $nuevo_usuario);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows == 0) {
            // Insertar nuevo usuario con rol seleccionado
            $sql = "INSERT INTO usuario (nombre_usuario, contraseña, tipo_usuario) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                $mensaje = "Error en la preparación de la consulta de inserción: " . $conn->error;
            } else {
                $stmt->bind_param("ssi", $nuevo_usuario, $nueva_contraseña, $tipo_usuario);
                if ($stmt->execute()) {
                    // Obtener el rango del rol para mostrar en el mensaje
                    $sql_rol = "SELECT rango FROM tipo_usuario WHERE tipo_usuario = ?";
                    $stmt_rol = $conn->prepare($sql_rol);
                    if (!$stmt_rol) {
                        $mensaje = "Error al obtener el rol: " . $conn->error;
                    } else {
                        $stmt_rol->bind_param("i", $tipo_usuario);
                        $stmt_rol->execute();
                        $result_rol = $stmt_rol->get_result();
                        $rol = $result_rol->fetch_assoc()['rango'];
                        $mensaje = "Usuario creado exitosamente como " . $rol . ".";
                        $stmt_rol->close();
                    }
                } else {
                    $mensaje = "Error al crear usuario: " . $conn->error . " (Datos: " . $nuevo_usuario . ", " . $nueva_contraseña . ", " . $tipo_usuario . ")";
                }
                $stmt->close();
            }
        } else {
            $mensaje = "El nombre de usuario ya existe.";
        }
        $stmt_check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Login - Sistema de Gestion de Paciente</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
  <link href="https://fonts.googleapis.com/css2?family=Jost:wght@500&display=swap" rel="stylesheet"/>
  <style>
    body {
      margin: 0;
      padding: 0;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      font-family: 'Jost', sans-serif;
      background: linear-gradient(to bottom, #e3f2fd, #bbdefb, #90caf9); /* Azul claro degradado, similar al dashboard */
    }

    .main {
      width: 350px;
      height: 500px;
      background: url("../includes/logo.png") no-repeat center/ cover; /* Logo del sistema, ajusta la ruta */
      overflow: hidden;
      border-radius: 10px;
      box-shadow: 5px 20px 50px rgba(0, 0, 0, 0.1); /* Sombra más suave para combinar con el dashboard */
    }

    #chk {
      display: none;
    }

    .signup {
      position: relative;
      width: 100%;
      height: 100%;
    }

    label {
      color: #1e88e5; /* Azul oscuro para títulos, como en el dashboard */
      font-size: 2.3em;
      justify-content: center;
      display: flex;
      margin: 50px;
      font-weight: bold;
      cursor: pointer;
      transition: .5s ease-in-out;
    }

    input {
      width: 60%;
      height: 10px;
      background: #ffffff; /* Fondo blanco, como en las cards del dashboard */
      justify-content: center;
      display: flex;
      margin: 20px auto;
      padding: 12px;
      border: 1px solid #bbdefb; /* Borde azul claro para consistencia */
      outline: none;
      border-radius: 5px;
    }

    select {
      width: 60%;
      height: 40px; /* Ajustado para que coincida con inputs */
      background: #ffffff; /* Fondo blanco, como en las cards */
      justify-content: center;
      display: flex;
      margin: 20px auto;
      padding: 10px;
      border: 1px solid #bbdefb; /* Borde azul claro */
      outline: none;
      border-radius: 5px;
      font-family: 'Jost', sans-serif;
      font-size: 14px;
      color: #1e88e5; /* Texto azul oscuro para consistencia */
    }

    button {
      width: 60%;
      height: 40px;
      margin: 10px auto;
      justify-content: center;
      display: block;
      color: #ffffff;
      background: #1e88e5; /* Botón azul oscuro, como en el dashboard */
      font-size: 1em;
      font-weight: bold;
      margin-top: 30px;
      outline: none;
      border: none;
      border-radius: 5px;
      transition: .2s ease-in;
      cursor: pointer;
    }

    button:hover {
      background: #1565c0; /* Azul más oscuro al hover, como en el dashboard */
    }

    .login {
      height: 460px;
      background: #ffffff; /* Fondo blanco, como en las cards */
      border-radius: 60% / 10%;
      transform: translateY(-180px);
      transition: .8s ease-in-out;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); /* Sombra suave, como en el dashboard */
    }

    .login label {
      color: #1e88e5; /* Texto azul oscuro en login, como en el dashboard */
      transform: scale(.6);
    }

    #chk:checked ~ .login {
      transform: translateY(-500px);
    }

    #chk:checked ~ .login label {
      transform: scale(1);  
    }

    #chk:checked ~ .signup label {
      transform: scale(.6);
    }

    .alert {
      position: absolute;
      top: 10px;
      left: 50%;
      transform: translateX(-50%);
      width: 80%;
      margin: 0;
      border-radius: 5px;
      z-index: 1000;
      background-color: #e3f2fd; /* Azul claro para el mensaje, como en el dashboard */
      color: #1e88e5; /* Texto azul oscuro para consistencia */
      border: 1px solid #bbdefb; /* Borde azul claro */
    }
  </style>
</head>
<body>
  
  <div class="main">    
    <input type="checkbox" id="chk" aria-hidden="true">

    <div class="signup">
      <form method="POST" action="">
        <input type="hidden" name="crear_usuario" value="1">
        <label for="chk" aria-hidden="true">Sign up</label>
        <input type="text" name="nuevo_usuario" placeholder="Nombre de Usuario" required="">
        <select name="tipo_usuario" required="">
          <?php
          $sql_tipos = "SELECT tipo_usuario, rango FROM tipo_usuario";
          $result_tipos = $conn->query($sql_tipos);
          while ($tipo = $result_tipos->fetch_assoc()) {
              echo "<option value='{$tipo['tipo_usuario']}'>
              {$tipo['rango']}
              </option>";
          }
          ?>
        </select>
        <input type="password" name="nueva_contraseña" placeholder="Contraseña" required="">
        <button type="submit">Sign up</button>
      </form>
    </div>

    <div class="login">
      <form method="POST" action="">
        <input type="hidden" name="login" value="1">
        <label for="chk" aria-hidden="true">Login</label>
        <input type="text" name="nombre_usuario" placeholder="Nombre de Usuario" required="">
        <input type="password" name="contraseña" placeholder="Contraseña" required="">
        <button type="submit">Login</button>
      </form>
    </div>

    <?php if (!empty($mensaje)): ?>
      <div class="alert alert-info alert-dismissible fade show" role="alert">
        <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>
  </div>

  <!-- BOOTSTRAP JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>