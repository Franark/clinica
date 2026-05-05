<?php
// Conexión a la BD
include '../includes/conexion.php';

// Variable para mostrar mensaje de confirmación o error
$mensaje = "";

// Variable para almacenar el resultado del reporte
$reporte_result = null;
$reporte_tipo = '';

// Procesar selección del reporte y descarga
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $reporte_tipo = $_POST['reporte_tipo'];
    $filtro = !empty($_POST['buscar']) ? trim(strtolower($_POST['buscar'])) : '';

    if (isset($_POST['descargar']) && $_POST['descargar'] == 'html') {
        generarHTML($reporte_tipo, $filtro);
        exit;
    } else {
        // Generar reporte en pantalla
        switch ($reporte_tipo) {
            case 'historial_clinico':
                $sql = "SELECT hc.idhistorial_clinico, hc.fecha_creacion, hc.evaluacion_inicial, hc.motivo_consulta, hc.diagnostico, hc.objetivos_terapeuticos, hc.observaciones_generales, hc.fecha_ultima_actualizacion_hc 
                        FROM historial_clinico hc";
                if ($filtro) {
                    $sql .= " WHERE (hc.idhistorial_clinico LIKE '%$filtro%' OR LOWER(hc.evaluacion_inicial) LIKE '%$filtro%' OR LOWER(hc.motivo_consulta) LIKE '%$filtro%' OR LOWER(hc.diagnostico) LIKE '%$filtro%' OR LOWER(hc.objetivos_terapeuticos) LIKE '%$filtro%' OR LOWER(hc.observaciones_generales) LIKE '%$filtro%' OR hc.fecha_creacion LIKE '%$filtro%' OR hc.fecha_ultima_actualizacion_hc LIKE '%$filtro%')";
                }
                $reporte_result = $conn->query($sql);
                if ($reporte_result === false) {
                    $mensaje = "Error en la consulta de Historial Clínico: " . $conn->error;
                }
                break;

            case 'escolaridad':
                $sql = "SELECT e.id_escolaridad, e.nombre_escuela, e.grado_escolaridad 
                        FROM escolaridad e";
                if ($filtro) {
                    $sql .= " WHERE (e.id_escolaridad LIKE '%$filtro%' OR LOWER(e.nombre_escuela) LIKE '%$filtro%' OR LOWER(e.grado_escolaridad) LIKE '%$filtro%')";
                }
                $reporte_result = $conn->query($sql);
                if ($reporte_result === false) {
                    $mensaje = "Error en la consulta de Escolaridad: " . $conn->error;
                }
                break;

            default:
                $mensaje = "Tipo de reporte no válido.";
                break;
        }
    }
}

