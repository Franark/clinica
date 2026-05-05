<?php
// Conexión a la BD
include '../includes/conexion.php';

// Obtener el ID del historial desde la URL
$id_historial = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Verificar si el historial clínico existe (usando una declaración preparada para mayor seguridad)
$sql = "SELECT * FROM historial_clinico WHERE idhistorial_clinico = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_historial);
$stmt->execute();
$result = $stmt->get_result();
$historial = $result->fetch_assoc();

if (!$historial) {
    echo "<div class='alert alert-danger text-center'>Historial clínico no encontrado.</div>";
    exit;
}

// Procesar la eliminación si se confirma
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_eliminar'])) {
    $sqlDelete = "DELETE FROM historial_clinico WHERE idhistorial_clinico = ?";
    $stmtDelete = $conn->prepare($sqlDelete);
    $stmtDelete->bind_param("i", $id_historial);

    if ($stmtDelete->execute()) {
        header("Location: historial_clinico.php?success=Historial eliminado correctamente");
        exit;
    } else {
        echo "<div class='alert alert-danger text-center'>Error al eliminar el historial: " . $conn->error . "</div>";
    }
    $stmtDelete->close();
}

// Cerrar statement y conexión
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Eliminar Historial Clínico</title>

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
            max-width: 500px; /* Ancho más estrecho para minimalismo */
            width: 100%;
            padding: 20px;
        }
        .card {
            border-radius: 12px; /* Bordes redondeados como en la imagen */
            background: #ffffff; /* Fondo blanco */
            padding: 20px;
            border: 1px solid #4a5568; /* Borde oscuro tipo espejo (gris oscuro) */
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
            text-align: center;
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
        .message {
            margin: 15px 0;
            padding: 12px;
            border-radius: 8px;
            font-size: 1rem;
            text-align: center;
        }
        .alert-danger {
            background: #f8d7da; /* Rojo claro para error */
            color: #842029; /* Texto rojo oscuro */
            border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
        }
        .alert-success {
            background: #d1e7dd; /* Verde claro para éxito */
            color: #0f5132; /* Texto verde oscuro */
            border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
        }
        .btn-delete, .btn-secondary {
            border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
            transition: background 0.2s ease; /* Transición mínima */
        }
        .btn-delete {
            background: #e53e3e; /* Rojo para el botón Eliminar */
            color: #ffffff;
            border-radius: 8px; /* Bordes redondeados */
            font-size: 0.9rem;
            padding: 8px 16px;
        }
        .btn-delete:hover {
            background: #c53030; /* Rojo más oscuro al pasar el ratón */
            border-color: #2d3748; /* Borde más oscuro al pasar el ratón */
        }
        .btn-secondary {
            background: #a0aec0; /* Gris para el botón Cancelar */
            color: #ffffff;
            border-radius: 8px; /* Bordes redondeados */
            font-size: 0.9rem;
            padding: 8px 16px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-secondary:hover {
            background: #718096; /* Gris más oscuro al pasar el ratón */
            border-color: #2d3748; /* Borde más oscuro al pasar el ratón */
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
            .message {
                padding: 10px;
                font-size: 0.9rem;
            }
            .btn-delete, .btn-secondary {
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
            <i class="fas fa-trash-alt"></i> Eliminar Historial Clínico
        </div>
        <div class="card-body">
            <p class="text-danger" style="font-size: 1rem; margin-bottom: 20px;">¿Estás seguro de eliminar este historial?</p>
            <form method="POST">
                <div class="d-grid gap-2">
                    <button type="submit" name="confirmar_eliminar" class="btn btn-delete">Eliminar</button>
                    <a href="historial_clinico.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS -->
<script 
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
></script>

</body>
</html>