<?php
include '../includes/conexion.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $sql = "SELECT p.*, pe.* FROM paciente p
            INNER JOIN persona pe ON p.persona_paciente_idPersona = pe.idPersona
            WHERE p.id_paciente = $id";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
}

if (!$row) {
    echo "<div class='alert alert-danger text-center'>Paciente no encontrado.</div>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detalles del Paciente</title>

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
        .info-item {
            display: flex;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0; /* Línea clara pero visible */
            font-size: 0.9rem;
        }
        .info-icon {
            color: #63b3ed; /* Azul claro para íconos */
            font-size: 1rem; /* Íconos más pequeños para minimalismo */
            margin-right: 10px;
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
            .info-item {
                padding: 10px 0;
                font-size: 0.8rem;
            }
            .info-icon {
                font-size: 0.9rem;
                margin-right: 8px;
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
            <i class="fas fa-user-circle"></i> Información del Paciente
        </div>
        <div class="card-body">
            <div class="info-item"><i class="fas fa-user info-icon"></i> <strong>Nombre:</strong> <?= $row['apepnom'] ?></div>
            <div class="info-item"><i class="fas fa-id-card info-icon"></i> <strong>Cuil:</strong> <?= $row['cuil'] ?></div>
            <div class="info-item"><i class="fas fa-calendar-alt info-icon"></i> <strong>Fecha de Nacimiento:</strong> <?= $row['fec_nac'] ?></div>
            <div class="info-item"><i class="fas fa-venus-mars info-icon"></i> <strong>Género:</strong> <?= $row['genero'] ?></div>
            <div class="info-item"><i class="fas fa-map-marker-alt info-icon"></i> <strong>Dirección:</strong> <?= $row['direccion'] ?></div>
            <div class="info-item"><i class="fas fa-phone info-icon"></i> <strong>Teléfono:</strong> <?= $row['num_celular'] ?></div>

            <hr class="my-3" style="border-color: #e2e8f0;">

            <div class="info-item"><i class="fas fa-heartbeat info-icon"></i> <strong>Estado:</strong> <?= $row['estado_paciente'] ?></div>
            <div class="info-item"><i class="fas fa-tint info-icon"></i> <strong>Grupo Sanguíneo:</strong> <?= $row['grupo_sanguineo'] ?></div>
            <div class="info-item"><i class="fas fa-allergies info-icon"></i> <strong>Alergias:</strong> <?= $row['alergias'] ?></div>
            <div class="info-item"><i class="fas fa-pills info-icon"></i> <strong>Medicación Actual:</strong> <?= $row['medicacion_actual'] ?></div>
            <div class="info-item"><i class="fas fa-notes-medical info-icon"></i> <strong>Antecedentes Médicos:</strong> <?= $row['antecedentes_medicos'] ?></div>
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