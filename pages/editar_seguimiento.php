<?php
// Conexión a la BD
include '../includes/conexion.php';

// Variable para mostrar mensaje de confirmación o error
$mensaje = "";

// Obtener el ID del seguimiento a editar
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: seguimiento_clinico.php"); // Redirigir si no hay ID
    exit();
}

$id_seguimiento = $_GET['id'];

// Obtener los datos actuales del seguimiento (usando una declaración preparada para mayor seguridad)
$sql = "SELECT 
          s.id_seguimiento,
          s.Num_sesion,
          s.Fecha,
          s.Hora_inicio,
          s.Hora_fin,
          s.Objetivo_consulta,
          s.conclusion_consulta,
          s.Avance_paciente,
          s.persona_idPersona,
          s.escolaridad_id_escolaridad,
          p.apepnom AS nombre_paciente,
          e.nombre_escuela AS escuela
        FROM seguimiento_consulta s
        INNER JOIN persona p ON s.persona_idPersona = p.idPersona
        LEFT JOIN escolaridad e ON s.escolaridad_id_escolaridad = e.id_escolaridad
        WHERE s.id_seguimiento = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_seguimiento);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: seguimiento_clinico.php"); // Redirigir si no existe el registro
    exit();
}

$seguimiento = $result->fetch_assoc();

// Procesar el formulario de edición
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $num_sesion = trim($_POST['num_sesion'] ?? '');
    $fecha = $_POST['fecha'];
    $hora_inicio = $_POST['hora_inicio'];
    $hora_fin = $_POST['hora_fin'];
    $objetivo_consulta = $_POST['objetivo_consulta'];
    $conclusion_consulta = $_POST['conclusion_consulta'];
    $avance_paciente = $_POST['avance_paciente'];

    // Mantener los valores originales de persona_idPersona y escolaridad_id_escolaridad
    $persona_id = $seguimiento['persona_idPersona'];
    $escolaridad_id = $seguimiento['escolaridad_id_escolaridad'];

    // Validar que num_sesion no esté vacío ni sea 0
    if (empty($num_sesion) || $num_sesion === '0') {
        $mensaje = "El número de sesión no puede estar vacío o ser 0. Por favor, ingresa un valor como 'Sesión 1', 'Sesión 2', etc.";
    } else {
        // Formatear las horas en HH:MM:SS para la base de datos
        $hora_inicio_formatted = date('H:i:s', strtotime($hora_inicio));
        $hora_fin_formatted = date('H:i:s', strtotime($hora_fin));

        // Usar declaración preparada para actualizar el seguimiento
        $sqlUpdate = "UPDATE seguimiento_consulta 
                      SET Num_sesion = ?, 
                          Fecha = ?, 
                          Hora_inicio = ?, 
                          Hora_fin = ?, 
                          Objetivo_consulta = ?, 
                          conclusion_consulta = ?, 
                          Avance_paciente = ?,
                          escolaridad_id_escolaridad = " . ($escolaridad_id !== NULL ? "?" : "NULL") . ",
                          persona_idPersona = ?
                      WHERE id_seguimiento = ?";
        $stmtUpdate = $conn->prepare($sqlUpdate);

        if ($stmtUpdate === false) {
            $mensaje = "Error al preparar la consulta de actualización: " . $conn->error;
        } else {
            if ($escolaridad_id !== NULL) {
                $stmtUpdate->bind_param("sssssssiii", $num_sesion, $fecha, $hora_inicio_formatted, $hora_fin_formatted, $objetivo_consulta, $conclusion_consulta, $avance_paciente, $escolaridad_id, $persona_id, $id_seguimiento);
            } else {
                $stmtUpdate->bind_param("sssssssii", $num_sesion, $fecha, $hora_inicio_formatted, $hora_fin_formatted, $objetivo_consulta, $conclusion_consulta, $avance_paciente, $persona_id, $id_seguimiento);
            }

            if ($stmtUpdate->execute()) {
                header("Location: seguimiento_clinico.php?success=Seguimiento actualizado correctamente");
                exit;
            } else {
                $mensaje = "Error al actualizar seguimiento: " . $conn->error . " (SQL: " . $sqlUpdate . ")";
            }
            $stmtUpdate->close();
        }
    }
}

