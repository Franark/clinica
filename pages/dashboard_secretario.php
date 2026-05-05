<?php
session_start();

// Verificar si el usuario está logueado, si no, redirigir al login
if (!isset($_SESSION['idUsuario'])) {
    header("Location: login.php");
    exit();
}

// Verificar el rol
if ($_SESSION['rol'] !== "Secretario") {
    header("Location: dashboard.php"); // Redirigir al dashboard del médico si no es secretario
    exit();
}

// Conexión a la base de datos
$conn = new mysqli("localhost", "root", "", "CLINICA");
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Obtener datos del usuario (nombre)
$idUsuario = $_SESSION['idUsuario'];
$queryUsuario = "SELECT p.apepnom 
                 FROM usuario u 
                 JOIN persona p ON u.persona_idPersona = p.idPersona 
                 WHERE u.idUsuario = ?";
$stmtUsuario = $conn->prepare($queryUsuario);
$stmtUsuario->bind_param("i", $idUsuario);
$stmtUsuario->execute();
$resultUsuario = $stmtUsuario->get_result();

if ($resultUsuario->num_rows > 0) {
    $user = $resultUsuario->fetch_assoc();
    $nombreUsuario = $user['apepnom'];
} else {
    $nombreUsuario = "Usuario";
}

// Obtener turnos para el calendario y la lista, excluyendo domingos
$queryTurnos = "SELECT t.idturno, p.apepnom, t.fecha_hora, t.estado_turno 
                FROM turno t 
                JOIN persona p ON t.idPersona = p.idPersona 
                WHERE DAYOFWEEK(t.fecha_hora) != 1  -- Excluir domingos (1 = Domingo en MySQL)
                ORDER BY t.fecha_hora DESC";
$resultTurnos = $conn->query($queryTurnos);

$turnos = [];
$fechasOcupadas = [];
if ($resultTurnos->num_rows > 0) {
    while ($row = $resultTurnos->fetch_assoc()) {
        $fecha = date('Y-m-d', strtotime($row['fecha_hora']));
        $hora = date('H:i', strtotime($row['fecha_hora']));
        $turnos[] = [
            'id' => $row['idturno'],
            'paciente' => htmlspecialchars($row['apepnom']),
            'fecha' => $fecha,
            'hora' => $hora,
            'estado' => htmlspecialchars($row['estado_turno'])
        ];
        if (!in_array($fecha, $fechasOcupadas)) {
            $fechasOcupadas[] = $fecha;
        }
    }
}

// Fechas disponibles: supongamos un rango de 30 días desde hoy, excluyendo domingos
$fechasDisponibles = [];
$startDate = new DateTime();
$endDate = new DateTime('+30 days');
$interval = new DateInterval('P1D');
$dateRange = new DatePeriod($startDate, $interval, $endDate);

foreach ($dateRange as $date) {
    $fecha = $date->format('Y-m-d');
    $dayOfWeek = $date->format('N'); // 7 = Domingo en ISO-8601
    if ($dayOfWeek != 7 && !in_array($fecha, $fechasOcupadas)) { // Excluir domingos
        $fechasDisponibles[] = $fecha;
    }
}

$stmtUsuario->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Secretario | Sistema Clínico</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.0/main.min.css' rel='stylesheet' />
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.0/main.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.0/locales/es.js'></script> <!-- Para español -->
    <style>
        body {
            background-color: #f8f9fa;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .content {
            padding: 20px;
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
        .calendar-section, .turnos-list {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .calendar-section h2, .turnos-list h2 {
            color: #1e88e5;
            margin-bottom: 15px;
        }
        #calendar {
            max-width: 100%;
            margin: 0 auto;
        }
        .fc-header-toolbar {
            background-color: #1e88e5;
            color: #ffffff;
            border-radius: 10px 10px 0 0;
            padding: 10px;
        }
        .fc-daygrid-day.fc-day-with-events {
            background-color: #f44336; /* Rojo para fechas ocupadas (turnos tomados) */
            color: #ffffff;
        }
        .fc-daygrid-day.fc-day-available {
            background-color: #4caf50; /* Verde para fechas disponibles */
            color: #ffffff;
        }
        .fc-daygrid-day.fc-day-today {
            background-color: #e3f2fd; /* Azul claro para el día actual */
            border: 2px solid #1e88e5;
        }
        .fc-daygrid-day.fc-day-sunday {
            background-color: #f8f9fa; /* Gris claro para domingos, no disponibles */
            color: #666;
            opacity: 0.5;
        }
        .turnos-list .list-group {
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .turnos-list .list-group-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: none;
            padding: 15px;
            margin-bottom: 5px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
        .turnos-list .list-group-item:hover {
            background-color: #e3f2fd;
        }
        .btn-ver-turnos {
            background-color: #1e88e5;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            display: block;
            margin: 20px auto;
            text-align: center;
            width: 200px;
        }
        .btn-ver-turnos:hover {
            background-color: #1565c0;
        }
    </style>
</head>
<body>
<?php include '../includes/Sidebar_secretario.php'; ?>
    <div class="content">
        <!-- Bienvenida -->
        <div class="welcome-header">
            <h1>¡Buenos días, Secretario <?php echo htmlspecialchars($nombreUsuario); ?>!</h1>
            <p>¡Que tengas un excelente día!</p>
            <div class="icons">
                <i class="fas fa-calendar"></i> <!-- Solo ícono de calendario para turnos -->
            </div>
        </div>

        <!-- Calendario de Turnos -->
        <div class="calendar-section">
            <h2>Calendario de Turnos</h2>
            <div id="calendar"></div>
        </div>

        <!-- Lista de Turnos -->
        <div class="turnos-list">
            <h2>Turnos Programados</h2>
            <?php if (!empty($turnos)): ?>
                <ul class="list-group">
                    <?php foreach ($turnos as $turno): ?>
                        <li class="list-group-item">
                            <span><?php echo $turno['paciente']; ?></span>
                            <span><?php echo $turno['fecha'] . ' ' . $turno['hora']; ?></span>
                            <span class="<?php echo ($turno['estado'] == 'Confirmado') ? 'text-success' : 'text-danger'; ?>">
                                <?php echo $turno['estado']; ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No hay turnos programados.</p>
            <?php endif; ?>
            <a href="turnos.php" class="btn-ver-turnos">Ver Todos los Turnos</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                locale: 'es',
                height: 300, // Altura ajustada para un calendario más pequeño y elegante
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: ''
                },
                events: [
                    <?php foreach ($fechasOcupadas as $fechaOcupada): ?>
                        { start: '<?php echo $fechaOcupada; ?>', backgroundColor: '#f44336', borderColor: '#f44336', className: 'fc-day-with-events' },
                    <?php endforeach; ?>
                    <?php foreach ($fechasDisponibles as $fechaDisponible): ?>
                        { start: '<?php echo $fechaDisponible; ?>', backgroundColor: '#4caf50', borderColor: '#4caf50', className: 'fc-day-available' },
                    <?php endforeach; ?>
                ],
                dayCellDidMount: function(info) {
                    if (info.date.toISOString().split('T')[0] === new Date().toISOString().split('T')[0]) {
                        info.el.classList.add('fc-day-today');
                    }
                    if (info.date.getDay() === 0) { // Domingo (0 = Domingo en JavaScript)
                        info.el.classList.add('fc-day-sunday');
                    }
                }
            });
            calendar.render();
        });
    </script>
</body>
</html>