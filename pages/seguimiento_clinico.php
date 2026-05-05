<?php
// Conexión a la BD
include '../includes/conexion.php';

// Variable para mostrar mensaje de confirmación o error
$mensaje = "";

// ------------------------------------------------------------------
// 1) PROCESAR FORMULARIO DE AGREGAR SEGUIMIENTO (SI LLEGA POR POST)
// ------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Depuración: Verifica los datos enviados (comentar para producción)
    // var_dump($_POST);
    
    $num_sesion = trim($_POST['num_sesion'] ?? '');
    $fecha = trim($_POST['fecha'] ?? '');
    $hora_inicio = trim($_POST['hora_inicio'] ?? '00:00');
    $hora_fin = trim($_POST['hora_fin'] ?? '00:00');
    $objetivo_consulta = trim($_POST['objetivo_consulta'] ?? '');
    $conclusion_consulta = trim($_POST['conclusion_consulta'] ?? '');
    $avance_paciente = trim($_POST['avance_paciente'] ?? '');
    $persona_idPersona = trim($_POST['persona_idPersona'] ?? '');

    // Validar que los campos obligatorios no estén vacíos
    if (empty($num_sesion) || empty($fecha) || empty($hora_inicio) || empty($hora_fin) || empty($objetivo_consulta) || empty($conclusion_consulta) || empty($avance_paciente) || empty($persona_idPersona)) {
        $mensaje = "Todos los campos son obligatorios. Por favor, complete el formulario.";
    } else {
        // Verificar si persona_idPersona existe y está activo en la tabla persona
        $sqlCheckPersona = "SELECT idPersona FROM persona p 
                           JOIN paciente pac ON p.idPersona = pac.persona_paciente_idPersona 
                           WHERE p.idPersona = ? AND pac.estado_paciente = 'Activo'";
        $stmtCheck = $conn->prepare($sqlCheckPersona);
        if ($stmtCheck === false) {
            $mensaje = "Error al verificar el paciente: " . $conn->error;
        } else {
            $stmtCheck->bind_param("i", $persona_idPersona);
            $stmtCheck->execute();
            $resultCheck = $stmtCheck->get_result();

            if ($resultCheck->num_rows == 0) {
                $mensaje = "El paciente con ID $persona_idPersona no existe o no está activo. Por favor, selecciona un paciente válido.";
            } else {
                // Asegurarse de que num_sesion no sea una cadena vacía y tenga un valor válido
                if (strlen($num_sesion) === 0 || $num_sesion === '0') {
                    $mensaje = "El número de sesión no puede estar vacío o ser 0. Por favor, ingresa un valor como 'Sesión 1', 'Sesión 2', etc.";
                } else {
                    // Formatear las horas en HH:MM:SS
                    $hora_inicio_formatted = date('H:i:s', strtotime($hora_inicio));
                    $hora_fin_formatted = date('H:i:s', strtotime($hora_fin));

                    // Depuración: Verifica los valores formateados (comentar para producción)
                    // var_dump($num_sesion, $hora_inicio_formatted, $hora_fin_formatted);

                    // Usar declaración preparada para mayor seguridad (evitar inyección SQL)
                    $sql = "INSERT INTO seguimiento_consulta 
                            (Num_sesion, Fecha, Hora_inicio, Hora_fin, Objetivo_consulta, conclusion_consulta, Avance_paciente, persona_idPersona) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    
                    if ($stmt === false) {
                        $mensaje = "Error al preparar la consulta: " . $conn->error;
                    } else {
                        $stmt->bind_param("ssssssss", $num_sesion, $fecha, $hora_inicio_formatted, $hora_fin_formatted, $objetivo_consulta, $conclusion_consulta, $avance_paciente, $persona_idPersona);

                        if ($stmt->execute()) {
                            $mensaje = "Seguimiento registrado correctamente.";
                        } else {
                            $mensaje = "Error al registrar seguimiento: " . $conn->error . " (SQL: " . $sql . ")";
                        }
                        $stmt->close();
                    }
                }
            }
            $stmtCheck->close();
        }
    }
}

// ------------------------------------------------------------------
// 2) LISTAR SEGUIMIENTOS CLÍNICOS (CON FILTRO DE BÚSQUEDA SI EXISTE)
// ------------------------------------------------------------------
// Obtener la lista de pacientes para el dropdown
$pacientes = [];
$sqlPacientes = "SELECT p.idPersona, p.apepnom 
                 FROM persona p 
                 JOIN paciente pac ON p.idPersona = pac.persona_paciente_idPersona 
                 WHERE pac.estado_paciente = 'Activo'";
