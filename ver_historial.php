<?php
// Conexión a la BD
include '../includes/conexion.php';

// Obtener el ID del historial desde la URL
$id_historial = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Consulta para obtener los datos del historial clínico (usando una declaración preparada para mayor seguridad)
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

// Cerrar statement
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ver Historial Clínico</title>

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
        .table {
            margin-bottom: 0;
        }
        .table th, .table td {
            padding: 10px;
            font-size: 0.9rem;
            color: #2d3748;
            border-color: #e2e8f0; /* Línea clara para la tabla */
        }
        .table th {
            background-color: #f7fafc; /* Fondo muy claro para el encabezado de la tabla */
            font-weight: 500;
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
            margin: 15px 0;
            border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
        }
        .alert-danger {
            background: #f8d7da; /* Rojo claro para error */
            color: #842029; /* Texto rojo oscuro */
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
            .table th, .table td {
                padding: 8px;
                font-size: 0.8rem;
            }
            .btn-back {
                font-size: 0.8rem;
                padding: 6px 14px;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <div class="card-header">
            <i class="fas fa-notes-medical"></i> Detalles del Historial Clínico
        </div>
        <div class="card-body">
            <table class="table table-bordered">
                <tr><th>ID</th><td><?= $historial['idhistorial_clinico'] ?></td></tr>
                <tr><th>Paciente</th><td><?= $historial['paciente'] ?></td></tr>
                <tr><th>Fecha Creación</th><td><?= $historial['fecha_creacion'] ?></td></tr>
                <tr><th>Motivo Consulta</th><td><?= $historial['motivo_consulta'] ?></td></tr>
                <tr><th>Diagnóstico</th><td><?= $historial['diagnostico'] ?></td></tr>
                <tr><th>Objetivos Terapéuticos</th><td><?= $historial['objetivos_terapeuticos'] ?></td></tr>
                <tr><th>Observaciones</th><td><?= $historial['observaciones_generales'] ?></td></tr>
                <tr><th>Última Actualización</th><td><?= $historial['fecha_ultima_actualizacion_hc'] ?></td></tr>
            </table>
        </div>
    </div>

    <div class="text-center mt-4">
        <a href="historial_clinico.php" class="btn btn-back">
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