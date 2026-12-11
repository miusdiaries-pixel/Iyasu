<?php 
session_start();
if(isset($_SESSION['documento_usr'])){
    include_once "conexion.php";
    
    // Sanitizar ID de sesión
    $outgoing_id = mysqli_real_escape_string($conexion, $_SESSION['documento_usr']);
    
    // Validar y sanitizar el incoming_id
    if(!isset($_POST['incoming_id']) || empty($_POST['incoming_id'])) {
        die("Error: incoming_id no recibido");
    }
    
    $incoming_id = mysqli_real_escape_string($conexion, $_POST['incoming_id']);
    
    $output = "";
    
    // 1. INICIALIZAR $stmt a NULL
    $stmt = null; 

    // Consulta mejorada con prepared statements (asumiendo IDs numéricos)
    $sql = "SELECT m.*, u.foto_perfil_url, u.nickname 
            FROM mensajes_chat m 
            LEFT JOIN usuario u ON u.documento = m.id_emisor
            WHERE (m.id_emisor = ? AND m.id_receptor = ?)
            OR (m.id_emisor = ? AND m.id_receptor = ?) 
            ORDER BY m.id_mensaje";
    
    $stmt = mysqli_prepare($conexion, $sql);
    
    // 2. Comprobar que $stmt fue asignado correctamente antes de usarlo
    if($stmt) {
        // Asumiendo que id_emisor y id_receptor son de tipo INTEGER (i)
        // Ya que 'documento' en tu BD es INT UNSIGNED.
        mysqli_stmt_bind_param($stmt, "iiii", $outgoing_id, $incoming_id, $incoming_id, $outgoing_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if(mysqli_num_rows($result) > 0){
            while($row = mysqli_fetch_assoc($result)){
                // Sanitizar el mensaje para evitar XSS
                $mensaje = htmlspecialchars($row['mensaje']);
                $foto_perfil = htmlspecialchars($row['foto_perfil_url']);
                $nickname = htmlspecialchars($row['nickname']);
                
                // Función para formatear la hora
                $hora_formateada = date('H:i', strtotime($row['fecha_hora']));
                
                if($row['id_emisor'] == $outgoing_id){
                    $output .= '<div class="chat outgoing">
                                <div class="details">
                                    <p>'. $mensaje .'</p>
                                    <span class="time">'. $hora_formateada .'</span>
                                </div>
                                </div>';
                }else{
                    // ✅ CORRECCIÓN MEJORADA: Manejar rutas de imágenes correctamente
                    $foto_url = $foto_perfil;
                    
                    // Si está vacío o es nulo, usar imagen predeterminada
                    if (empty($foto_url)) {
                        $foto_url = '/Iyasu-chat_corregido/ASSETS/IMG/Foto predeterminada.png';
                    }
                    // Si la ruta no empieza con /, hacerla absoluta desde la raíz del proyecto
                    else if (strpos($foto_url, '/') !== 0) {
                        $foto_url = '/Iyasu-chat_corregido/' . $foto_url;
                    }
                    
                    // Codificar espacios para URL
                    $foto_url_encoded = str_replace(' ', '%20', $foto_url);
                    
                    $output .= '<div class="chat incoming">
                                <img src="'. $foto_url_encoded .'" alt="'. $nickname .'" onerror="this.src=\'/Iyasu-chat_corregido/ASSETS/IMG/Foto%20predeterminada.png\'">
                                <div class="details">
                                    <p>'. $mensaje .'</p>
                                    <span class="time">'. $hora_formateada .'</span>
                                </div>
                                </div>';
                }
            }
        } else {
            $output .= '<div class="text no-messages">
                        <i class="fas fa-comments"></i>
                        <p>No hay mensajes disponibles. Una vez que envíe un mensaje, aparecerá aquí.</p>
                        </div>';
        }
        
        // 3. Cerrar el statement dentro del bloque IF
        mysqli_stmt_close($stmt);
    } else {
        $output .= '<div class="text error">Error al cargar los mensajes. Preparación fallida.</div>';
        error_log("Error en prepared statement: " . mysqli_error($conexion));
    }
    
    echo $output;
    
} else {
    header("Location: ../../VIEW/Iyasu6.php");
    exit();
}
?>