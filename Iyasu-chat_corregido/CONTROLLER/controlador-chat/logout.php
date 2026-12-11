<?php
    session_start();
    
    // ** OPCIONAL: Si quieres marcar el usuario como 'activo' ANTES de cerrar sesión.
    // Esto asegura que al menos esté en un estado VÁLIDO ('activo') si no está inhabilitado.
    if (isset($_SESSION['documento_usr'])) {
        include_once "conexion.php";
        
        $logout_id = mysqli_real_escape_string($conexion, $_SESSION['documento_usr']);
        
        if (!empty($logout_id)) {
            // Ponemos el estado de vuelta a 'activo' (el estado normal de un usuario)
            // Esto es más limpio que 'Desconectado ahora' en la columna ENUM.
            $status = "activo"; 
            
            // Usamos $conexion, la variable de tu archivo conexion.php
            // La consulta solo se ejecutará si la variable de sesión existe.
            $sql = mysqli_query($conexion, "UPDATE usuario SET estado = '{$status}' WHERE documento='{$logout_id}'");
        }
    }
    
    // 1. CERRAR SESIÓN (esto debe ejecutarse siempre)
    session_unset();
    session_destroy();
    
    // 2. REDIRIGIR
    header("location: ../../VIEW/Iyasu6.php");
    exit();

?>