$resultPacientes = $conn->query($sqlPacientes);
while ($row = $resultPacientes->fetch_assoc()) {
    $pacientes[$row['idPersona']] = $row['apepnom'];
}

$filtro = "";
if (!empty($_GET['buscar'])) {
    $buscar = trim($_GET['buscar']);
    $buscar = strtolower($buscar);
    $filtro = "WHERE LOWER(p.apepnom) LIKE ? OR s.Num_sesion LIKE ?";
}

// Preparar la consulta con parámetros para seguridad
$sql = "SELECT 
          s.id_seguimiento,
          s.Num_sesion,
          s.Fecha,
          s.Hora_inicio,
          s.Hora_fin,
          s.Objetivo_consulta,
          s.conclusion_consulta,
          s.Avance_paciente,
          p.apepnom AS nombre_paciente,
          e.nombre_escuela AS escuela
        FROM seguimiento_consulta s
        INNER JOIN persona p ON s.persona_idPersona = p.idPersona
        LEFT JOIN escolaridad e ON s.escolaridad_id_escolaridad = e.id_escolaridad
        $filtro
        ORDER BY s.id_seguimiento ASC";

if (!empty($_GET['buscar'])) {
    $buscar_param = "%" . $buscar . "%";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $buscar_param, $buscar_param);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Gestión de Seguimiento Clínico</title>
  <link rel="stylesheet" href="http://localhost/tobi/includes/assets/patient-style.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet"/>

  <style>
    /* Contenedor principal */
    .patient-container {
      background: #fff;
      border-radius: 10px;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
      padding: 20px;
      margin: 100px auto 20px;
      width: 90%;
      max-width: 1300px;
    }

    /* Botones de acción */
    .btn-action {
      padding: 6px 12px;
      border-radius: 5px;
      text-decoration: none;
      font-size: 14px;
      margin-right: 5px;
      display: inline-block;
    }
    .btn-edit {
      background-color: #ffeb3b;
      color: #333;
      border: 1px solid #ffd600;
    }
    .btn-edit:hover {
      background-color: #fdd835;
      border-color: #f9a825;
    }

    /* Tabla */
    .table-container {
      overflow-x: auto;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 20px;
    }
    th, td {
      padding: 12px;
      text-align: left;
      border-bottom: 1px solid #ddd;
    }
    th {
      background-color: #f5f7fa;
      font-weight: 500;
      color: #333;
    }
    tr:nth-child(even) {
      background-color: #f9f9f9;
    }
    tr:hover {
      background-color: #f5f5f5;
    }

    /* Formulario de búsqueda */
    .search-form {
      display: flex;
      gap: 10px;
      margin-bottom: 20px;
    }
    .search-form input {
      flex-grow: 1;
      padding: 8px;
      border: 1px solid #ccc;
      border-radius: 5px;
      font-size: 14px;
    }
    .btn-search {
      background-color: #9c27b0;
      color: #fff;
      border: none;
      border-radius: 5px;
      padding: 8px 16px;
      cursor: pointer;
    }
    .btn-search:hover {
      background-color: #7b1fa2;
    }
    .btn-add {
      background-color: #4caf50;
      color: #fff;
      border: none;
      border-radius: 5px;
      padding: 8px 16px;
      cursor: pointer;
      margin-bottom: 20px;
    }
    .btn-add:hover {
      background-color: #388e3c;
    }
    .btn-add i {
      margin-right: 8px;
    }

    /* Mensajes de éxito/error */
    .alert {
      border-radius: 8px;
      margin-top: 15px;
      margin-bottom: 15px;
    }

    /* Modal */
    .modal-content {
      border-radius: 10px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    }
    .modal-header {
      border-bottom: 1px solid #dee2e6;
    }
    .modal-title {
      font-size: 1.5em;
      font-weight: 500;
    }
    .modal-body .form-control {
      border-radius: 5px;
      padding: 10px;
      border: 1px solid #ccc;
    }
    .modal-footer {
      border-top: 1px solid #dee2e6;
      justify-content: center;
      gap: 10px;
    }
    .btn-primary, .btn-secondary {
      border-radius: 5px;
      padding: 10px 20px;
    }
    .btn-primary {
      background-color: #1976D2;
      color: #fff;
    }
    .btn-primary:hover {
      background-color: #1565c0;
    }
    .btn-secondary {
      background-color: #6c757d;
      color: #fff;
    }
    .btn-secondary:hover {
      background-color: #5a6268;
    }

    @media (max-width: 768px) {
      .patient-container {
        padding: 15px;
        margin: 50px auto 10px;
      }
      .search-form {
        flex-direction: column;
        gap: 5px;
      }
      .search-form input, .btn-search, .btn-add {
        width: 100%;
      }
      th, td {
        padding: 8px;
        font-size: 12px;
      }
      .btn-action {
        padding: 4px 10px;
        font-size: 12px;
      }
      .modal-body .form-control {
        padding: 8px;
        font-size: 12px;
      }
      .modal-title {
        font-size: 1.2em;
      }
      .btn-primary, .btn-secondary {
        font-size: 12px;
        padding: 8px 16px;
      }
    }
  </style>
