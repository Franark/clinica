<?php
// Conexión a la BD
include '../includes/conexion.php';

// Variables para mensajes
$mensaje = "";

// Obtener el ID del turno desde la URL
if (!isset($_GET['id'])) {
    header("Location: turnos.php?error=ID de turno no proporcionado");
    exit;
}

$id = $_GET['id'];

// Procesar la eliminación si se confirma
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirmar_eliminar'])) {
    $sql = "UPDATE turno SET estado_turno = 'Inactivo' WHERE idTurno = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header("Location: turnos.php?success=Turno eliminado lógicamente (marcado como inactivo) correctamente");
        exit;
    } else {
        header("Location: turnos.php?error=Error al marcar turno como inactivo: " . $conn->error);
        exit;
    }
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Confirmar Eliminación</title>

    <!-- Bootstrap 5 -->
    <link 
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    >
    <!-- Íconos FontAwesome (opcional, lo dejo por consistencia con otros diseños) -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>

    <!-- Estilos personalizados para replicar el diseño de eliminar pacientes/tratamiento -->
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
        .modal {
            display: block; /* Mostrar el modal por defecto */
        }
        .modal-dialog {
            max-width: 400px; /* Ancho fijo para el modal */
            margin: 0 auto; /* Centrado */
        }
        .modal-content {
            border-radius: 12px; /* Bordes redondeados como en la imagen */
            border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
            background: #ffffff; /* Fondo blanco */
        }
        .modal-body {
            padding: 20px;
            font-size: 1rem;
            color: #e53e3e; /* Rojo como en la imagen para el texto */
            text-align: center;
        }
        .modal-text {
            margin: 0;
            font-weight: 500;
        }
        .modal-footer {
            padding: 15px;
            border-top: 1px solid #e2e8f0; /* Línea clara */
            justify-content: center;
            gap: 10px; /* Espacio entre botones */
        }
        .btn-delete {
            background: #e53e3e; /* Rojo como en la imagen */
            color: #ffffff;
            border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
            border-radius: 8px; /* Bordes redondeados */
            font-size: 0.9rem;
            padding: 8px 16px;
            text-decoration: none;
            display: inline-block;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
            transition: background 0.2s ease; /* Transición mínima */
        }
        .btn-delete:hover {
            background: #c53030; /* Rojo más oscuro al pasar el ratón */
            border-color: #2d3748; /* Borde más oscuro al pasar el ratón */
        }
        .btn-cancel {
            background: #a0aec0; /* Gris como en la imagen */
            color: #ffffff;
            border: 1px solid #4a5568; /* Borde oscuro tipo espejo */
            border-radius: 8px; /* Bordes redondeados */
            font-size: 0.9rem;
            padding: 8px 16px;
            text-decoration: none;
            display: inline-block;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(74, 85, 104, 0.2); /* Efecto sutil tipo espejo */
            transition: background 0.2s ease; /* Transición mínima */
        }
        .btn-cancel:hover {
            background: #718096; /* Gris más oscuro al pasar el ratón */
            border-color: #2d3748; /* Borde más oscuro al pasar el ratón */
        }
        @media (max-width: 768px) {
            .modal-dialog {
                max-width: 300px;
            }
            .modal-body {
                padding: 15px;
                font-size: 0.9rem;
            }
            .modal-footer {
                padding: 10px;
            }
            .btn-delete, .btn-cancel {
                font-size: 0.8rem;
                padding: 6px 14px;
            }
        }
    </style>
</head>
<body>

<!-- Modal de confirmación -->
<div class="modal" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center">
                <p class="modal-text">¿Estás seguro de marcar este turno como Inactivo?</p>
            </div>
            <div class="modal-footer justify-content-center">
                <form method="POST" action="">
                    <button type="button" class="btn btn-cancel" onclick="window.location.href='turnos.php'">Cancelar</button>
                    <button type="submit" name="confirmar_eliminar" class="btn btn-delete">Eliminar</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS -->
<script 
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
></script>

</body>
</html>