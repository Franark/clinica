<?php
session_start();

// Verificar si el usuario está logueado, si no, redirigir al login
if (!isset($_SESSION['idUsuario'])) {
    header("Location: login.php");
    exit();
}

// Conexión a la base de datos (usa las credenciales correctas)
$conn = new mysqli("localhost", "root", "", "CLINICA"); // Cambia "root" y "" si usas otro usuario/contraseña
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Obtener datos del usuario (rol y nombre)
$idUsuario = $_SESSION['idUsuario'];
$queryUsuario = "SELECT p.apepnom, tu.rango 
                 FROM usuario u 
                 JOIN persona p ON u.persona_idPersona = p.idPersona 
                 JOIN tipo_usuario tu ON u.tipo_usuario = tu.tipo_usuario 
                 WHERE u.idUsuario = ?";
$stmtUsuario = $conn->prepare($queryUsuario);
$stmtUsuario->bind_param("i", $idUsuario);
$stmtUsuario->execute();
$resultUsuario = $stmtUsuario->get_result();

if ($resultUsuario->num_rows > 0) {
    $user = $resultUsuario->fetch_assoc();
    $nombreUsuario = $user['apepnom'];
    $rolUsuario = $user['rango'];
} else {
    $nombreUsuario = "Usuario";
    $rolUsuario = "Invitado";
}

// Datos para gráficos y estadísticas
$queryAlergias = "SELECT alergias, COUNT(*) as count FROM paciente WHERE alergias IS NOT NULL AND alergias != '' AND estado_paciente = 'Activo' GROUP BY alergias";
$resultAlergias = $conn->query($queryAlergias);

$queryTratamientos = "SELECT t.tipo_tratamiento, COUNT(*) as count 
                      FROM paciente_has_tratamiento pht 
                      JOIN tratamiento t ON pht.tratamiento_idtratamiento = t.idtratamiento 
                      JOIN paciente p ON pht.paciente_id_paciente = p.id_paciente 
                      WHERE p.estado_paciente = 'Activo' AND t.estado_tratamiento = 'Activo' 
                      GROUP BY t.tipo_tratamiento";
$resultTratamientos = $conn->query($queryTratamientos);

$queryAntecedentes = "SELECT antecedentes_medicos, COUNT(*) as count 
                      FROM paciente 
                      WHERE antecedentes_medicos IS NOT NULL AND antecedentes_medicos != '' AND estado_paciente = 'Activo' 
                      GROUP BY antecedentes_medicos";
$resultAntecedentes = $conn->query($queryAntecedentes);

// Resumen rápido de datos clave
$queryTotalPacientes = "SELECT COUNT(*) as total FROM paciente WHERE estado_paciente = 'Activo'";
$resultTotalPacientes = $conn->query($queryTotalPacientes);

$queryUltimoPaciente = "SELECT p.apepnom 
                        FROM paciente pa 
                        JOIN persona p ON pa.persona_paciente_idPersona = p.idPersona 
                        WHERE pa.estado_paciente = 'Activo' 
                        ORDER BY pa.id_paciente DESC LIMIT 1";
$resultUltimoPaciente = $conn->query($queryUltimoPaciente);

