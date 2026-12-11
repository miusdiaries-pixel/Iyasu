<?php
// limpia_invitados.php
// Este script debe ser ejecutado en segundo plano, por ejemplo, con un cron job o Poor Man's Cron (AJAX).
// No debe imprimir nada en el navegador.

// Mejores prácticas para scripts de fondo:
ignore_user_abort(true); // Permite que el script siga ejecutándose aunque el usuario cierre el navegador.
set_time_limit(0);       // Asegura que no haya límite de tiempo de ejecución (si la BD es grande).

include_once('../conexion.php'); 

// Define el tiempo de inactividad (ej: 5 minutos = 300 segundos)
$tiempo_inactividad_segundos = 300; 
$contador_eliminados = 0; // Para debug

try {
    // Iniciar transacción (garantiza que todas las operaciones se completan o ninguna)
    $conexion->begin_transaction();

    // 1. Identificar a los invitados que han estado inactivos por el tiempo definido
    // La columna ultima_actividad de la tabla 'invitado' se actualiza automáticamente
    // en get_messages.php al hacer polling, manteniendo activo al usuario en chat.
    $sql_inactivos = "SELECT id_invitado FROM invitado 
                      WHERE TIMESTAMPDIFF(SECOND, ultima_actividad, NOW()) > ?";
    $stmt = $conexion->prepare($sql_inactivos);
    $stmt->bind_param("i", $tiempo_inactividad_segundos);
    $stmt->execute();
    $result = $stmt->get_result();

    $ids_inactivos = [];
    while ($row = $result->fetch_assoc()) {
        $ids_inactivos[] = $row['id_invitado'];
    }
    $stmt->close();
    
    if (!empty($ids_inactivos)) {
        $contador_eliminados = count($ids_inactivos);
        $placeholders = implode(',', array_fill(0, $contador_eliminados, '?'));
        $types = str_repeat('i', $contador_eliminados);

        // 2. Desvincular a sus parejas (establecer id_pareja a NULL)
        // Esto es CRÍTICO para liberar a la pareja del inactivo.
        $sql_romper_pareja = "UPDATE invitado SET id_pareja = NULL WHERE id_pareja IN ($placeholders)";
        $stmt_romper = $conexion->prepare($sql_romper_pareja);
        $stmt_romper->bind_param($types, ...$ids_inactivos);
        $stmt_romper->execute();
        $stmt_romper->close();
        
        // 3. Eliminar mensajes de los invitados inactivos (usando mensajes_anonimo)
        $sql_eliminar_mensajes = "DELETE FROM mensajes_anonimo WHERE id_envia IN ($placeholders) OR id_recibe IN ($placeholders)";
        $stmt_eliminar_mensajes = $conexion->prepare($sql_eliminar_mensajes);
        // Bindear los IDs dos veces, una para id_envia y otra para id_recibe
        $stmt_eliminar_mensajes->bind_param($types . $types, ...array_merge($ids_inactivos, $ids_inactivos));
        $stmt_eliminar_mensajes->execute();
        $stmt_eliminar_mensajes->close();
        
        // 4. Eliminar los invitados inactivos de la tabla invitado
        // Las tablas 'reporte' y 'bloqueos_reportes' tienen ON DELETE SET NULL, 
        // por lo que sus registros se mantendrán.
        $sql_eliminar_invitados = "DELETE FROM invitado WHERE id_invitado IN ($placeholders)";
        $stmt_eliminar_invitados = $conexion->prepare($sql_eliminar_invitados);
        $stmt_eliminar_invitados->bind_param($types, ...$ids_inactivos);
        $stmt_eliminar_invitados->execute();
        $stmt_eliminar_invitados->close();

        // Si todo funcionó, confirmar los cambios
        $conexion->commit();
    } else {
         // Si no hay inactivos, se hace commit de una transacción vacía o no se hace nada
         $conexion->commit();
    }

} catch (Exception $e) {
    // En caso de cualquier error, deshacer la transacción y registrar el fallo.
    if (isset($conexion) && is_object($conexion) && method_exists($conexion, 'rollback')) {
        $conexion->rollback();
    }
    // Opcional: Puedes loguear el error en un archivo o log del servidor
    error_log("FATAL ERROR en limpiar_invitados.php: " . $e->getMessage()); 
} finally {
    // Cerrar la conexión
    if (isset($conexion) && is_object($conexion) && method_exists($conexion, 'close')) {
        $conexion->close();
    }
}
// Es crucial salir sin imprimir nada, para no interferir con el AJAX.
exit;