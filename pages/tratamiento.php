<?php
// Conexión a la BD
include '../includes/conexion.php';

// Variable para mostrar mensaje de confirmación o error
$mensaje = "";

// ------------------------------------------------------------------
// 1) PROCESAR FORMULARIO DE AGREGAR TRATAMIENTO (SI LLEGA POR POST)
// ------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($_POST['idtratamiento'])) {
    $tipo_tratamiento = $_POST['tipo_tratamiento'];
    $estado_tratamiento = $_POST['estado_tratamiento'];
    $observacion = $_POST['observacion'];
    $duracion = $_POST['duracion'];

    // Usar declaración preparada para mayor seguridad
    $sql = "INSERT INTO tratamiento 
            (tipo_tratamiento, estado_tratamiento, observacion, duracion) 
            VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $tipo_tratamiento, $estado_tratamiento, $observacion, $duracion);

    if ($stmt->execute()) {
        $mensaje = "Tratamiento registrado correctamente.";
    } else {
        $mensaje = "Error al registrar tratamiento: " . $conn->error;
    }
    $stmt->close();
}

// ------------------------------------------------------------------
// 2) LISTAR TRATAMIENTOS (CON FILTRO DE BÚSQUEDA SI EXISTE)
// ------------------------------------------------------------------
$filtro = "";
if (!empty($_GET['buscar'])) {
    $buscar = trim($_GET['buscar']);
    $buscar = strtolower($buscar); // Convertimos todo a minúsculas para búsqueda insensible a mayúsculas/minúsculas
    $filtro = "WHERE (idtratamiento LIKE ? OR LOWER(tipo_tratamiento) LIKE ?)";
}

$sql = "SELECT * FROM tratamiento $filtro";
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
  <title>Gestión de Tratamientos</title>
  <link rel="stylesheet" href="../includes/assets/patient-style.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet"/>

  <style>
    body {
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: flex-start;
      margin: 0;
      padding-left: 250px; /* Ajusta según el ancho del sidebar (asumiendo 250px para el sidebar) */
      background-color: #f8faf9; /* Fondo claro y suave */
    }

    .patient-container {
      max-width: 1200px;
      margin: 20px auto; /* Margen superior reducido para que esté más arriba, centrado */
      padding: 20px;
      width: 100%;
      background: #ffffff; /* Fondo blanco puro */
      border-radius: 12px; /* Bordes redondeados más suaves */
      border: 1px solid #e2e8f0; /* Borde claro y sutil como en la imagen */
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05), 0 0 0 1px rgba(226, 232, 240, 0.5); /* Sombra sutil y borde claro */
      font-family: 'Roboto', sans-serif;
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
      font-size: 0.9rem;
      color: #2d3748;
      border-bottom: 1px solid #e2e8f0; /* Línea clara para consistencia */
    }

    th {
      background-color: #f7fafc; /* Fondo muy claro para el encabezado */
      font-weight: 500;
    }

    /* Estilos para el estado en la tabla */
    .status {
      padding: 4px 8px;
      border-radius: 4px;
      font-size: 0.9rem;
    }
    .status-activo { 
      background-color: #d1e7dd; 
      color: #0f5132; 
      border: 1px solid #c3e6cb; 
    }
    .status-inactivo { 
      background-color: #f8d7da; 
      color: #842029; 
      border: 1px solid #f5c6cb; 
    }

    /* Botones de acción en la tabla */
    .btn-action {
      margin-right: 5px;
      display: inline-flex;
      justify-content: center;
      align-items: center;
      padding: 8px 12px;
      font-size: 14px;
      border-radius: 8px; /* Bordes redondeados consistentes */
      color: white;
      text-decoration: none;
      white-space: nowrap;
      border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
      transition: background 0.2s ease; /* Transición mínima */
    }
    .btn-edit {
      background-color: #ecc94b; /* Amarillo para Editar */
      color: #333;
    }
    .btn-edit:hover {
      background-color: #d69e2e; /* Amarillo más oscuro */
    }
    .btn-logical-delete {
      background-color: #e53e3e; /* Rojo para Eliminar */
      color: white;
    }
    .btn-logical-delete:hover {
      background-color: #c53030; /* Rojo más oscuro */
    }

    /* Estilos para el formulario de búsqueda y botones */
    .search-form {
      display: flex;
      gap: 10px;
      margin-bottom: 15px;
    }
    .form-control {
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      padding: 8px 12px;
      font-size: 0.9rem;
      color: #2d3748;
      background: #ffffff;
      box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.05);
    }
    .btn-search {
      background: #7E3AF2; /* Violeta suave */
      color: #ffffff;
      border: 1px solid #4a5568;
      border-radius: 8px;
      font-size: 0.9rem;
      padding: 8px 16px;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2);
      transition: background 0.2s ease;
    }
    .btn-search:hover {
      background: #6e2be0; /* Violeta más oscuro */
    }
    .btn-add {
      background: #48bb78; /* Verde claro */
      color: #ffffff;
      border: 1px solid #4a5568;
      border-radius: 8px;
      font-size: 0.9rem;
      padding: 8px 16px;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2);
      transition: background 0.2s ease;
      margin-bottom: 15px;
    }
    .btn-add:hover {
      background: #38a169; /* Verde más oscuro */
    }

    /* Estilos para mensajes de éxito/error */
    .alert {
      border-radius: 8px;
      margin: 15px 0;
      border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
    }

    .alert-success {
      background: #d1e7dd; /* Verde claro para éxito */
      color: #0f5132; /* Texto verde oscuro */
    }

    .alert-danger {
      background: #f8d7da; /* Rojo claro para error */
      color: #842029; /* Texto rojo oscuro */
    }

    /* Estilos para el modal de agregar tratamiento */
    .modal-content {
      border-radius: 12px; /* Bordes redondeados */
      border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
      background: #ffffff; /* Fondo blanco */
    }
    .modal-header {
      background: #63b3ed; /* Azul claro para el encabezado */
      color: #ffffff;
      border-radius: 12px 12px 0 0;
      padding: 12px;
    }
    .modal-title {
      font-size: 1.1rem;
      font-weight: 500;
    }
    .modal-body {
      padding: 15px;
    }
    .modal-body .form-control {
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      padding: 8px 12px;
      font-size: 0.9rem;
      color: #2d3748;
      background: #ffffff;
      box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.05);
    }
    .modal-body .form-control:focus {
      border-color: #63b3ed;
      box-shadow: 0 0 0 3px rgba(99, 179, 237, 0.3);
      outline: none;
    }
    .modal-footer {
      padding: 10px;
      border-top: 1px solid #e2e8f0;
      justify-content: center;
      gap: 10px;
    }
    .btn-primary, .btn-secondary {
      border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
      transition: background 0.2s ease;
    }
    .btn-primary {
      background: #63b3ed; /* Azul claro para Registrar */
      color: #ffffff;
      border-radius: 8px;
      font-size: 0.9rem;
      padding: 8px 16px;
    }
    .btn-primary:hover {
      background: #4299e1; /* Azul más oscuro */
    }
    .btn-secondary {
      background: #a0aec0; /* Gris para Cerrar */
      color: #ffffff;
      border-radius: 8px;
      font-size: 0.9rem;
      padding: 8px 16px;
    }
    .btn-secondary:hover {
      background: #718096; /* Gris más oscuro */
    }

    @media (max-width: 768px) {
      body {
        padding-left: 0; /* Eliminar padding en móviles para evitar problemas con el sidebar */
      }
      .patient-container {
        margin: 10px auto;
        padding: 15px;
      }
      table th, table td {
        padding: 8px;
        font-size: 0.8rem;
      }
      .search-form input[type='text'] {
        padding: 6px 10px;
        font-size: 0.8rem;
      }
      .btn-search, .btn-add, .btn-action {
        font-size: 0.8rem;
        padding: 6px 12px;
      }
      .modal-body .form-control {
        padding: 6px 10px;
        font-size: 0.8rem;
      }
      .modal-title {
        font-size: 1rem;
      }
      .btn-primary, .btn-secondary {
        font-size: 0.8rem;
        padding: 6px 14px;
      }
    }
  </style>
