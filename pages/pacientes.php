<?php
// Conexión a la BD
include '../includes/conexion.php';

// Variable para mostrar mensaje de confirmación o error (opcional)
$mensaje = "";

// ------------------------------------------------------------------
// 1) PROCESAR FORMULARIO DE AGREGAR PACIENTE (SI LLEGA POR POST)
// ------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Datos de persona
    $nombre          = $_POST['nombre'];
    $cuil            = $_POST['cuil'];
    $fec_nac         = $_POST['fec_nac'];
    $genero          = $_POST['genero'];
    $direccion       = $_POST['direccion'];
    $num_celular     = $_POST['num_celular'];

    // Datos de paciente
    $estado_paciente     = $_POST['estado_paciente'];
    $grupo_sanguineo     = $_POST['grupo_sanguineo'];
    $alergias            = $_POST['alergias'];
    $medicacion_actual   = $_POST['medicacion_actual'];
    $antecedentes_medicos= $_POST['antecedentes_medicos'];

    // Insertar en persona
    $sqlPersona = "INSERT INTO persona (direccion, apepnom, cuil, fec_nac, genero, num_celular) 
                   VALUES ('$direccion', '$nombre', '$cuil', '$fec_nac', '$genero', '$num_celular')";

    if ($conn->query($sqlPersona) === TRUE) {
        $persona_id = $conn->insert_id;

        // Insertar en paciente
        $sqlPaciente = "INSERT INTO paciente 
                        (fecha_alta, estado_paciente, grupo_sanguineo, alergias, medicacion_actual, antecedentes_medicos, persona_paciente_idPersona) 
                        VALUES (NOW(), '$estado_paciente', '$grupo_sanguineo', '$alergias', '$medicacion_actual', '$antecedentes_medicos', '$persona_id')";

        if ($conn->query($sqlPaciente) === TRUE) {
            $mensaje = "Paciente registrado correctamente.";
        } else {
            $mensaje = "Error al registrar paciente: " . $conn->error;
        }
    } else {
        $mensaje = "Error al registrar persona: " . $conn->error;
    }
}

// ------------------------------------------------------------------
// 2) LISTAR PACIENTES (CON FILTRO DE BÚSQUEDA SI EXISTE)
// ------------------------------------------------------------------
$filtro = "";
if (!empty($_GET['buscar'])) {
    $buscar = trim($_GET['buscar']); // Eliminamos espacios extra
    $buscar = strtolower($buscar); // Convertimos todo a minúsculas

    // Separamos por espacios para mejorar la búsqueda en nombres compuestos
    $palabras = explode(" ", $buscar);
    $condiciones = [];

    foreach ($palabras as $palabra) {
        $condiciones[] = "LOWER(pe.apepnom) LIKE '%$palabra%'";
    }

    $filtro = "WHERE (" . implode(" AND ", $condiciones) . " OR pe.cuil LIKE '%$buscar%')";
}

