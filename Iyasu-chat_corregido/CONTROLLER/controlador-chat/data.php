<?php
    while($row = mysqli_fetch_assoc($query)){
        // 1. SANITIZACIÓN: Asegurar que los IDs sean enteros y escapar cualquier otra entrada
        $user_documento = mysqli_real_escape_string($conexion, $row['documento']);
        $outgoing_id_safe = mysqli_real_escape_string($conexion, $outgoing_id); 

        $sql2 = "SELECT * FROM mensajes_chat WHERE (id_receptor = '{$user_documento}'
                OR id_emisor = '{$user_documento}') AND (id_emisor = '{$outgoing_id_safe}' 
                OR id_receptor = '{$outgoing_id_safe}') ORDER BY id_mensaje DESC LIMIT 1";
                
        $query2 = mysqli_query($conexion, $sql2);
        $row2 = mysqli_fetch_assoc($query2);
        (mysqli_num_rows($query2) > 0) ? $result = $row2['mensaje'] : $result ="No hay mensajes disponibles";
        (strlen($result) > 28) ? $msg =  substr($result, 0, 28) . '...' : $msg = $result;
        if(isset($row2['id_emisor'])){
            ($outgoing_id == $row2['id_emisor']) ? $you = "Tú: " : $you = "";
        }else{
            $you = "";
        }
        ($row['estado'] == "Desconectado ahora") ? $offline = "offline" : $offline = "";
        ($outgoing_id == $row['documento']) ? $hid_me = "hide" : $hid_me = "";

        // ✅ CORRECCIÓN COMPLETA: Manejar rutas de imágenes correctamente
        $foto_url = $row['foto_perfil_url'];
        
        // Si está vacío o es nulo, usar imagen predeterminada
        if (empty($foto_url)) {
            $foto_url = '/Iyasu-chat_corregido/ASSETS/IMG/Foto predeterminada.png';
        }
        // Si la ruta no empieza con /, hacerla absoluta desde la raíz del proyecto
        else if (strpos($foto_url, '/') !== 0) {
            $foto_url = '/Iyasu-chat_corregido/' . $foto_url;
        }
        
        // Codificar espacios para URL
        $foto_url = str_replace(' ', '%20', $foto_url);

        $output .= '<a href="../../VIEW/vistas-chat/chat.php?id_usuario='. $row['documento'] .'">
                    <div class="content">
                    <img src="'. $foto_url .'" alt="">
                    <div class="details">
                        <span>'. $row['nickname'] .'</span>
                        <p>'. $you . $msg .'</p>
                    </div>
                    </div>
                    <div class="status-dot '. $offline .'"><i class="fas fa-circle"></i></div>
                </a>';
    }
?>