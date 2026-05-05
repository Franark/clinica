<?php
// Conexión a la BD
include '../includes/conexion.php';

// Variable para mostrar mensaje de confirmación o error (opcional)
$mensaje = "";

// ------------------------------------------------------------------
// 1) PROCESAR FORMULARIO DE AGREGAR HISTORIAL CLÍNICO (SI LLEGA POR POST)
// ------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_persona               = $_POST['id_persona'];
    $fecha_creacion           = $_POST['fecha_creacion'];
    $evaluacion_inicial       = $_POST['evaluacion_inicial'];
    $motivo_consulta          = $_POST['motivo_consulta'];
    $diagnostico              = $_POST['diagnostico'];
    $objetivos_terapeuticos   = $_POST['objetivos_terapeuticos'];
    $observaciones_generales  = $_POST['observaciones_generales'];
    $fecha_ultima_actualizacion_hc = date("Y-m-d");

    // Usar declaración preparada para mayor seguridad
    $sqlHistorial = "INSERT INTO historial_clinico 
        (fecha_creacion, evaluacion_inicial, motivo_consulta, diagnostico, 
         objetivos_terapeuticos, observaciones_generales, fecha_ultima_actualizacion_hc, id_persona)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sqlHistorial);
    $stmt->bind_param("sssssssi", $fecha_creacion, $evaluacion_inicial, $motivo_consulta, $diagnostico, $objetivos_terapeuticos, $observaciones_generales, $fecha_ultima_actualizacion_hc, $id_persona);

    if ($stmt->execute()) {
        $mensaje = "Historial clínico registrado correctamente.";
    } else {
        $mensaje = "Error al registrar historial clínico: " . $conn->error;
    }
    $stmt->close();
}

// ------------------------------------------------------------------
// 2) LISTAR HISTORIAL CLÍNICO (CON FILTRO DE BÚSQUEDA POR ID Y NOMBRE DEL PACIENTE)
// ------------------------------------------------------------------
$filtro = "";
if (!empty($_GET['buscar'])) {
    $buscar = trim($_GET['buscar']);
    $buscar = strtolower($buscar); // Convertimos todo a minúsculas para búsqueda insensible a mayúsculas/minúsculas
    $filtro = "WHERE (h.idhistorial_clinico LIKE ? OR LOWER(p.apepnom) LIKE ?)";
}