// Función para generar HTML (para convertir manualmente a PDF, si lo necesitas)
function generarHTML($tipo, $filtro) {
    global $conn;
    $sql = '';
    switch ($tipo) {
        case 'historial_clinico':
            $sql = "SELECT hc.*, p.apepnom AS nombre_persona, e.nombre_escuela, sc.Num_sesion 
                    FROM historial_clinico hc 
                    INNER JOIN persona p ON hc.id_persona = p.idPersona 
                    LEFT JOIN escolaridad e ON hc.escolaridad_id_escolaridad = e.id_escolaridad 
                    LEFT JOIN seguimiento_consulta sc ON hc.seguimiento_consulta_id_seguimiento = sc.id_seguimiento";
            if ($filtro) {
                $sql .= " WHERE (hc.idhistorial_clinico LIKE '%$filtro%' OR LOWER(p.apepnom) LIKE '%$filtro%' OR LOWER(hc.evaluacion_inicial) LIKE '%$filtro%' OR LOWER(hc.motivo_consulta) LIKE '%$filtro%' OR LOWER(hc.diagnostico) LIKE '%$filtro%' OR LOWER(hc.objetivos_terapeuticos) LIKE '%$filtro%' OR LOWER(hc.observaciones_generales) LIKE '%$filtro%' OR hc.fecha_creacion LIKE '%$filtro%' OR hc.fecha_ultima_actualizacion_hc LIKE '%$filtro%' OR LOWER(e.nombre_escuela) LIKE '%$filtro%' OR LOWER(sc.Num_sesion) LIKE '%$filtro%')";
            }
            break;

        case 'escolaridad':
            $sql = "SELECT e.id_escolaridad, e.nombre_escuela, e.grado_escolaridad, ae.tipo_antecedente AS antecedentes, p.apepnom AS nombre_persona, hc.idhistorial_clinico 
                    FROM escolaridad e 
                    INNER JOIN antecedentes_escolares ae ON e.antecedentes_escolares_id_antecedentes = ae.id_antecedentes 
                    LEFT JOIN historial_clinico hc ON e.id_escolaridad = hc.escolaridad_id_escolaridad 
                    LEFT JOIN persona p ON hc.id_persona = p.idPersona";
            if ($filtro) {
                $sql .= " WHERE (e.id_escolaridad LIKE '%$filtro%' OR LOWER(e.nombre_escuela) LIKE '%$filtro%' OR LOWER(e.grado_escolaridad) LIKE '%$filtro%' OR LOWER(ae.tipo_antecedente) LIKE '%$filtro%' OR LOWER(p.apepnom) LIKE '%$filtro%' OR hc.idhistorial_clinico LIKE '%$filtro%')";
            }
            break;
    }

    $result = $conn->query($sql);
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="Reporte_' . $tipo . '.html"');
    echo "<!DOCTYPE html>\n<html lang='es'>\n<head>\n<meta charset='UTF-8'>\n<title>Reporte " . ucfirst($tipo) . "</title>\n<style>\nbody { font-family: 'Arial', sans-serif; margin: 20px; }\ntable { border-collapse: collapse; width: 100%; }\nth, td { border: 1px solid #dee2e6; padding: 12px; text-align: left; }\nth { background-color: #f8f9fa; font-weight: 500; }\n</style>\n</head>\n<body>\n<h1 style='text-align: center; color: #007bff;'>Reporte " . ucfirst($tipo) . "</h1>\n";

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $headers = array_keys($row);
        echo "<table>\n<thead><tr>";
        foreach ($headers as $header) {
            echo "<th>" . htmlspecialchars(ucfirst(str_replace('_', ' ', $header))) . "</th>";
        }
        echo "</tr></thead>\n<tbody>";

        do {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars(isset($value) ? $value : '') . "</td>";
            }
            echo "</tr>";
        } while ($row = $result->fetch_assoc());
        echo "</tbody>\n</table>";
    } else {
        echo "<p style='text-align: center; color: #dc3545;'>No se encontraron resultados.</p>";
    }
    echo "\n</body>\n</html>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Gestión de Reportes</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet"/>
  <style>
    .patient-container {
      max-width: 1200px; /* Aumentamos el ancho del contenedor principal para que sea más grande */
      margin: 20px auto;
      padding: 30px; /* Más padding para un diseño más espacioso */
      background-color: #fff;
      border-radius: 12px; /* Bordes más redondeados */
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1); /* Sombra más suave y amplia */
    }

    .table-container {
      margin-top: 30px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th, td {
      padding: 15px; /* Más padding en celdas para mayor espacio */
      text-align: left;
      border-bottom: 2px solid #dee2e6; /* Borde más grueso */
    }

    th {
      background-color: #f8f9fa;
      font-weight: 600; /* Texto más destacado en encabezados */
    }

    .status {
      padding: 8px 15px; /* Más padding en los estados */
      border-radius: 20px;
      font-weight: bold;
      display: inline-block;
      font-size: 14px;
    }

    .status-activo {
      background-color: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }

    .status-inactivo {
      background-color: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }

    .search-form, .report-form {
      margin: 20px 0;
      display: flex;
      gap: 15px; /* Más espacio entre elementos */
      align-items: center;
    }

    .btn-search, .btn-generate, .btn-download {
      background-color: #007bff;
      color: white;
      border: none;
      padding: 12px 20px; /* Botones más grandes */
      border-radius: 8px; /* Bordes más redondeados */
      font-size: 14px;
      margin-left: 10px;
    }

    .btn-search:hover, .btn-generate:hover, .btn-download:hover {
      background-color: #0056b3;
    }

    .form-control {
      border: 1px solid #ced4da;
      border-radius: 8px; /* Bordes más redondeados */
      padding: 12px; /* Más padding para mayor tamaño */
      font-size: 14px;
      flex-grow: 1;
    }

    .form-control:focus {
      border-color: #80bdff;
      box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }

    .alert {
      margin-top: 20px;
      border-radius: 8px; /* Bordes más redondeados */
    }

    body {
      font-family: 'Roboto', sans-serif;
      background-color: #f0f2f5; /* Fondo más claro y profesional */
    }
  </style>
</head>
<body>
  <?php include '../includes/Sidebar.php'; ?>

  <div class="patient-container">
    <h2>Gestión de Reportes</h2>

    <?php if (!empty($mensaje)): ?>
      <div class="alert alert-info alert-dismissible fade show" role="alert">
        <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <!-- Formulario para seleccionar el tipo de reporte -->
    <form method="POST" class="report-form">
      <select name="reporte_tipo" class="form-control" required>
        <option value="">Selecciona un reporte</option>
        <option value="historial_clinico" <?= isset($reporte_tipo) && $reporte_tipo == 'historial_clinico' ? 'selected' : '' ?>>Historial Clínico</option>
        <option value="escolaridad" <?= isset($reporte_tipo) && $reporte_tipo == 'escolaridad' ? 'selected' : '' ?>>Escolaridad</option>
      </select>
      <input type="text" name="buscar" class="form-control" placeholder="Filtrar por ID, Nombre, o Escuela" value="<?= isset($_POST['buscar']) ? htmlspecialchars($_POST['buscar']) : '' ?>">
      <button type="submit" class="btn btn-generate">
        <i class="fas fa-file-alt"></i> Generar Reporte
      </button>
      <?php if (isset($reporte_result) && $reporte_result && $reporte_result->num_rows > 0): ?>
        <button type="submit" name="descargar" value="html" class="btn btn-download">
          <i class="fas fa-file-html"></i> Descargar PDF 
        </button>
      <?php endif; ?>
    </form>

    <!-- Mostrar resultados del reporte -->
    <?php if (isset($reporte_result) && $reporte_result && $reporte_result->num_rows > 0): ?>
      <div class="table-container">
        <h3>Resultado del Reporte: <?= isset($reporte_tipo) ? ucfirst($reporte_tipo) : '' ?></h3>
        <table>
          <thead>
            <?php
            if (isset($reporte_tipo)) {
                switch ($reporte_tipo) {
                    case 'historial_clinico':
                        echo "<tr><th>ID</th><th>Fecha Creación</th><th>Evaluación Inicial</th><th>Motivo Consulta</th><th>Diagnóstico</th><th>Objetivos Terapéuticos</th><th>Observaciones</th><th>Fecha Última Actualización</th></tr>";
                        break;
                    case 'escolaridad':
                        echo "<tr><th>ID</th><th>Nombre Escuela</th><th>Grado Escolaridad</th></tr>";
                        break;
                }
            }
            ?>
          </thead>
          <tbody>
            <?php if (isset($reporte_result) && $reporte_result && $reporte_result->num_rows > 0) {
                while ($row = $reporte_result->fetch_assoc()): ?>
                  <tr>
                    <?php
                    if (isset($reporte_tipo)) {
                        switch ($reporte_tipo) {
                            case 'historial_clinico':
                                echo "<td>" . htmlspecialchars($row['idhistorial_clinico']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['fecha_creacion']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['evaluacion_inicial']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['motivo_consulta']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['diagnostico']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['objetivos_terapeuticos']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['observaciones_generales']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['fecha_ultima_actualizacion_hc']) . "</td>";
                                break;
                            case 'escolaridad':
                                echo "<td>" . htmlspecialchars($row['id_escolaridad']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['nombre_escuela']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['grado_escolaridad']) . "</td>";
                                break;
                        }
                    }
                    ?>
                  </tr>
                <?php endwhile;
            } ?>
          </tbody>
        </table>
      </div>
    <?php elseif (isset($reporte_result) && $reporte_result && $reporte_result->num_rows == 0): ?>
      <div class="alert alert-warning" role="alert">
        No se encontraron resultados para este reporte.
      </div>
    <?php endif; ?>

  </div>

  <!-- BOOTSTRAP JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>