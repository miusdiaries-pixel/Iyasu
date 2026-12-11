<?php
session_start();
// Asegúrate de que esta ruta es correcta
include_once('../conexion.php'); 

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

// Función para el filtro de contenido (debe ser estricta)
function filterMessageContent(string $message): ?string {
    $lowerCaseMessage = mb_strtolower($message, 'UTF-8');

    // 1. Filtro de Información Personal (Nombres, edades, direcciones, teléfonos)
    // Se buscan patrones comunes de info personal (ej. "me llamo", "mi nombre", "tengo XX años", teléfonos)
    $personalInfoPattern = '/(me llamo|mi nombre es|soy)\s+\w{3,}|' .
                           '(tengo|de)\s+(\d{1,2}|diez|once|doce|trece|catorce|quince|dieciseis|diecisiete|dieciocho|diecinueve|veinte)\s+(años?|edad)|' .
                           '(vivo en|mi direccion es|ubicacion)\s+\w{3,}|' .
                           // Patrones de números de 7 a 10 dígitos (con o sin espacios/guiones)
                           '(\d{3}[\s-]?\d{3}[\s-]?\d{4}|\d{7,10})/i';
    
    if (preg_match($personalInfoPattern, $lowerCaseMessage)) {
        return 'informacion_personal';
    }

    // 2. Filtro de Spam/URLs
    // Detecta enlaces http/https, www, o .com/.net/.org (básico)
    $spamPattern = '/(https?:\/\/|www\.|(?:\w+\.(?:com|net|org|es|io)))/i';

    if (preg_match($spamPattern, $lowerCaseMessage)) {
        return 'spam_url';
    }

    // 3. Filtro de Mensajes Ofensivos
    // **IMPORTANTE:** Esta lista debe ser extensa y gestionada por la app.
    $offensiveWords = ['puto', 'zorra', 'mierda', 'imbecil', 'idiota', 'estúpido', 'grosero', 'vete a la mierda'];
    foreach ($offensiveWords as $word) {
        if (mb_strpos($lowerCaseMessage, $word, 0, 'UTF-8') !== false) {
            return 'ofensivo';
        }
    }

    return null; // Mensaje válido
}


// Verificar sesión primero
if (!isset($_SESSION['invitado'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Sesión no válida.']);
    exit;
}

$miId = $_SESSION['invitado']['id_invitado'];
$miParejaId = $_SESSION['invitado']['id_pareja'];

// *** FIX CRÍTICO: Verificar si la pareja aún me tiene asignado antes de enviar (Verificación mutua) ***
if ($miParejaId) {
    // 1. Revisa la DB para confirmar que mi pareja aún me tenga asignado.
    $stmt_check_pareja = $conexion->prepare("SELECT id_pareja FROM invitado WHERE id_invitado = ?");
    $stmt_check_pareja->bind_param("i", $miParejaId);
    $stmt_check_pareja->execute();
    $pareja_data = $stmt_check_pareja->get_result()->fetch_assoc();
    $stmt_check_pareja->close();

    // Si la pareja no existe O su id_pareja NO es mi ID (fui desvinculado por ellos)
    if (!$pareja_data || $pareja_data['id_pareja'] != $miId) {
        // Desvincular de la sesión y actualizar la variable local
        $_SESSION['invitado']['id_pareja'] = null;
        $miParejaId = null;
    }
}
// ************************************************************************************************

if (!$miParejaId) {
    http_response_code(400);
    // Usamos el mensaje 'no_partner' para que el JS sepa que debe forzar la recarga/reinicio
    echo json_encode(['status' => 'no_partner', 'message' => 'No tienes un compañero de chat asignado.']);
    exit;
}

// Solo una línea para obtener los datos JSON
$data = json_decode(file_get_contents('php://input'), true);

if ($data === null || !isset($data['message']) || empty(trim($data['message']))) {
    http_response_code(400);
    echo json_encode(["error" => "El mensaje está vacío o los datos son inválidos."]);
    exit;
}

$message = trim($data['message']);

// =====================================================================
// ⭐ IMPLEMENTACIÓN DEL FILTRO DE MENSAJES (BACKEND)
// =====================================================================
$filterError = filterMessageContent($message);

if ($filterError) {
    http_response_code(403); // Forbidden
    $reason = '';
    switch ($filterError) {
        case 'informacion_personal':
            $reason = 'Información Personal';
            break;
        case 'spam_url':
            $reason = 'Spam/URL';
            break;
        case 'ofensivo':
            $reason = 'Lenguaje Ofensivo';
            break;
        default:
            $reason = 'Contenido No Permitido';
    }
    // Devolvemos el estado 'blocked' para que el frontend lo maneje
    echo json_encode(['status' => 'blocked', 'reason' => $reason, 'message' => 'Mensaje bloqueado por el filtro de contenido del servidor.']);
    exit;
}
// =====================================================================

try {
    // Usamos la tabla correcta para el chat anónimo: mensajes_anonimo
    $stmt = $conexion->prepare("INSERT INTO mensajes_anonimo (id_envia, id_recibe, globo) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $miId, $miParejaId, $message);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['status' => 'success']);

} catch (Exception $e) {
    http_response_code(500);
    error_log("Error al enviar mensaje: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Error interno al enviar el mensaje.']);
    
} finally {
    if (isset($conexion) && is_object($conexion) && method_exists($conexion, 'close')) {
        $conexion->close();
    }
}
?>