$stmtUsuario->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Clínica</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/chart.js"></link>
    <style>
        body {
            background-color: #f8f9fa;
            font-family: Arial, sans-serif;
        }
        .welcome-header {
            background-color: #e3f2fd;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }
        .welcome-header h1 {
            color: #1e88e5;
            font-size: 24px;
        }
        .welcome-header p {
            color: #4a90e2;
            font-size: 16px;
        }
        .icons {
            margin-top: 10px;
        }
        .icons i {
            font-size: 24px;
            color: #4a90e2;
            margin: 0 5px;
        }
        .stats-section, .summary-section {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .stats-section h2, .summary-section h2 {
            color: #1e88e5;
            margin-bottom: 15px;
        }
        .card {
            margin-bottom: 15px;
        }
        .chart-title {
            color: #1e88e5;
            font-size: 18px;
            text-align: center;
            margin-bottom: 10px;
        }
        canvas {
            max-width: 100%;
            height: auto !important;
        }

    </style>
</head>
<body>
<?php include '../includes/Sidebar.php'; ?>


    <div class="container mt-4">
        <!-- Bienvenida -->
        <div class="welcome-header">
            <h1>¡Buenos días, <?php echo htmlspecialchars($rolUsuario); ?> <?php echo htmlspecialchars($nombreUsuario); ?>!</h1>
            <p>¡Que tengas un excelente día!</p>
            <div class="icons">
                <i class="fas fa-stethoscope"></i>
                <i class="fas fa-pills"></i>
                <i class="fas fa-calendar"></i>
            </div>
        </div>

        <!-- Resumen Rápido de Datos Clave -->
        <div class="summary-section">
            <h2>Resumen Rápido</h2>
            <div class="row">
                <div class="col-md-6">
                    <div class="card" style="background-color: #ffffff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                        <h3>Total de Pacientes Activos</h3>
                        <p><?php echo $resultTotalPacientes->fetch_assoc()['total']; ?></p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card" style="background-color: #ffffff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                        <h3>Último Paciente Registrado</h3>
                        <p><?php echo $resultUltimoPaciente->num_rows > 0 ? htmlspecialchars($resultUltimoPaciente->fetch_assoc()['apepnom']) : 'Ninguno'; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos y Estadísticas -->
        <div class="stats-section">
            <h2>Estadísticas de Pacientes</h2>
            <div class="row">
                <div class="col-md-4">
                    <div class="chart-title">Alergias</div>
                    <canvas id="chartAlergias"></canvas>
                </div>
                <div class="col-md-4">
                    <div class="chart-title">Tratamientos Activos</div>
                    <canvas id="chartTratamientos"></canvas>
                </div>
                <div class="col-md-4">
                    <div class="chart-title">Antecedentes Médicos</div>
                    <canvas id="chartAntecedentes"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Gráfico de Alergias
        var ctxAlergias = document.getElementById('chartAlergias').getContext('2d');
        var alergiasData = {
            labels: [<?php while($row = $resultAlergias->fetch_assoc()) { echo "'".htmlspecialchars($row['alergias'])."',"; } ?>],
            datasets: [{
                label: 'Pacientes con Alergias',
                data: [<?php $resultAlergias->data_seek(0); while($row = $resultAlergias->fetch_assoc()) { echo $row['count'].","; } ?>],
                backgroundColor: '#1e88e5'
            }]
        };
        new Chart(ctxAlergias, {
            type: 'pie',
            data: alergiasData,
            options: { responsive: true }
        });

        // Gráfico de Tratamientos Activos
        var ctxTratamientos = document.getElementById('chartTratamientos').getContext('2d');
        var tratamientosData = {
            labels: [<?php while($row = $resultTratamientos->fetch_assoc()) { echo "'".htmlspecialchars($row['tipo_tratamiento'])."',"; } ?>],
            datasets: [{
                label: 'Tratamientos Activos',
                data: [<?php $resultTratamientos->data_seek(0); while($row = $resultTratamientos->fetch_assoc()) { echo $row['count'].","; } ?>],
                backgroundColor: '#1e88e5'
            }]
        };
        new Chart(ctxTratamientos, {
            type: 'bar',
            data: tratamientosData,
            options: { responsive: true, scales: { y: { beginAtZero: true } } }
        });

        // Gráfico de Antecedentes Médicos
        var ctxAntecedentes = document.getElementById('chartAntecedentes').getContext('2d');
        var antecedentesData = {
            labels: [<?php while($row = $resultAntecedentes->fetch_assoc()) { echo "'".htmlspecialchars($row['antecedentes_medicos'])."',"; } ?>],
            datasets: [{
                label: 'Antecedentes Médicos',
                data: [<?php $resultAntecedentes->data_seek(0); while($row = $resultAntecedentes->fetch_assoc()) { echo $row['count'].","; } ?>],
                backgroundColor: '#1e88e5'
            }]
        };
        new Chart(ctxAntecedentes, {
            type: 'doughnut',
            data: antecedentesData,
            options: { responsive: true }
        });
    </script>
</body>
</html>