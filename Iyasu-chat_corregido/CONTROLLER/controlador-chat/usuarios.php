<?php
    session_start();
    include_once "conexion.php";
    
    // 1. Obtener y sanitizar el documento y el rol del usuario conectado
    $outgoing_id = mysqli_real_escape_string($conexion, $_SESSION['documento_usr']);
    // Asumimos que el rol del usuario está en $_SESSION['rol']
    $user_role = isset($_SESSION['rol']) ? mysqli_real_escape_string($conexion, $_SESSION['rol']) : '';
    
    $target_role_condition = "";

    // 2. Definir la condición de filtrado basada en el rol
    if ($user_role === 'paciente') {
        // Un paciente solo debe ver a los profesionales
        $target_role_condition = "AND rol = 'profesional'";
    } else if ($user_role === 'profesional') {
        // Un profesional solo debe ver a los pacientes
        $target_role_condition = "AND rol = 'paciente'";
    } 
    // Si el rol es 'administrador' o es indefinido, no aplicamos una restricción,
    // o puedes agregar: else if ($user_role === 'administrador') { $target_role_condition = "AND rol != 'administrador'"; }

    // 3. Construir la consulta SQL
    // Se mantiene la corrección de seguridad: comillas simples en el documento
    $sql = "SELECT * FROM usuario 
            WHERE NOT documento = '{$outgoing_id}' 
            {$target_role_condition} 
            ORDER BY id_usuario DESC";
            
    $query = mysqli_query($conexion, $sql);
    $output = "";
    
    if(mysqli_num_rows($query) == 0){
        $output .= "No hay usuarios disponibles para chatear bajo su rol.";
    }elseif(mysqli_num_rows($query) > 0){
        include_once "data.php"; 
    }
    
    echo $output;
?>