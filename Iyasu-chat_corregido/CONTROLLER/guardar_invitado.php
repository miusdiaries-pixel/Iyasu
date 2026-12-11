<?php
session_start(); // Inicia la sesión

// Conexión a la base de datos
// Nota: La ruta de conexión a la BD aquí es absoluta, lo cual es inusual si está en CONTROLLER/chat-api.
// Asumo que esta es la ruta correcta según tu entorno.
$conexion = new mysqli("localhost", "root", "", "Iyasu"); 

// Verifica la conexión
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// Recibir datos del formulario
$personaje = $_POST['personaje'] ?? null;
$nickname  = $_POST['nickname'] ?? null;
$edad      = $_POST['edad'] ?? null;

// Validar que vengan todos los datos
if (empty($personaje) || empty($nickname) || empty($edad)) {
    die("Faltan datos del formulario.");
}

// 1. Verificar si el nickname ya existe
$sql_check = "SELECT nickname FROM invitado WHERE nickname = ?";
$stmt_check = $conexion->prepare($sql_check);
$stmt_check->bind_param("s", $nickname);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows > 0) {
    // Si el nickname ya existe, muestra un mensaje de error y detiene el script
    echo "El nickname **$nickname** ya está en uso. Por favor, elige o genera otro.";
    exit();
}

$stmt_check->close();

// 2. Si el nickname no existe, proceder con la inserción
$sql_insert = "INSERT INTO invitado (personaje, nickname, edad) VALUES (?, ?, ?)";
$stmt_insert = $conexion->prepare($sql_insert);
$stmt_insert->bind_param("ssi", $personaje, $nickname, $edad);

if ($stmt_insert->execute()) {
    // Guardar los datos del invitado en la sesión
    $_SESSION['invitado'] = [
        'id_invitado' => $stmt_insert->insert_id,
        'personaje' => $personaje,
        'nickname' => $nickname,
        'edad' => $edad,
        // **CORRECCIÓN: Inicializar id_pareja explícitamente a NULL**
        'id_pareja' => null 
    ];
    // Redirigir a la página de normas (Iyasu4.php)
    header("Location: ../VIEW/Iyasu4.php"); // ✅ LÍNEA CORREGIDA
    exit();
} else {
    echo "Error al guardar el invitado: " . $stmt_insert->error;
}

$stmt_insert->close();
$conexion->close();
?>