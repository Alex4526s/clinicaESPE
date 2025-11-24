<?php
$servername = "localhost";  // Asegúrate de que sea el servidor correcto
$username   = "root";       // Tu usuario de MySQL
$password   = "";           // Tu contraseña de MySQL, si es que tienes alguna
$dbname     = "citas_medicas";  // El nombre de tu base de datos

// Crear la conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar si hay errores en la conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);  // Si falla, mostrará el error
}
$conn->set_charset("utf8");  // Asegúrate de que la codificación sea correcta
?>
