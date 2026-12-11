<?php 
session_start();

if (isset($_SESSION['documento_usr'])) {
    include_once "conexion.php";
    
    $outgoing_id = mysqli_real_escape_string($conexion, $_SESSION['documento_usr']);
    $current_user_id = $_SESSION['id_usuario'] ?? 0;
    $user_role = $_SESSION['rol'] ?? '';

    if (isset($_POST['incoming_id']) && isset($_POST['message'])) {
        $incoming_id = mysqli_real_escape_string($conexion, $_POST['incoming_id']);
        $message = mysqli_real_escape_string($conexion, $_POST['message']);

        // Validar permisos antes de enviar mensaje
        $has_permission = false;
        
        if ($user_role === 'paciente') {
            $sql_check = "SELECT COUNT(*) as count FROM citas c 
                          JOIN profesional p ON c.id_profesional = p.id_usuario 
                          JOIN usuario u ON p.id_usuario = u.id_usuario
                          WHERE c.id_paciente = ? 
                          AND u.documento = ?
                          AND c.estado = 'confirmada'";
            
            $stmt = $conexion->prepare($sql_check);
            if ($stmt) {
                $stmt->bind_param("is", $current_user_id, $incoming_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();
                $has_permission = ($row['count'] > 0);
                $stmt->close();
            }
            
        } else if ($user_role === 'profesional') {
            $sql_check = "SELECT COUNT(*) as count FROM citas c 
                          JOIN paciente p ON c.id_paciente = p.id_usuario 
                          JOIN usuario u ON p.id_usuario = u.id_usuario
                          WHERE c.id_profesional = ? 
                          AND u.documento = ?
                          AND c.estado = 'confirmada'";
            
            $stmt = $conexion->prepare($sql_check);
            if ($stmt) {
                $stmt->bind_param("is", $current_user_id, $incoming_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();
                $has_permission = ($row['count'] > 0);
                $stmt->close();
            }
            
        } else if ($user_role === 'administrador') {
            $has_permission = true;
        }

        if (!$has_permission) {
            echo "error: No tiene permiso para enviar mensajes a este usuario";
            exit();
        }

        if (!empty($message)) {
            // Resto del código para insertar el mensaje...
            $sql = mysqli_query($conexion, "INSERT INTO mensajes_chat (id_emisor, id_receptor, mensaje)
                                            VALUES ('{$outgoing_id}', '{$incoming_id}', '{$message}')") or die(mysqli_error($conexion));
            
            if($sql) {
                echo "success";
            } else {
                echo "error: " . mysqli_error($conexion);
            }
        } else {
            echo "error: Mensaje vacío";
        }
    } else {
        echo "error: Datos POST incompletos";
    }
} else {
    echo "error: No hay sesión activa";
}
?>