// Preparar la consulta con parámetros para seguridad
$sql = "SELECT 
          h.idhistorial_clinico,
          h.fecha_creacion,
          h.evaluacion_inicial,
          h.motivo_consulta,
          h.diagnostico,
          h.objetivos_terapeuticos,
          h.observaciones_generales,
          h.fecha_ultima_actualizacion_hc,
          p.apepnom AS nombre_completo
        FROM historial_clinico h
        INNER JOIN persona p 
            ON h.id_persona = p.idPersona
        $filtro";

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
  <title>Gestión de Historial Clínico</title>
  <link rel="stylesheet" href="../includes/assets/patient-style.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>

  <style>
    /* Contenedor principal */
    .patient-container {
      width: 90%; 
      max-width: 1300px;
      margin: 100px auto;
      padding: 40px;
      background: #ffffff; /* Fondo blanco puro */
      border-radius: 12px; /* Bordes redondeados más suaves */
      font-family: 'Roboto', sans-serif;
      border: 1px solid #e2e8f0; /* Borde claro y sutil como en la imagen */
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05), 0 0 0 1px rgba(226, 232, 240, 0.5); /* Sombra sutil y borde claro */
    }

    /* Botones de acción */
    .btn-action {
      display: inline-flex;
      justify-content: center;
      align-items: center;
      padding: 8px 12px;
      font-size: 14px;
      border-radius: 8px; /* Bordes redondeados consistentes */
      color: white;
      text-decoration: none;
      margin-right: 5px;
      white-space: nowrap;
      border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
      transition: background 0.2s ease; /* Transición mínima */
    }
    .btn-container {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      justify-content: center;
    }
    .btn-view {
      background-color: #4299e1; /* Azul claro para Ver */
    }
    .btn-view:hover {
      background-color: #3182ce; /* Azul más oscuro */
    }
    .btn-edit {
      background-color: #ecc94b; /* Amarillo para Editar */
      color: #333;
    }
    .btn-edit:hover {
      background-color: #d69e2e; /* Amarillo más oscuro */
    }
    .btn-delete {
      background-color: #e53e3e; /* Rojo para Eliminar */
    }
    .btn-delete:hover {
      background-color: #c53030; /* Rojo más oscuro */
    }

    /* Tabla */
    .table-container {
      overflow-x: auto;
      border-radius: 8px;
      margin-top: 20px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
    }
    table th, 
    table td {
      padding: 10px;
      border-bottom: 1px solid #e2e8f0; /* Línea clara para consistencia */
      text-align: left;
      font-size: 0.9rem;
      color: #2d3748;
    }
    table thead {
      background-color: #f7fafc; /* Fondo muy claro para el encabezado */
    }

    /* Estilos extra (Botones, form de búsqueda, etc.) */
    .search-form {
      display: flex;
      gap: 10px;
      margin-bottom: 15px;
    }
    .search-form input[type='text'] {
      flex: 1;
      padding: 8px 12px;
      border: 1px solid #e2e8f0; /* Borde claro para consistencia */
      border-radius: 8px; /* Bordes redondeados */
      font-size: 0.9rem;
      color: #2d3748;
      background: #ffffff;
      box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.05); /* Sombra interna ligera */
    }
    .search-form input[type='text']:focus {
      border-color: #63b3ed; /* Azul claro al enfocar */
      box-shadow: 0 0 0 3px rgba(99, 179, 237, 0.3); /* Halo azul claro al enfocar */
      outline: none;
    }
    .btn-search {
      background-color: #7E3AF2; /* Violeta suave */
      color: #ffffff;
      border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
      border-radius: 8px; /* Bordes redondeados */
      padding: 8px 16px;
      font-size: 0.9rem;
      cursor: pointer;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
      transition: background-color 0.3s;
    }
    .btn-search:hover {
      background-color: #6e2be0; /* Violeta más oscuro */
    }
    .btn-add {
      background-color: #48bb78; /* Verde claro */
      color: #ffffff;
      padding: 8px 16px;
      border-radius: 8px; /* Bordes redondeados */
      text-decoration: none;
      font-size: 0.9rem;
      border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
      transition: background-color 0.3s;
      margin-bottom: 15px;
    }
    .btn-add:hover {
      background-color: #38a169; /* Verde más oscuro */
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

    /* Estilos para el modal de agregar historial */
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
      background: #63b3ed; /* Azul claro para Guardar */
      color: #ffffff;
      border-radius: 8px;
      font-size: 0.9rem;
      padding: 8px 16px;
    }
    .btn-primary:hover {
      background: #4299e1; /* Azul más oscuro */
    }
    .btn-secondary {
      background: #a0aec0; /* Gris para Cancelar */
      color: #ffffff;
      border-radius: 8px;
      font-size: 0.9rem;
      padding: 8px 16px;
    }
    .btn-secondary:hover {
      background: #718096; /* Gris más oscuro */
    }
    @media (max-width: 768px) {
      .patient-container {
        margin: 50px auto;
        padding: 20px;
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
    <h2>Lista de Historiales Clínicos</h2>
    
    <?php if (!empty($mensaje)): ?>
      <div class="alert alert-success text-center" role="alert">
        <?= htmlspecialchars($mensaje); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <!-- Formulario de búsqueda por ID y Nombre del Paciente -->
    <form method="GET" class="search-form">
      <input type="text" name="buscar" placeholder="Buscar por ID o Nombre del Paciente" class="form-control">
      <button type="submit" class="btn btn-search">
        <i class="fas fa-search"></i> Buscar
      </button>
    </form>

    <!-- Botón para agregar Historial -->
    <button type="button" class="btn btn-add" data-bs-toggle="modal" data-bs-target="#modalNuevoHistorial">
      <i class="fas fa-plus"></i> Agregar Historial
    </button>

    <!-- Contenedor de tabla -->
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Paciente</th>
            <th>Fecha Creación</th>
            <th>Evaluación Inicial</th>
            <th>Motivo Consulta</th>
            <th>Diagnóstico</th>
            <th>Objetivos Terapéuticos</th>
            <th>Observaciones</th>
            <th>Última Actualización</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= $row['idhistorial_clinico'] ?></td>
            <td><?= $row['nombre_completo'] ?></td>
            <td><?= $row['fecha_creacion'] ?></td>
            <td><?= $row['evaluacion_inicial'] ?></td>
            <td><?= $row['motivo_consulta'] ?></td>
            <td><?= $row['diagnostico'] ?></td>
            <td><?= $row['objetivos_terapeuticos'] ?></td>
            <td><?= $row['observaciones_generales'] ?></td>
            <td><?= $row['fecha_ultima_actualizacion_hc'] ?></td>
            <td>
              <div class="btn-container">
                <a href="ver_historial.php?id=<?= $row['idhistorial_clinico'] ?>" class="btn-action btn-view">
                  <i class="fas fa-eye"></i> Ver
                </a>
                <a href="editar_historial.php?id=<?= $row['idhistorial_clinico'] ?>" class="btn-action btn-edit">
                  <i class="fas fa-edit"></i> Editar
                </a>
                <a href="eliminar_historial.php?id=<?= $row['idhistorial_clinico'] ?>" class="btn-action btn-delete">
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

  <!-- Modal para Agregar Nuevo Historial -->
  <div class="modal fade" id="modalNuevoHistorial" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Registrar Nuevo Historial Clínico</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form method="POST">
            <div class="mb-3">
              <label>ID Paciente</label>
              <input type="text" name="id_persona" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Fecha de Creación</label>
              <input type="date" name="fecha_creacion" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Evaluación Inicial</label>
              <input type="text" name="evaluacion_inicial" placeholder="Evaluación Inicial" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Motivo de Consulta</label>
              <input type="text" name="motivo_consulta" placeholder="Motivo de consulta" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Diagnóstico</label>
              <input type="text" name="diagnostico" placeholder="Diagnóstico" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Objetivos Terapéuticos</label>
              <textarea name="objetivos_terapeuticos" placeholder="Objetivos Terapéuticos" class="form-control" required></textarea>
            </div>
            <div class="mb-3">
              <label>Observaciones</label>
              <textarea name="observaciones_generales" placeholder="Observaciones" class="form-control" required></textarea>
            </div>
            <div class="d-grid gap-2">
              <button type="submit" class="btn btn-primary">Guardar</button>
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
 