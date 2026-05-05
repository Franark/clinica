<?php
// Conexión a la BD
include '../includes/conexion.php';

// Variable para mostrar mensaje de confirmación o error
$mensaje = "";

// Obtener el ID del tratamiento a editar
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: tratamiento.php"); // Redirigir si no hay ID
    exit();
}

$id_tratamiento = $_GET['id'];

// Obtener los datos actuales del tratamiento (usando una declaración preparada para mayor seguridad)
$sql = "SELECT * FROM tratamiento WHERE idtratamiento = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_tratamiento);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: tratamiento.php"); // Redirigir si no existe el registro
    exit();
}

$tratamiento = $result->fetch_assoc();

// Procesar el formulario de edición
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tipo_tratamiento = $_POST['tipo_tratamiento'];
    $estado_tratamiento = $_POST['estado_tratamiento'];
    $observacion = $_POST['observacion'];
    $duracion = $_POST['duracion'];

    // Usar declaración preparada para actualizar el tratamiento
    $sqlUpdate = "UPDATE tratamiento 
                  SET tipo_tratamiento = ?, 
                      estado_tratamiento = ?, 
                      observacion = ?, 
                      duracion = ? 
                  WHERE idtratamiento = ?";
    $stmtUpdate = $conn->prepare($sqlUpdate);
    $stmtUpdate->bind_param("ssssi", $tipo_tratamiento, $estado_tratamiento, $observacion, $duracion, $id_tratamiento);

    if ($stmtUpdate->execute()) {
        header("Location: tratamiento.php?success=Tratamiento actualizado correctamente");
        exit;
    } else {
        $mensaje = "Error al actualizar tratamiento: " . $conn->error;
    }
    $stmtUpdate->close();
}

// Cerrar statement y conexión
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Tratamiento</title>

    <!-- Bootstrap 5 -->
    <link 
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    >
    <!-- Íconos FontAwesome -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>

    <!-- Estilos personalizados minimalistas con azul claro y bordes claros -->
    <style>
        body {
            background-color: #ffffff; /* Fondo blanco puro */
            font-family: 'Roboto', sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
            padding: 0;
            color: #2d3748; /* Gris oscuro para texto */
        }
        .container {
            max-width: 600px; /* Ancho más estrecho, como en la imagen */
            width: 100%;
            padding: 20px;
        }
        .card {
            border-radius: 8px; /* Bordes redondeados más suaves, como en la imagen */
            background: #ffffff; /* Fondo blanco */
            padding: 20px;
            border: 1px solid #e2e8f0; /* Borde claro y sutil, como en la imagen */
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); /* Sombra ligera, como en la imagen */
        }
        .card-header {
            background: #63b3ed; /* Azul claro como en la imagen */
            color: #ffffff;
            font-size: 1.1rem;
            font-weight: 500;
            text-align: center;
            padding: 12px;
            border-radius: 8px 8px 0 0; /* Bordes redondeados solo en la parte superior */
            margin: -20px -20px 20px -20px; /* Expande el header al borde del card */
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            font-size: 0.9rem;
            color: #4a5568; /* Gris medio para etiquetas, como en la imagen */
            margin-bottom: 5px;
            font-weight: 500;
        }
        .form-control {
            border: 1px solid #e2e8f0; /* Borde claro y sutil, como en la imagen */
            border-radius: 8px; /* Bordes redondeados */
            padding: 8px 12px;
            font-size: 0.9rem;
            color: #2d3748;
            background: #ffffff;
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.02); /* Sombra interna muy ligera, como en la imagen */
        }
        .form-control:focus {
            border-color: #63b3ed; /* Azul claro al enfocar */
            box-shadow: 0 0 0 2px rgba(99, 179, 237, 0.2); /* Halo azul claro más sutil, como en la imagen */
            outline: none;
        }
        .btn-primary, .btn-secondary {
            border: 1px solid #e2e8f0; /* Borde claro y sutil, como en la imagen */
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05); /* Sombra ligera, como en la imagen */
            transition: background 0.2s ease; /* Transición mínima */
        }
        .btn-primary {
            background: #63b3ed; /* Azul claro para el botón Actualizar */
            color: #ffffff;
            border-radius: 8px; /* Bordes redondeados */
            font-size: 0.9rem;
            padding: 10px 0;
            width: 100%; /* Ancho completo para consistencia con la imagen */
        }
        .btn-primary:hover {
            background: #4299e1; /* Azul más oscuro al pasar el ratón */
            border-color: #4299e1; /* Borde más oscuro al pasar el ratón */
        }
        .btn-secondary {
            background: #a0aec0; /* Gris para el botón Volver */
            color: #ffffff;
            border-radius: 8px; /* Bordes redondeados */
            font-size: 0.9rem;
            padding: 8px 16px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-secondary:hover {
            background: #718096; /* Gris más oscuro al pasar el ratón */
            border-color: #718096; /* Borde más oscuro al pasar el ratón */
        }
        .alert {
            border-radius: 8px;
            margin: 15px 0;
            border: 1px solid #e2e8f0; /* Borde claro y sutil, como en la imagen */
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05); /* Sombra ligera, como en la imagen */
        }
        .alert-info {
            background: #bee5eb; /* Celeste claro para info */
            color: #0c5460; /* Texto celeste oscuro */
        }
        .alert-success {
            background: #d1e7dd; /* Verde claro para éxito */
            color: #0f5132; /* Texto verde oscuro */
        }
        @media (max-width: 768px) {
            .container {
                margin-top: 10px;
                padding: 10px;
            }
            .card {
                padding: 15px;
            }
            .card-header {
                font-size: 1rem;
                padding: 10px;
            }
            .form-group {
                margin-bottom: 12px;
            }
            .form-control {
                padding: 6px 10px;
                font-size: 0.8rem;
            }
            .btn-primary, .btn-secondary {
                font-size: 0.8rem;
                padding: 8px 0;
            }
            .btn-secondary {
                padding: 6px 14px;
            }
            .alert {
                margin: 10px 0;
            }
        }
    </style>
</head>
<body>
  <?php include '../includes/Sidebar.php'; ?>

  <div class="container">
    <div class="card">
        <div class="card-header">
            <i class="fas fa-edit"></i> Editar Tratamiento
        </div>
        <div class="card-body">
            <!-- Mostrar mensaje de éxito o error aquí, más arriba -->
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success text-center" role="alert">
                    <?php echo htmlspecialchars($_GET['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php elseif (!empty($mensaje)): ?>
                <div class="alert alert-info text-center" role="alert">
                    <?php echo htmlspecialchars($mensaje); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

            <!-- Formulario de edición -->
            <form method="POST" action="">
                <h5>Datos del Tratamiento</h5>
                <div class="form-group">
                    <label>Tipo de Tratamiento:</label>
                    <input type="text" name="tipo_tratamiento" class="form-control" value="<?= htmlspecialchars($tratamiento['tipo_tratamiento']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Estado del Tratamiento:</label>
                    <input type="text" name="estado_tratamiento" class="form-control" value="<?= htmlspecialchars($tratamiento['estado_tratamiento']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Observación:</label>
                    <input type="text" name="observacion" class="form-control" value="<?= htmlspecialchars($tratamiento['observacion']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Duración:</label>
                    <input type="text" name="duracion" class="form-control" value="<?= htmlspecialchars($tratamiento['duracion']) ?>" required>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">Actualizar</button>
                    <a href="tratamiento.php" class="btn btn-secondary">Volver</a>
                </div>
            </form>
        </div>
    </div>
  </div>

  <!-- BOOTSTRAP JS -->
  <script 
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
  ></script>
</body>
</html>