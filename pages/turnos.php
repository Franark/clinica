<?php
// Conexión a la BD
include '../includes/conexion.php';

// Variable para mostrar mensaje de confirmación o error
$mensaje = "";

// ------------------------------------------------------------------
// 1) PROCESAR FORMULARIO DE AGREGAR TURNO (SI LLEGA POR POST)
// ------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['agregar_turno'])) {
    // Datos del turno
    $fecha_hora = $_POST['fecha_hora'];
    $estado_turno = $_POST['estado_turno']; // Será "Activo" por defecto y readonly
    $tipo_turno = $_POST['tipo_turno']; // Ahora es un campo de texto
    $nombre_apellido = $_POST['nombre_apellido'];
    $dni = $_POST['dni'];

    // Buscar o crear persona basada en nombre y DNI (CUIL)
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
        // Persona no existe, crearla
        $sqlInsertPersona = "INSERT INTO persona (apepnom, cuil, direccion, fec_nac, genero, num_celular) 
                            VALUES (?, ?, 'Sin dirección', '2000-01-01', 'Sin género', 0)";
        $stmtInsertPersona = $conn->prepare($sqlInsertPersona);
        $stmtInsertPersona->bind_param("ss", $nombre_apellido, $dni);
        if ($stmtInsertPersona->execute()) {
            $idPersona = $conn->insert_id;
        } else {
            $mensaje = "Error al crear persona: " . $conn->error;
            header("Location: turnos.php?mensaje=" . urlencode($mensaje));
            exit();
        }
    }

    // Insertar o actualizar tipo_turno si es necesario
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

    // Insertar turno
    $sqlTurno = "INSERT INTO turno (fecha_hora, estado_turno, tipo_turno_id_tipo, idPersona) 
                 VALUES (?, 'Activo', ?, ?)";
    $stmtTurno = $conn->prepare($sqlTurno);
    $stmtTurno->bind_param("sii", $fecha_hora, $tipo_turno_id_tipo, $idPersona);

    if ($stmtTurno->execute()) {
        $mensaje = "Turno registrado correctamente.";
        header("Location: turnos.php?mensaje=" . urlencode($mensaje));
        exit();
    } else {
        $mensaje = "Error al registrar turno: " . $conn->error;
        header("Location: turnos.php?mensaje=" . urlencode($mensaje));
        exit();
    }
}

// ------------------------------------------------------------------
// 2) LISTAR TURNOS (CON FILTRO DE BÚSQUEDA SI EXISTE)
// ------------------------------------------------------------------
$filtro = "";
if (!empty($_GET['buscar'])) {
    $buscar = trim($_GET['buscar']); // Eliminamos espacios extra
    $buscar = strtolower($buscar); // Convertimos todo a minúsculas

    // Separamos por espacios para mejorar la búsqueda en nombres compuestos
    $palabras = explode(" ", $buscar);
    $condiciones = [];

    foreach ($palabras as $palabra) {
        $condiciones[] = "LOWER(tt.tipo_turno) LIKE ? OR LOWER(p.apepnom) LIKE ?";
    }

    $filtro = "WHERE " . implode(" OR ", $condiciones);
}

$sql = "SELECT 
          t.idTurno, 
          t.fecha_hora, 
          t.estado_turno, 
          tt.tipo_turno, 
          p.apepnom AS nombre_persona 
        FROM turno t
        INNER JOIN tipo_turno tt ON t.tipo_turno_id_tipo = tt.id_tipo
        INNER JOIN persona p ON t.idPersona = p.idPersona
        $filtro
        ORDER BY t.idTurno ASC"; // Orden ascendente para que los IDs comiencen desde 1

$stmtLista = $conn->prepare($sql);

// Bind params para el filtro si existe
if (!empty($filtro)) {
    $params = [];
    $types = "";
    foreach ($palabras as $palabra) {
        $params[] = "%$palabra%"; // Tipo de Turno
        $params[] = "%$palabra%"; // Nombre Persona
        $types .= "ss";
    }
    $stmtLista->bind_param($types, ...$params);
}

$stmtLista->execute();
$result = $stmtLista->get_result();

