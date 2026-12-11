<?php
session_start();
include_once("../CONTROLLER/conexion.php");
// ¡LÍNEA ELIMINADA! El script limpiar_invitados.php NO debe incluirse aquí.

if (!isset($_SESSION['invitado'])) {
    header("Location: Iyasu3.php");
    exit;
}

// 1. Obtener el ID de la sesión actual y refrescar los datos.
$miId = $_SESSION['invitado']['id_invitado'];

// ⬅️ ¡AQUÍ ESTABA LA LÍNEA 14! Ahora funciona porque la conexión sigue abierta.
$stmt_refresh = $conexion->prepare("SELECT * FROM invitado WHERE id_invitado = ?");
$stmt_refresh->bind_param("i", $miId);
$stmt_refresh->execute();
$refreshed_user = $stmt_refresh->get_result()->fetch_assoc();
$stmt_refresh->close();

if (!$refreshed_user) {
    session_destroy();
    header("Location: Iyasu3.php");
    exit;
}

// 2. ACTUALIZAR la sesión con los datos frescos de la base de datos.
$_SESSION['invitado'] = $refreshed_user;

// ⭐ FIX CRÍTICO: Actualizar el campo ultima_actividad explícitamente.
// Esto asegura que el invitado NO sea borrado por el cron job mientras esté en esta página.
$stmt_update_actividad = $conexion->prepare("UPDATE invitado SET ultima_actividad = NOW() WHERE id_invitado = ?");
$stmt_update_actividad->bind_param("i", $miId);
$stmt_update_actividad->execute(); 
$stmt_update_actividad->close();
// ⭐ FIN DEL FIX

$miUsuario = $_SESSION['invitado'];
$miPersonaje = $miUsuario['personaje'];
$parejaEncontrada = false;
$parejaData = ['id' => '', 'nickname' => 'Buscando amigo...', 'personaje' => ''];

// 3. Verificar si hay una pareja asignada y validar la conexión.
if (isset($miUsuario['id_pareja']) && !is_null($miUsuario['id_pareja'])) {
    $stmt = $conexion->prepare("SELECT id_invitado, personaje, nickname, id_pareja FROM invitado WHERE id_invitado = ?");
    $stmt->bind_param("i", $miUsuario['id_pareja']);
    $stmt->execute();
    $result = $stmt->get_result();
    $pareja = $result->fetch_assoc();
    $stmt->close(); // ⬅️ Cierra el statement aquí.

    // === INICIO DEL CAMBIO CLAVE ===
    if ($pareja && $pareja['id_pareja'] == $miId) {
        // La pareja existe y también está vinculada a mí. La conexión es válida.
        $parejaData['id'] = $pareja['id_invitado'];
        $parejaData['nickname'] = ltrim($pareja['nickname'], '#');
        $parejaData['personaje'] = $pareja['personaje'];
        $parejaEncontrada = true;
    } else {
        // La pareja no existe o no está vinculada a mí. Rompemos la conexión.
        $stmt_force_null = $conexion->prepare("UPDATE invitado SET id_pareja = NULL WHERE id_invitado = ?");
        $stmt_force_null->bind_param("i", $miId);
        $stmt_force_null->execute();
        $stmt_force_null->close(); // ⬅️ Cierra el statement aquí.
        
        $_SESSION['invitado']['id_pareja'] = null;
        $parejaEncontrada = false;
    }
    // === FIN DEL CAMBIO CLAVE ===
}

// ... (El resto del HTML y cierre de la conexión si es necesario al final del script)
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iyasu - Chat anónimo</title>
    <link rel="stylesheet" href="../ASSETS/CSS/estilo5.css">
    <link rel="icon" type="image/png" href="../ASSETS/IMG/Logo.png">