</head>
<body>
  <?php include '../includes/Sidebar.php'; ?>

  <div class="patient-container">
    <h2>Lista de Tratamientos</h2>

    <?php if (!empty($mensaje)): ?>
      <div class="alert alert-success text-center" role="alert">
        <?= htmlspecialchars($mensaje); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <!-- Formulario de búsqueda por ID o Tipo de Tratamiento -->
    <form method="GET" class="search-form">
      <input type="text" name="buscar" placeholder="Buscar por ID o Tipo de Tratamiento" class="form-control">
      <button type="submit" class="btn btn-search">
        <i class="fas fa-search"></i> Buscar
      </button>
    </form>

    <!-- Botón para abrir el modal de agregar -->
    <button type="button" class="btn btn-add" data-bs-toggle="modal" data-bs-target="#modalNuevoTratamiento">
      <i class="fas fa-user-plus"></i> Agregar Tratamiento
    </button>

    <!-- Contenedor de la tabla -->
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Tipo de Tratamiento</th>
            <th>Estado</th>
            <th>Observación</th>
            <th>Duración</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= $row['idtratamiento'] ?></td>
            <td><?= $row['tipo_tratamiento'] ?></td>
            <td>
              <span class="status <?= strtolower($row['estado_tratamiento']) === 'activo' ? 'status-activo' : 'status-inactivo' ?>">
                <?= $row['estado_tratamiento'] ?>
              </span>
            </td>
            <td><?= $row['observacion'] ?></td>
            <td><?= $row['duracion'] ?></td>
            <td>
              <div class="btn-container">
                <a href="editar_tratamiento.php?id=<?= $row['idtratamiento'] ?>" class="btn-action btn-edit" title="Editar">
                  <i class="fas fa-edit"></i> Editar
                </a>
                <a href="eliminar_tratamiento.php?id=<?= $row['idtratamiento'] ?>" 
                   class="btn-action btn-logical-delete" 
                   title="Eliminar">
                  <i class="fas fa-trash-alt"></i> Eliminar
                </a>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- MODAL PARA AGREGAR TRATAMIENTO -->
  <div class="modal fade" id="modalNuevoTratamiento" tabindex="-1" aria-labelledby="modalNuevoTratamientoLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalNuevoTratamientoLabel">Registrar Nuevo Tratamiento</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <form method="POST" action="">
            <div class="mb-3">
              <label>Tipo de Tratamiento:</label>
              <input type="text" name="tipo_tratamiento" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Estado del Tratamiento:</label>
              <input type="text" name="estado_tratamiento" class="form-control" value="Activo" required>
            </div>
            <div class="mb-3">
              <label>Observación:</label>
              <input type="text" name="observacion" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Duración:</label>
              <input type="text" name="duracion" class="form-control" required>
            </div>
            <div class="d-grid gap-2">
              <button type="submit" class="btn btn-primary">Registrar</button>
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- BOOTSTRAP JS -->
  <script 
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
  ></script>
</body>
</html>