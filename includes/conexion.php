<?php
$host = "localhost"; // Cambia según tu servidor
$user = "root"; // Usuario de la base de datos
$password = ""; // Contraseña, si hay
$dbname = "clinica"; // Nombre de la base de datos

$conn = new mysqli($host, $user, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
?>