if ($result === false) {
    $mensaje = "Error en la consulta de turnos: " . $conn->error;
    echo "<div class='alert alert-danger text-center'>$mensaje</div>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Lista de Turnos</title>

    <!-- Estilo propio (ajusta la ruta si es necesario) -->
    <link rel="stylesheet" href="http://localhost/tobi/includes/assets/patient-style.css" />

    <!-- BOOTSTRAP 5 CSS (CDN) -->
    <link 
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    >

    <!-- Íconos de Font Awesome (opcional) -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>

    <!-- Fuente Roboto (opcional) -->
    <link
        href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap"
        rel="stylesheet"
    />
    <style>
        body {
            background-color: #f5f7fa;
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            min-height: 100vh;
            justify-content: center;
            align-items: center;
        }
        .patient-container {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            padding: 20px;
            width: 100%;
            max-width: 1200px; /* Limita el ancho máximo para que se vea centrado */
        }
        @media (max-width: 768px) {
            .patient-container {
                padding: 15px;
                margin: 10px;
            }
        }
    </style>
</head>
<body>

  <!-- Incluye tu Sidebar (ajusta ruta si corresponde) -->
  <?php include '../includes/Sidebar_secretario.php'; ?>

  <div class="patient-container">

    <h2>Lista de Turnos</h2>

    <!-- Si quieres mostrar un mensaje de éxito/error -->
    <?php if (!empty($mensaje)): ?>
      <div class="alert alert-info alert-dismissible fade show" role="alert">
        <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <!-- Formulario de búsqueda -->
    <form method="GET" class="search-form">
      <input 
        type="text" 
        name="buscar" 
        placeholder="Buscar por Tipo de Turno o Nombre de la Persona" 
        value="<?php echo isset($_GET['buscar']) ? htmlspecialchars($_GET['buscar']) : ''; ?>"
      />
      <button type="submit" class="btn btn-search">
        <i class="fas fa-search"></i> Buscar
      </button>
    </form>

    <!-- BOTÓN que abre el modal (pop-up) PARA AGREGAR TURNO -->
    <button 
      type="button" 
      class="btn btn-add" 
      data-bs-toggle="modal" 
      data-bs-target="#modalNuevoTurno"
    >
      <i class="fas fa-calendar-plus"></i> Agregar Turno
    </button>

    <!-- Contenedor de la tabla -->
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Fecha y Hora</th>
            <th>Estado</th>
            <th>Tipo de Turno</th>
            <th>Nombre Persona</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
          <?php 
            // Determinamos la clase del badge según el estado con paréntesis explícitos para PHP 5.x
            $estado = strtolower($row['estado_turno']);
            $estadoClase = ($estado === 'activo') ? 'activo' : 
                          (($estado === 'pendiente') ? 'pendiente' : 'inactivo');
          ?>
          <tr>
            <td><?= htmlspecialchars($row['idTurno']) ?></td>
            <td><?= htmlspecialchars($row['fecha_hora']) ?></td>
            <td>
              <!-- Badge para el estado: 'Activo' (verde), 'Pendiente' (verde claro), 'Otro' (rojo) -->
              <span class="status <?= $estadoClase ?>">
                <?= ucfirst($row['estado_turno']) ?>
              </span>
            </td>
            <td><?= htmlspecialchars($row['tipo_turno']) ?></td>
            <td><?= htmlspecialchars($row['nombre_persona']) ?></td>
            <td>
              <!-- Botones de acción con íconos y texto (solo "Editar" y "Eliminar") -->
              <a 
                href="editar_turno.php?id=<?= htmlspecialchars($row['idTurno']) ?>" 
                class="btn-action btn-edit" 
                title="Editar"
              >
                <i class="fas fa-edit"></i> Editar
              </a>
              <a 
                href="eliminar_turno.php?id=<?= htmlspecialchars($row['idTurno']) ?>" 
                class="btn-action btn-delete" 
                title="Eliminar"
              >
                <i class="fas fa-trash-alt"></i> Eliminar
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div> <!-- fin .table-container -->
  </div> <!-- fin .patient-container -->


  <!-- MODAL (POP-UP) PARA AGREGAR TURNO -->
  <div 
    class="modal fade" 
    id="modalNuevoTurno" 
    tabindex="-1" 
    aria-labelledby="modalNuevoTurnoLabel" 
    aria-hidden="true"
  >
    <div class="modal-dialog modal-lg">
      <div class="modal-content" style="border-radius: 10px; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);">

        <!-- Encabezado del modal -->
        <div class="modal-header" style="border-bottom: 1px solid #dee2e6;">
          <h5 class="modal-title" id="modalNuevoTurnoLabel" style="font-size: 1.5em; font-weight: 500;">
            Registrar Nuevo Turno
          </h5>
          <button 
            type="button" 
            class="btn-close" 
            data-bs-dismiss="modal" 
            aria-label="Close"
          ></button>
        </div>

        <!-- Cuerpo del modal (formulario) -->
        <div class="modal-body">
          <form method="POST" action="">
            <input type="hidden" name="agregar_turno" value="1">

            <div class="mb-3">
              <label for="fecha_hora" style="font-weight: 500;">Fecha y Hora:</label>
              <input type="datetime-local" name="fecha_hora" id="fecha_hora" class="form-control" required style="border-radius: 5px; padding: 10px;">
            </div>
            <div class="mb-3">
              <label for="estado_turno" style="font-weight: 500;">Estado del Turno:</label>
              <input type="text" name="estado_turno" id="estado_turno" class="form-control" value="Activo" readonly required style="border-radius: 5px; padding: 10px; background-color: #f8f9fa;">
            </div>
            <div class="mb-3">
              <label for="tipo_turno" style="font-weight: 500;">Tipo de Turno:</label>
              <input type="text" name="tipo_turno" id="tipo_turno" class="form-control" placeholder="Ej: Consulta Médica" required style="border-radius: 5px; padding: 10px;">
            </div>
            <div class="mb-3">
              <label for="nombre_apellido" style="font-weight: 500;">Nombre y Apellido:</label>
              <input type="text" name="nombre_apellido" id="nombre_apellido" class="form-control" placeholder="Ej: Juan Pérez" required style="border-radius: 5px; padding: 10px; border: 2px solid #90CAF9;">
            </div>
            <div class="mb-3">
              <label for="dni" style="font-weight: 500;">DNI (CUIL):</label>
              <input type="text" name="dni" id="dni" class="form-control" placeholder="Ej: 20-12345678-9" required style="border-radius: 5px; padding: 10px; border: 2px solid #90CAF9;">
            </div>

            <div class="modal-footer" style="border-top: 1px solid #dee2e6;">
              <button 
                type="button" 
                class="btn btn-secondary" 
                data-bs-dismiss="modal" style="background-color: #6c757d; color: #fff; border-radius: 5px; padding: 10px 20px;"
              >
                Cerrar
              </button>
              <button type="submit" class="btn btn-primary" style="background-color: #1976D2; color: #fff; border-radius: 5px; padding: 10px 20px;">
                Registrar
              </button>
            </div>
          </form>
        </div> <!-- Fin .modal-body -->
      </div> <!-- Fin .modal-content -->
    </div> <!-- Fin .modal-dialog -->
  </div> <!-- Fin .modal (pop-up) -->


  <!-- BOOTSTRAP 5 JS (CDN) -->
  <script 
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
  ></script>
</body>
</html>