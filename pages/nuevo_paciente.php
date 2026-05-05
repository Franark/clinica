<?php
include '../includes/conexion.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Datos de persona
    $nombre = $_POST['nombre'];
    $cuil = $_POST['cuil'];
    $fec_nac = $_POST['fec_nac'];
    $genero = $_POST['genero'];
    $direccion = $_POST['direccion'];
    $num_celular = $_POST['num_celular'];

    // Datos de paciente
    $estado_paciente = $_POST['estado_paciente'];
    $grupo_sanguineo = $_POST['grupo_sanguineo'];
    $alergias = $_POST['alergias'];
    $medicacion_actual = $_POST['medicacion_actual'];
    $antecedentes_medicos = $_POST['antecedentes_medicos'];

    // Insertar en persona
    $sqlPersona = "INSERT INTO persona (direccion, apepnom, cuil, fec_nac, genero, num_celular) 
                   VALUES ('$direccion', '$nombre', '$cuil', '$fec_nac', '$genero', '$num_celular')";
    
    if ($conn->query($sqlPersona) === TRUE) {
        $persona_id = $conn->insert_id;

        // Insertar en paciente
        $sqlPaciente = "INSERT INTO paciente (fecha_alta, estado_paciente, grupo_sanguineo, alergias, medicacion_actual, antecedentes_medicos, persona_paciente_idPersona) 
                        VALUES (NOW(), '$estado_paciente', '$grupo_sanguineo', '$alergias', '$medicacion_actual', '$antecedentes_medicos', '$persona_id')";
        if ($conn->query($sqlPaciente) === TRUE) {
            echo "Paciente registrado correctamente.";
        } else {
            echo "Error al registrar paciente: " . $conn->error;
        }
    } else {
        echo "Error al registrar persona: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Paciente</title>
</head>
<body>
    <h2>Registrar Nuevo Paciente</h2>
    <form method="POST">
        <h3>Datos Personales</h3>
        <label>Nombre y Apellido:</label>
        <input type="text" name="nombre" required><br>
        <label>Cuil:</label>
        <input type="text" name="cuil" required><br>
        <label>Fecha de Nacimiento:</label>
        <input type="date" name="fec_nac" required><br>
        <label>Género:</label>
        <input type="text" name="genero" required><br>
        <label>Dirección:</label>
        <input type="text" name="direccion" required><br>
        <label>Teléfono:</label>
        <input type="text" name="num_celular" required><br>

        <h3>Datos del Paciente</h3>
        <label>Estado:</label>
        <input type="text" name="estado_paciente" required><br>
        <label>Grupo Sanguíneo:</label>
        <input type="text" name="grupo_sanguineo" required><br>
        <label>Alergias:</label>
        <input type="text" name="alergias" required><br>
        <label>Medicación Actual:</label>
        <input type="text" name="medicacion_actual" required><br>
        <label>Antecedentes Médicos:</label>
        <input type="text" name="antecedentes_medicos" required><br>

        <input type="submit" value="Registrar">
    </form>
</body>
</html>
