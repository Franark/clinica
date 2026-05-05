<?php
// Conexión a la BD
include '../includes/conexion.php';

// Variable para mostrar mensaje de confirmación o error
$mensaje = "";

// Obtener el ID del turno desde la URL
$id = isset($_GET['id']) ? $_GET['id'] : null;

if ($id) {
    // Obtener datos del turno
    $sql = "SELECT 
              t.idTurno, 
              t.fecha_hora, 
              t.estado_turno, 
              tt.tipo_turno, 
              p.apepnom AS nombre_persona, 
              p.cuil AS dni_persona 
            FROM turno t
            INNER JOIN tipo_turno tt ON t.tipo_turno_id_tipo = tt.id_tipo
            INNER JOIN persona p ON t.idPersona = p.idPersona
            WHERE t.idTurno = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $turno = $result->fetch_assoc();
    } else {
        $mensaje = "Turno no encontrado.";
        header("Location: turnos.php?mensaje=" . urlencode($mensaje));
        exit();
    }
} else {
    header("Location: turnos.php?mensaje=" . urlencode("ID de turno no válido."));
    exit();
}

// Procesar formulario de edición
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Datos del turno editado
    $fecha_hora = $_POST['fecha_hora'];
    $estado_turno = $_POST['estado_turno'];
    $tipo_turno = $_POST['tipo_turno'];
    $nombre_apellido = $_POST['nombre_apellido'];
    $dni = $_POST['dni'];

    // Buscar o actualizar persona basada en nombre y DNI (CUIL)
    $sqlPersona = "SELECT idPersona FROM persona WHERE apepnom = ? AND cuil = ?";
    $stmtPersona = $conn->prepare($sqlPersona);
    $stmtPersona->bind_param("ss", $nombre_apellido, $dni);
    $stmtPersona->execute();
    $resultPersona = $stmtPersona->get_result();

    if ($resultPersona->num_rows > 0) {
        // Persona existe, obtener ID
        $persona = $resultPersona->fetch_assoc();
        $idPersona = $persona['idPersona'];
    } else {
        // Persona no existe, crearla o actualizarla
        $sqlUpdatePersona = "UPDATE persona SET apepnom = ?, cuil = ?, direccion = 'Sin dirección', fec_nac = '2000-01-01', genero = 'Sin género', num_celular = 0 
                            WHERE idPersona = ?";
        $stmtUpdatePersona = $conn->prepare($sqlUpdatePersona);
        $stmtUpdatePersona->bind_param("ssi", $nombre_apellido, $dni, $turno['idPersona']);
        if ($stmtUpdatePersona->execute()) {
            $idPersona = $turno['idPersona'];
        } else {
            $mensaje = "Error al actualizar persona: " . $conn->error;
            header("Location: turnos.php?mensaje=" . urlencode($mensaje));
            exit();
        }
    }

    // Actualizar o insertar tipo_turno si es necesario
    $sqlTipoTurno = "SELECT id_tipo FROM tipo_turno WHERE tipo_turno = ?";
    $stmtTipoTurno = $conn->prepare($sqlTipoTurno);
    $stmtTipoTurno->bind_param("s", $tipo_turno);
    $stmtTipoTurno->execute();
    $resultTipoTurno = $stmtTipoTurno->get_result();

    if ($resultTipoTurno->num_rows > 0) {
        $tipo = $resultTipoTurno->fetch_assoc();
        $tipo_turno_id_tipo = $tipo['id_tipo'];
    } else {
        // Crear nuevo tipo de turno si no existe
        $sqlInsertTipoTurno = "INSERT INTO tipo_turno (tipo_turno) VALUES (?)";
        $stmtInsertTipoTurno = $conn->prepare($sqlInsertTipoTurno);
        $stmtInsertTipoTurno->bind_param("s", $tipo_turno);
        if ($stmtInsertTipoTurno->execute()) {
            $tipo_turno_id_tipo = $conn->insert_id;
        } else {
            $mensaje = "Error al crear tipo de turno: " . $conn->error;
            header("Location: turnos.php?mensaje=" . urlencode($mensaje));
            exit();
        }
    }

    // Actualizar turno
    $sqlTurno = "UPDATE turno SET fecha_hora = ?, estado_turno = ?, tipo_turno_id_tipo = ?, idPersona = ? 
                 WHERE idTurno = ?";
    $stmtTurno = $conn->prepare($sqlTurno);
    $stmtTurno->bind_param("ssiii", $fecha_hora, $estado_turno, $tipo_turno_id_tipo, $idPersona, $id);

    if ($stmtTurno->execute()) {
        $mensaje = "Turno actualizado correctamente.";
        header("Location: turnos.php?mensaje=" . urlencode($mensaje));
        exit();
    } else {
        $mensaje = "Error al actualizar turno: " . $conn->error;
        header("Location: turnos.php?mensaje=" . urlencode($mensaje));
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Turno</title>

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
            max-width: 700px; /* Ancho más estrecho para minimalismo */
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
        .btn-primary {
            background: #63b3ed; /* Azul claro para el botón */
            color: #ffffff;
            border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
            border-radius: 8px; /* Bordes redondeados */
            font-size: 0.9rem;
            padding: 10px 0;
            width: 100%;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
            transition: background 0.2s ease; /* Transición mínima */
        }
        .btn-primary:hover {
            background: #4299e1; /* Azul más oscuro al pasar el ratón */
            border-color: #2d3748; /* Borde más oscuro al pasar el ratón */
        }
        .btn-back {
            background: #63b3ed; /* Azul claro para el botón */
            color: #ffffff;
            border-radius: 8px; /* Bordes redondeados */
            font-size: 0.9rem;
            padding: 8px 16px;
            text-decoration: none;
            display: inline-block;
            border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
            transition: background 0.2s ease; /* Transición mínima */
        }
        .btn-back:hover {
            background: #4299e1; /* Azul más oscuro al pasar el ratón */
            border-color: #2d3748; /* Borde más oscuro al pasar el ratón */
        }
        .btn-back i {
            margin-right: 8px;
        }
        .alert {
            border-radius: 8px;
            margin-top: 15px; /* Menor margen para que esté más arriba */
            margin-bottom: 15px; /* Espacio abajo para separar del formulario */
        }
        .text-center {
            margin-top: 20px;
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
            .btn-primary, .btn-back {
                font-size: 0.8rem;
                padding: 8px 0;
            }
            .btn-back {
                padding: 6px 14px;
            }
            .alert {
                margin-top: 10px;
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <div class="card-header">
            <i class="fas fa-edit"></i> Editar Información del Turno
        </div>
        <div class="card-body">
            <!-- Mostrar mensaje de éxito o error aquí, más arriba -->
            <?php if (!empty($mensaje)): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Fecha y Hora:</label>
                    <input type="datetime-local" name="fecha_hora" class="form-control" value="<?php echo htmlspecialchars($turno['fecha_hora']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Estado del Turno:</label>
                    <input type="text" name="estado_turno" class="form-control" value="<?php echo htmlspecialchars($turno['estado_turno']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Tipo de Turno:</label>
                    <input type="text" name="tipo_turno" class="form-control" value="<?php echo htmlspecialchars($turno['tipo_turno']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Nombre y Apellido:</label>
                    <input type="text" name="nombre_apellido" class="form-control" value="<?php echo htmlspecialchars($turno['nombre_persona']); ?>" required>
                </div>
                <div class="form-group">
                    <label>DNI (CUIL):</label>
                    <input type="text" name="dni" class="form-control" value="<?php echo htmlspecialchars($turno['dni_persona']); ?>" required>
                </div>

                <button type="submit" class="btn btn-primary">Actualizar</button>
            </form>
        </div>
    </div>

    <div class="text-center mt-4">
        <a href="turnos.php" class="btn btn-back">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
</div>

<!-- Bootstrap 5 JS -->
<script 
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
></script>

</body>
</html>