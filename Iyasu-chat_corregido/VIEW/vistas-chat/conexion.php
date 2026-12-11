<?php
// Configuración de la base de datos
$host = "localhost";      // Servidor de la base de datos
$user = "root";     // Usuario de la base de datos
$pass = "";  // Contraseña de la base de datos
$dbname = "iyasu"; // Nombre de la base de datos

// Crear conexión
$conexion = mysqli_connect($host, $user, $pass, $dbname);

// Verificar conexión
if (!$conexion) {
    die("Error de conexión: " . mysqli_connect_error());
}

// Opcional: configurar el conjunto de caracteres para evitar problemas con tildes y caracteres especiales
mysqli_set_charset($conexion, "utf8");

// Mensaje opcional para verificar la conexión (puedes comentarlo en producción)
// echo "Conexión exitosa.";
?>