$sql = "SELECT 
          p.id_paciente, 
          p.fecha_alta, 
          p.estado_paciente, 
          p.grupo_sanguineo, 
          p.alergias, 
          p.medicacion_actual, 
          p.antecedentes_medicos, 
          pe.apepnom AS nombre_completo, 
          pe.cuil AS cuil
        FROM paciente p
        INNER JOIN persona pe ON p.persona_paciente_idPersona = pe.idPersona
        $filtro";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Gestión de Pacientes</title>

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
  >

  <!-- Estilos personalizados para centrar y ajustar la tabla -->
  <style>
    body {
      min-height: 100vh;
      display: flex;
      justify-content: center; /* Centra horizontalmente */
      align-items: flex-start; /* Alinea al inicio (arriba) para subirlo más */
      margin: 0;
      padding-left: 250px; /* Ajusta según el ancho del sidebar (asumiendo 250px para el sidebar) */
    }

    .patient-container {
      max-width: 1200px;
      margin: 10px auto; /* Margen superior reducido a 10px para que esté más arriba, centrado horizontalmente */
      padding: 20px;
      width: 100%;
    }

    .table-container {
      overflow-x: auto;
      margin-top: 20px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th, td {
      padding: 10px;
      text-align: left;
    }

    .btn-action {
      margin-right: 5px;
    }

    /* Estilo opcional para el sidebar (ajusta según tu Sidebar.php) */
    .sidebar {
      position: fixed;
      left: 0;
      top: 0;
      height: 100vh;
      width: 250px; /* Ajusta según el ancho real de tu sidebar */
      background-color: #e3f2fd; /* Color azul claro como en la imagen */
      padding: 20px;
      z-index: 1000;
    }
  </style>
</head>
<body>

  <!-- Sidebar (ajusta según tu Sidebar.php) -->
  <div class="sidebar">
    <?php include '../includes/Sidebar.php'; ?>
  </div>

  <div class="patient-container">

    <h2>Lista de Pacientes</h2>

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
        placeholder="Buscar por Nombre o Cuit" 
        class="form-control"
      />
      <button type="submit" class="btn btn-search">
        <i class="fas fa-search"></i> Buscar
      </button>
    </form>

    <!-- BOTÓN que abre el modal (pop-up) PARA AGREGAR PACIENTE -->
    <button 
      type="button" 
      class="btn btn-add" 
      data-bs-toggle="modal" 
      data-bs-target="#modalNuevoPaciente"
    >
      <i class="fas fa-user-plus"></i> Agregar Paciente
    </button>

    <!-- Contenedor de la tabla -->
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Fecha de Alta</th>
            <th>Estado</th>
            <th>Grupo Sanguíneo</th>
            <th>Alergias</th>
            <th>Medicación Actual</th>
            <th>Antecedentes Médicos</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
          <?php 
            // Convertimos el estado_paciente a minúsculas para asignar la clase correcta
            $estadoClase = (strtolower($row['estado_paciente']) === 'activo') ? 'activo' : 'inactivo';
          ?>
          <tr>
            <td><?= $row['id_paciente'] ?></td>
            <td><?= $row['fecha_alta'] ?></td>
            <td>
              <!-- Badge para el estado: 'activo' o 'inactivo' -->
              <span class="status <?= $estadoClase ?>">
                <?= ucfirst($row['estado_paciente']) ?>
              </span>
            </td>
            <td><?= $row['grupo_sanguineo'] ?></td>
            <td><?= $row['alergias'] ?></td>
            <td><?= $row['medicacion_actual'] ?></td>
            <td><?= $row['antecedentes_medicos'] ?></td> <!-- Solo texto aquí -->
            <td>
              <!-- Botones de acción con íconos y texto -->
              <a 
                href="ver_paciente.php?id=<?= $row['id_paciente'] ?>" 
                class="btn-action btn-view" 
                title="Ver"
              >
                <i class="fas fa-eye"></i> Ver
              </a>
              <a 
                href="editar_paciente.php?id=<?= $row['id_paciente'] ?>" 
                class="btn-action btn-edit" 
                title="Editar"
              >
                <i class="fas fa-edit"></i> Editar
              </a>
              <a 
                href="eliminar_paciente.php?id=<?= $row['id_paciente'] ?>" 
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


  <!-- MODAL (POP-UP) PARA AGREGAR PACIENTE -->
  <div 
    class="modal fade" 
    id="modalNuevoPaciente" 
    tabindex="-1" 
    aria-labelledby="modalNuevoPacienteLabel" 
    aria-hidden="true"
  >
    <div class="modal-dialog modal-lg">
      <div class="modal-content">

        <!-- Encabezado del modal -->
        <div class="modal-header">
          <h5 class="modal-title" id="modalNuevoPacienteLabel">
            Registrar Nuevo Paciente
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

            <h5>Datos Personales</h5>
            <div class="mb-3">
              <label>Nombre y Apellido:</label>
              <input type="text" name="nombre" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Cuil:</label>
              <input type="text" name="cuil" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Fecha de Nacimiento:</label>
              <input type="date" name="fec_nac" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Género:</label>
              <input type="text" name="genero" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Dirección:</label>
              <input type="text" name="direccion" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Teléfono:</label>
              <input type="text" name="num_celular" class="form-control" required>
            </div>

            <hr>
            <h5>Datos del Paciente</h5>
            <div class="mb-3">
              <label>Estado:</label>
              <input type="text" name="estado_paciente" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Grupo Sanguíneo:</label>
              <input type="text" name="grupo_sanguineo" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Alergias:</label>
              <input type="text" name="alergias" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Medicación Actual:</label>
              <input type="text" name="medicacion_actual" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Antecedentes Médicos:</label>
              <input type="text" name="antecedentes_medicos" class="form-control" required>
            </div>

            <div class="modal-footer">
              <button 
                type="button" 
                class="btn btn-secondary" 
                data-bs-dismiss="modal"
              >
                Cerrar
              </button>
              <button type="submit" class="btn btn-primary">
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