<?php
include '../includes/conexion.php';

// Verificar si se ha recibido un ID de paciente para editar
if (!isset($_GET['id'])) {
    echo "<div class='alert alert-danger text-center'>ID de paciente no proporcionado.</div>";
    exit;
}

$id = $_GET['id'];

// Consultar los datos del paciente y su persona relacionada
$sql = "SELECT p.*, pe.* FROM paciente p
        INNER JOIN persona pe ON p.persona_paciente_idPersona = pe.idPersona
        WHERE p.id_paciente = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$paciente = $result->fetch_assoc();

if (!$paciente) {
    echo "<div class='alert alert-danger text-center'>Paciente no encontrado.</div>";
    exit;
}

// Procesar formulario de edición
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Capturar datos del formulario
    $nombre = $_POST['nombre'];
    $cuil = $_POST['cuil'];
    $fec_nac = $_POST['fec_nac'];
    $genero = $_POST['genero'];
    $direccion = $_POST['direccion'];
    $num_celular = $_POST['num_celular'];
    $estado_paciente = $_POST['estado_paciente'];
    $grupo_sanguineo = $_POST['grupo_sanguineo'];
    $alergias = $_POST['alergias'];
    $medicacion_actual = $_POST['medicacion_actual'];
    $antecedentes_medicos = $_POST['antecedentes_medicos'];

    // Actualizar datos en la tabla persona
    $sqlPersona = "UPDATE persona SET 
                    apepnom = ?, 
                    cuil = ?, 
                    fec_nac = ?, 
                    genero = ?, 
                    direccion = ?, 
                    num_celular = ?
                   WHERE idPersona = ?";
    $stmtPersona = $conn->prepare($sqlPersona);
    $stmtPersona->bind_param("ssssssi", $nombre, $cuil, $fec_nac, $genero, $direccion, $num_celular, $paciente['idPersona']);
    
    // Actualizar datos en la tabla paciente
    $sqlPaciente = "UPDATE paciente SET 
                     estado_paciente = ?, 
                     grupo_sanguineo = ?, 
                     alergias = ?, 
                     medicacion_actual = ?, 
                     antecedentes_medicos = ?
                    WHERE id_paciente = ?";
    $stmtPaciente = $conn->prepare($sqlPaciente);
    $stmtPaciente->bind_param("sssssi", $estado_paciente, $grupo_sanguineo, $alergias, $medicacion_actual, $antecedentes_medicos, $id);

    if ($stmtPersona->execute() && $stmtPaciente->execute()) {
        $mensaje_exito = "<div class='alert alert-success text-center'>Paciente actualizado correctamente.</div>";
    } else {
        $mensaje_error = "<div class='alert alert-danger text-center'>Error al actualizar el paciente.</div>";
    }
}

// Cerrar conexión
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Paciente</title>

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
            <i class="fas fa-edit"></i> Editar Información del Paciente
        </div>
        <div class="card-body">
            <!-- Mostrar mensaje de éxito o error aquí, más arriba -->
            <?php if (isset($mensaje_exito)) echo $mensaje_exito; ?>
            <?php if (isset($mensaje_error)) echo $mensaje_error; ?>

            <form method="POST">

                <h5>Datos Personales</h5>
                <div class="form-group">
                    <label>Nombre y Apellido:</label>
                    <input type="text" name="nombre" class="form-control" value="<?= $paciente['apepnom'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Cuil:</label>
                    <input type="text" name="cuil" class="form-control" value="<?= $paciente['cuil'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Fecha de Nacimiento:</label>
                    <input type="date" name="fec_nac" class="form-control" value="<?= $paciente['fec_nac'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Género:</label>
                    <input type="text" name="genero" class="form-control" value="<?= $paciente['genero'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Dirección:</label>
                    <input type="text" name="direccion" class="form-control" value="<?= $paciente['direccion'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Teléfono:</label>
                    <input type="text" name="num_celular" class="form-control" value="<?= $paciente['num_celular'] ?>" required>
                </div>

                <h5>Datos del Paciente</h5>
                <div class="form-group">
                    <label>Estado:</label>
                    <input type="text" name="estado_paciente" class="form-control" value="<?= $paciente['estado_paciente'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Grupo Sanguíneo:</label>
                    <input type="text" name="grupo_sanguineo" class="form-control" value="<?= $paciente['grupo_sanguineo'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Alergias:</label>
                    <input type="text" name="alergias" class="form-control" value="<?= $paciente['alergias'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Medicación Actual:</label>
                    <input type="text" name="medicacion_actual" class="form-control" value="<?= $paciente['medicacion_actual'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Antecedentes Médicos:</label>
                    <input type="text" name="antecedentes_medicos" class="form-control" value="<?= $paciente['antecedentes_medicos'] ?>" required>
                </div>

                <button type="submit" class="btn btn-primary">Actualizar</button>
            </form>
        </div>
    </div>

    <div class="text-center mt-4">
        <a href="pacientes.php" class="btn btn-back">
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