</head>
<body>
  <?php include '../includes/Sidebar.php'; ?>

  <div class="patient-container">
    <h2>Lista de Seguimientos Clínicos</h2>

    <?php if (!empty($mensaje)): ?>
      <div class="alert alert-info alert-dismissible fade show" role="alert">
        <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <!-- Formulario de búsqueda -->
    <form method="GET" class="search-form">
      <input type="text" name="buscar" placeholder="Buscar por Nombre o Nº Sesión" />
      <button type="submit" class="btn btn-search">
        <i class="fas fa-search"></i> Buscar
      </button>
    </form>

    <!-- Botón para abrir el modal de agregar -->
    <button type="button" class="btn btn-add" data-bs-toggle="modal" data-bs-target="#modalNuevoSeguimiento">
      <i class="fas fa-user-plus"></i> Agregar Seguimiento
    </button>

    <!-- Contenedor de la tabla -->
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Nº Sesión</th>
            <th>Fecha</th>
            <th>Hora Inicio</th>
            <th>Hora Fin</th>
            <th>Objetivo</th>
            <th>Conclusión</th>
            <th>Avance</th>
            <th>Paciente</th>
            <th>Escuela</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['id_seguimiento']) ?></td>
            <td><?= htmlspecialchars($row['Num_sesion']) ?></td>
            <td><?= htmlspecialchars($row['Fecha']) ?></td>
            <td><?= substr($row['Hora_inicio'], 0, 5) ?></td> <!-- Mostrar solo HH:MM -->
            <td><?= substr($row['Hora_fin'], 0, 5) ?></td> <!-- Mostrar solo HH:MM -->
            <td><?= htmlspecialchars($row['Objetivo_consulta']) ?></td>
            <td><?= htmlspecialchars($row['conclusion_consulta']) ?></td>
            <td><?= htmlspecialchars($row['Avance_paciente']) ?></td>
            <td><?= htmlspecialchars($row['nombre_paciente']) ?></td>
            <td><?= htmlspecialchars($row['escuela'] ?? 'Sin datos') ?></td>
            <td>
              <a href="editar_seguimiento.php?id=<?= $row['id_seguimiento'] ?>" class="btn-action btn-edit" title="Editar">
                <i class="fas fa-edit"></i> Editar
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Modal para Agregar Nuevo Seguimiento -->
  <div class="modal fade" id="modalNuevoSeguimiento" tabindex="-1" aria-labelledby="modalNuevoSeguimientoLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalNuevoSeguimientoLabel">Registrar Nuevo Seguimiento</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <form method="POST" action="">
            <div class="mb-3">
              <label>Selecciona un Paciente</label>
              <select name="persona_idPersona" class="form-control" required>
                <?php foreach ($pacientes as $id => $nombre): ?>
                  <option value="<?= htmlspecialchars($id); ?>"><?= htmlspecialchars($nombre); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label>Nº Sesión:</label>
              <input type="text" name="num_sesion" class="form-control" placeholder="Ej: Sesión 1" required>
            </div>
            <div class="mb-3">
              <label>Fecha:</label>
              <input type="date" name="fecha" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Hora Inicio:</label>
              <input type="time" name="hora_inicio" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Hora Fin:</label>
              <input type="time" name="hora_fin" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Objetivo Consulta:</label>
              <input type="text" name="objetivo_consulta" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Conclusión Consulta:</label>
              <input type="text" name="conclusion_consulta" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Avance Paciente:</label>
              <input type="text" name="avance_paciente" class="form-control" required>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
              <button type="submit" class="btn btn-primary">Registrar</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- BOOTSTRAP JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>