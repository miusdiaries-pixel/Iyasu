<?php
session_start();
include_once('../conexion.php');

header('Content-Type: application/json');

echo "=== TEST DE EMPAREJAMIENTO ===\n";

// Verificar sesión
if (!isset($_SESSION['invitado'])) {
    echo "❌ ERROR: No hay sesión de invitado\n";
    exit;
}

$miId = $_SESSION['invitado']['id_invitado'];
$miEdad = $_SESSION['invitado']['edad'];

echo "👤 Mi ID: $miId\n";
echo "🎂 Mi Edad: $miEdad\n";

// 1. Verificar mi estado actual
$sql = "SELECT id_pareja FROM invitado WHERE id_invitado = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $miId);
$stmt->execute();
$result = $stmt->get_result();
$miData = $result->fetch_assoc();

echo "🔗 Mi ID Pareja: " . ($miData['id_pareja'] ?? 'NULL') . "\n";

// 2. Buscar posibles parejas
$sql_parejas = "SELECT 
    id_invitado, 
    nickname, 
    edad, 
    personaje,
    id_pareja
FROM invitado 
WHERE id_invitado != ? 
AND id_pareja IS NULL 
AND edad = ?";

$stmt = $conexion->prepare($sql_parejas);
$stmt->bind_param("ii", $miId, $miEdad);
$stmt->execute();
$potenciales = $stmt->get_result();

echo "🔍 Buscando parejas potenciales...\n";

$encontrados = 0;
while ($row = $potenciales->fetch_assoc()) {
    $encontrados++;
    echo "✅ POSIBLE PAREJA: ID {$row['id_invitado']} - {$row['nickname']} (Edad: {$row['edad']})\n";
}

if ($encontrados === 0) {
    echo "❌ NO se encontraron usuarios potenciales\n";
    
    // Debug: ver por qué no encuentra
    $sql_debug = "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN id_pareja IS NOT NULL THEN 1 ELSE 0 END) as con_pareja,
        SUM(CASE WHEN edad != ? THEN 1 ELSE 0 END) as edad_diferente
    FROM invitado 
    WHERE id_invitado != ?";
    
    $stmt_debug = $conexion->prepare($sql_debug);
    $stmt_debug->bind_param("ii", $miEdad, $miId);
    $stmt_debug->execute();
    $debug_data = $stmt_debug->get_result()->fetch_assoc();
    
    echo "📊 DEBUG - Total usuarios: {$debug_data['total']}\n";
    echo "📊 DEBUG - Con pareja: {$debug_data['con_pareja']}\n";
    echo "📊 DEBUG - Con edad diferente: {$debug_data['edad_diferente']}\n";
} else {
    echo "🎯 Total potenciales encontrados: $encontrados\n";
}
?>