</head>
<body>
    <a id="close-main-btn" class="close-btn" href="Iyasu1.php">&#10006;</a>
    <header>
        <h1>Chat Anónimo<span class="dot"></span></h1>
    </header>

    <div id="my-user-data" data-id="<?php echo htmlspecialchars($miUsuario['id_invitado']); ?>" data-nickname="<?php echo htmlspecialchars($miUsuario['nickname']); ?>" data-personaje="<?php echo htmlspecialchars($miPersonaje); ?>"></div>

    <div id="partner-data"
        data-id="<?php echo htmlspecialchars($parejaData['id']); ?>"
        data-nickname="<?php echo htmlspecialchars($parejaData['nickname']); ?>"
        data-personaje="<?php echo htmlspecialchars($parejaData['personaje']); ?>"
        data-encontrada="<?php echo $parejaEncontrada ? 'true' : 'false'; ?>">
    </div>

    <div class="rectangle">
        <div class="image-container" id="pareja-img-container" style="cursor:pointer;">
            <?php if ($parejaEncontrada): ?>
                <img src="../ASSETS/IMG/Perfil <?php echo htmlspecialchars($parejaData['personaje']); ?>.png" alt="perfil" class="avatar" id="pareja-avatar">
            <?php else: ?>
                <img src="../ASSETS/IMG/Foto predeterminada.png" alt="Buscando amigo" class="avatar" id="pareja-avatar">
            <?php endif; ?>
        </div>
        <div class="text-container">
            <h2 id="pareja-link" style="cursor:pointer;">
                <?php echo $parejaEncontrada ? htmlspecialchars($parejaData['nickname']) : 'Buscando amigo...'; ?>
            </h2>
            <h3 id="skip-button" class="boton-skip">SKIP</h3>
        </div>
    </div>

    <div class="chat-container">
        <div class="messages"></div>
    </div>

    <div class="message-box">
        <input type="text" id="message-input" placeholder="Escribe un mensaje...">
        <button id="send-button">Enviar</button>
    </div>

    <div id="myModal" class="modal">
        <div class="modal-content">
            <button class="close-popup-btn">×</button>
            <h4>Perfil</h4>
            <div class="modal-header">
                <img src="../ASSETS/IMG/Perfil <?php echo htmlspecialchars($parejaData['personaje']); ?>.png" alt="perfil" class="avatar" id="modal-pareja-avatar">
                <div class="user-info">
                    <p><b>ID de usuario:</b></p>
                    <p id="modal-pareja-nickname">
                        <?php echo htmlspecialchars($parejaData['nickname']); ?>
                    </p>
                    <p><b>Miembro desde:</b></p>
                    <p id="modal-pareja-desde">...</p>
                </div>
            </div>
            <div class="button-container">
                <button id="report-button" class="report-btn">Reportar usuario</button>
                <button id="block-button" class="block-btn">Bloquear usuario</button>
            </div>
        </div>
    </div>

<div id="reportModal" class="modal">
        <div class="modal-content report-modal">
            <h4>¿Por qué deseas reportar al usuario?</h4>
            <form id="reportForm" class="report-options">
                <label><input type="radio" name="reason" value="inapropiado"> Comportamiento inapropiado</label>
                <label><input type="radio" name="reason" value="ofensivo"> Lenguaje ofensivo</label>
                <label><input type="radio" name="reason" value="spam"> Publicidad o spam</label>
                <label><input type="radio" name="reason" value="acoso"> Acoso o intimidación</label>
                <label><input type="radio" name="reason" value="desinformacion"> Difusión de desinformación</label>
                <label><input type="radio" name="reason" value="privacidad"> Violación de privacidad</label>
                <label><input type="radio" name="reason" value="otro"> Otro</label>
                <textarea id="otherReason" name="otherReason" placeholder="Describe el motivo (Opcional)..."></textarea>
                <button type="submit" class="report-button">Enviar reporte</button>
            </form>
        </div>
    </div>

        <script src="../ASSETS/JS/script5.js"></script> 
</body>
</html>