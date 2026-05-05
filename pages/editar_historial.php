<?php
// Conexión a la BD
include '../includes/conexion.php';

// Obtener el ID del historial desde la URL
$id_historial = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Obtener datos del historial clínico (usando una declaración preparada para mayor seguridad)
$sql = "SELECT h.*, p.apepnom AS paciente
        FROM historial_clinico h
        INNER JOIN persona p ON h.id_persona = p.idPersona
        WHERE h.idhistorial_clinico = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_historial);
$stmt->execute();
$result = $stmt->get_result();
$historial = $result->fetch_assoc();

if (!$historial) {
    echo "<div class='alert alert-danger text-center'>Historial clínico no encontrado.</div>";
    exit;
}

// Procesar formulario de actualización
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $motivo_consulta = $_POST['motivo_consulta'];
    $diagnostico = $_POST['diagnostico'];
    $objetivos_terapeuticos = $_POST['objetivos_terapeuticos'];
    $observaciones_generales = $_POST['observaciones_generales'];
    $fecha_ultima_actualizacion_hc = date("Y-m-d");

    // Usar declaración preparada para actualizar el historial
    $sqlUpdate = "UPDATE historial_clinico SET 
                  motivo_consulta = ?, 
                  diagnostico = ?, 
                  objetivos_terapeuticos = ?, 
                  observaciones_generales = ?, 
                  fecha_ultima_actualizacion_hc = ? 
                  WHERE idhistorial_clinico = ?";
    $stmtUpdate = $conn->prepare($sqlUpdate);
    $stmtUpdate->bind_param("sssssi", $motivo_consulta, $diagnostico, $objetivos_terapeuticos, $observaciones_generales, $fecha_ultima_actualizacion_hc, $id_historial);

    if ($stmtUpdate->execute()) {
        header("Location: historial_clinico.php?success=Historial actualizado correctamente");
        exit;
    } else {
        echo "<div class='alert alert-danger text-center'>Error al actualizar el historial: " . $conn->error . "</div>";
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
    <title>Editar Historial Clínico</title>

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
            padding: 10px 0;
            width: 100%;
        }
        .btn-primary:hover {
            background: #4299e1; /* Azul más oscuro al pasar el ratón */
            border-color: #2d3748; /* Borde más oscuro al pasar el ratón */
        }
        .btn-secondary {
            background: #a0aec0; /* Gris para el botón Cancelar */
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
        .alert-danger {
            background: #f8d7da; /* Rojo claro para error */
            color: #842029; /* Texto rojo oscuro */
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
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <div class="card-header">
            <i class="fas fa-edit"></i> Editar Historial Clínico
        </div>
        <div class="card-body">
            <!-- Mostrar mensaje de éxito o error aquí, más arriba -->
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success text-center" role="alert">
                    <?php echo htmlspecialchars($_GET['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php elseif (isset($_GET['error'])): ?>
                <div class="alert alert-danger text-center" role="alert">
                    <?php echo htmlspecialchars($_GET['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Motivo Consulta</label>
                    <input type="text" name="motivo_consulta" value="<?= htmlspecialchars($historial['motivo_consulta']) ?>" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Diagnóstico</label>
                    <input type="text" name="diagnostico" value="<?= htmlspecialchars($historial['diagnostico']) ?>" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Objetivos Terapéuticos</label>
                    <textarea name="objetivos_terapeuticos" class="form-control" required><?= htmlspecialchars($historial['objetivos_terapeuticos']) ?></textarea>
                </div>
                <div class="form-group">
                    <label>Observaciones Generales</label>
                    <textarea name="observaciones_generales" class="form-control" required><?= htmlspecialchars($historial['observaciones_generales']) ?></textarea>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">Actualizar</button>
                    <a href="historial_clinico.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS -->
<script 
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
></script>

</body>
</html>