// Cerrar statement y conexión
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Seguimiento Clínico</title>

    <!-- Bootstrap 5 -->
    <link 
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    >
    <!-- Íconos FontAwesome -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>

    <!-- Estilos personalizados minimalistas con azul claro y bordes oscuros tipo espejo -->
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
            color: #2d3748; /* Gris oscuro para texto, más intenso */
        }
        .container {
            max-width: 800px; /* Ancho más estrecho para minimalismo */
            width: 100%;
            padding: 20px;
        }
        .card {
            border-radius: 12px; /* Bordes redondeados como en la imagen */
            background: #ffffff; /* Fondo blanco */
            padding: 20px;
            border: 1px solid #4a5568; /* Borde oscuro tipo espejo (gris oscuro) */
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
        }
        .card-header {
            background: #63b3ed; /* Azul claro como en la imagen */
            color: #ffffff;
            font-size: 1.2rem;
            font-weight: 500;
            text-align: center;
            padding: 12px;
            border-radius: 12px 12px 0 0;
            margin: -20px -20px 20px -20px; /* Expande el header al borde del card */
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            font-size: 0.9rem;
            color: #4a5568; /* Gris medio para etiquetas */
            margin-bottom: 5px;
            font-weight: 500;
        }
        .form-control {
            border: 1px solid #e2e8f0; /* Borde claro para inputs */
            border-radius: 8px; /* Bordes redondeados */
            padding: 8px 12px;
            font-size: 0.9rem;
            color: #2d3748;
            background: #ffffff;
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.05); /* Sombra interna ligera */
        }
        .form-control:focus {
            border-color: #63b3ed; /* Azul claro al enfocar */
            box-shadow: 0 0 0 3px rgba(99, 179, 237, 0.3); /* Halo azul claro al enfocar */
            outline: none;
        }
        .btn-primary, .btn-secondary {
            border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
            transition: background 0.2s ease; /* Transición mínima */
        }
        .btn-primary {
            background: #63b3ed; /* Azul claro para el botón Actualizar */
            color: #ffffff;
            border-radius: 8px; /* Bordes redondeados */
            font-size: 0.9rem;
            padding: 10px 16px;
        }
        .btn-primary:hover {
            background: #4299e1; /* Azul más oscuro al pasar el ratón */
            border-color: #2d3748; /* Borde más oscuro al pasar el ratón */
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
            border-color: #2d3748; /* Borde más oscuro al pasar el ratón */
        }
        .alert {
            border-radius: 8px;
            margin: 15px 0;
            border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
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
                padding: 8px 14px;
            }
        }
    </style>
</head>
<body>
  <?php include '../includes/Sidebar.php'; ?>

  <div class="container">
    <div class="card">
        <div class="card-header">
            <i class="fas fa-edit"></i> Editar Seguimiento Clínico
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
                <div class="form-group">
                    <label>Nº Sesión:</label>
                    <input type="text" name="num_sesion" class="form-control" value="<?= htmlspecialchars($seguimiento['Num_sesion']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Fecha:</label>
                    <input type="date" name="fecha" class="form-control" value="<?= htmlspecialchars($seguimiento['Fecha']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Hora Inicio:</label>
                    <input type="time" name="hora_inicio" class="form-control" value="<?= date('H:i', strtotime($seguimiento['Hora_inicio'])) ?>" required>
                </div>
                <div class="form-group">
                    <label>Hora Fin:</label>
                    <input type="time" name="hora_fin" class="form-control" value="<?= date('H:i', strtotime($seguimiento['Hora_fin'])) ?>" required>
                </div>
                <div class="form-group">
                    <label>Objetivo Consulta:</label>
                    <input type="text" name="objetivo_consulta" class="form-control" value="<?= htmlspecialchars($seguimiento['Objetivo_consulta']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Conclusión Consulta:</label>
                    <input type="text" name="conclusion_consulta" class="form-control" value="<?= htmlspecialchars($seguimiento['conclusion_consulta']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Avance Paciente:</label>
                    <input type="text" name="avance_paciente" class="form-control" value="<?= htmlspecialchars($seguimiento['Avance_paciente']) ?>" required>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">Actualizar</button>
                    <a href="seguimiento_clinico.php" class="btn btn-secondary">Volver</a>
                </div>
            </form>

            <!-- Información adicional (solo lectura) -->
            <div class="mt-3">
                <p><strong>Paciente:</strong> <?= htmlspecialchars($seguimiento['nombre_paciente']) ?></p>
                <p><strong>Escuela:</strong> <?= htmlspecialchars($seguimiento['escuela'] ?? 'Sin datos') ?></p>
            </div>
        </div>
    </div>
  </div>

  <!-- BOOTSTRAP JS -->
  <script 
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
  ></script>
</body>
</html>