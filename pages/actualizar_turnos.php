<?php
// Conexión a la BD
include '../includes/conexion.php';

// Obtener todos los turnos activos
$sqlTurnos = "SELECT 
                t.idTurno, 
                t.fecha_hora, 
                t.estado_turno, 
                tt.tipo_turno, 
                p.apepnom AS nombre_persona 
              FROM turno t
              INNER JOIN tipo_turno tt ON t.tipo_turno_id_tipo = tt.id_tipo
              INNER JOIN persona p ON t.idPersona = p.idPersona
              WHERE t.estado_turno = 'Activo'
              ORDER BY t.fecha_hora ASC";
$resultTurnos = $conn->query($sqlTurnos);

if ($resultTurnos && $resultTurnos->num_rows > 0) {
    while ($turno = $resultTurnos->fetch_assoc()) {
        echo '<div class="patient-item">';
        echo '  <div class="patient-avatar">';
        echo '    ' . substr(htmlspecialchars($turno['nombre_persona']), 0, 1);
        echo '  </div>';
        echo '  <div class="patient-details">';
        echo '    <strong>' . htmlspecialchars($turno['nombre_persona']) . '</strong><br>';
        echo '    ' . date('M d, Y', strtotime($turno['fecha_hora'])) . ' - ';
        echo '    ' . date('h:i A', strtotime($turno['fecha_hora']));
        echo '  </div>';
        echo '</div>';
    }
} else {
    echo '<p>No hay turnos activos registrados.</p>';
}
?>