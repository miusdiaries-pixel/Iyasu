<?php
session_start();
include_once "conexion.php";

// 1. Obtener y sanitizar el documento, el rol y el término de búsqueda
$outgoing_id = mysqli_real_escape_string($conexion, $_SESSION['documento_usr']);
$user_role = isset($_SESSION['rol']) ? $_SESSION['rol'] : '';
$user_id = $_SESSION['id_usuario'] ?? 0;
$searchTerm = mysqli_real_escape_string($conexion, $_POST['searchTerm']);

$output = "";

// 2. Construir consulta según el rol y las citas confirmadas
if ($user_role === 'paciente') {
    $sql = "SELECT DISTINCT u.id_usuario, u.documento, u.nickname, u.foto_perfil_url, u.estado, 
                   p.nombres, p.apellidos, p.especialidad
            FROM citas c 
            JOIN profesional p ON c.id_profesional = p.id_usuario 
            JOIN usuario u ON p.id_usuario = u.id_usuario
            WHERE c.id_paciente = ? 
            AND c.estado = 'confirmada'
            AND (u.nickname LIKE '%{$searchTerm}%' OR p.nombres LIKE '%{$searchTerm}%' OR p.apellidos LIKE '%{$searchTerm}%')
            ORDER BY u.id_usuario DESC";
    
    $stmt = $conexion->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows > 0){
            while($row = $result->fetch_assoc()){
                // Código para mostrar cada usuario (similar al de usuarios.php)
                $user_documento = mysqli_real_escape_string($conexion, $row['documento']);
                $sql2 = "SELECT * FROM mensajes_chat WHERE (id_receptor = '{$user_documento}'
                        OR id_emisor = '{$user_documento}') AND (id_emisor = '{$outgoing_id}' 
                        OR id_receptor = '{$outgoing_id}') ORDER BY id_mensaje DESC LIMIT 1";
                        
                $query2 = mysqli_query($conexion, $sql2);
                $row2 = mysqli_fetch_assoc($query2);
                (mysqli_num_rows($query2) > 0) ? $result_msg = $row2['mensaje'] : $result_msg ="No hay mensajes disponibles";
                (strlen($result_msg) > 28) ? $msg =  substr($result_msg, 0, 28) . '...' : $msg = $result_msg;
                
                if(isset($row2['id_emisor'])){
                    ($outgoing_id == $row2['id_emisor']) ? $you = "Tú: " : $you = "";
                }else{
                    $you = "";
                }
                
                ($row['estado'] == "Desconectado ahora") ? $offline = "offline" : $offline = "";
                
                $foto_url = $row['foto_perfil_url'];
                if (empty($foto_url)) {
                    $foto_url = '/Iyasu-chat_corregido/ASSETS/IMG/Foto predeterminada.png';
                } else if (strpos($foto_url, '/') !== 0) {
                    $foto_url = '/Iyasu-chat_corregido/' . $foto_url;
                }
                $foto_url = str_replace(' ', '%20', $foto_url);
                
                $output .= '<a href="../../VIEW/vistas-chat/chat.php?id_usuario='. $row['documento'] .'">
                            <div class="content">
                            <img src="'. $foto_url .'" alt="">
                            <div class="details">
                                <span>'. $row['nickname'] .'</span>';
                
                if (isset($row['especialidad'])) {
                    $output .= '<p class="especialidad">'. $row['especialidad'] .'</p>';
                }
                
                $output .= '<p class="last-message">'. $you . $msg .'</p>
                            </div>
                            </div>
                            <div class="status-dot '. $offline .'"><i class="fas fa-circle"></i></div>
                        </a>';
            }
        } else {
            $output .= 'No se encontraron profesionales con citas confirmadas que coincidan con su búsqueda.';
        }
        $stmt->close();
    }
    
} else if ($user_role === 'profesional') {
    $sql = "SELECT DISTINCT u.id_usuario, u.documento, u.nickname, u.foto_perfil_url, u.estado,
                   p.nombres, p.apellidos, p.curso
            FROM citas c 
            JOIN paciente p ON c.id_paciente = p.id_usuario 
            JOIN usuario u ON p.id_usuario = u.id_usuario
            WHERE c.id_profesional = ? 
            AND c.estado = 'confirmada'
            AND (u.nickname LIKE '%{$searchTerm}%' OR p.nombres LIKE '%{$searchTerm}%' OR p.apellidos LIKE '%{$searchTerm}%')
            ORDER BY u.id_usuario DESC";
    
    $stmt = $conexion->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows > 0){
            while($row = $result->fetch_assoc()){
                // Código similar para mostrar pacientes...
                $user_documento = mysqli_real_escape_string($conexion, $row['documento']);
                $sql2 = "SELECT * FROM mensajes_chat WHERE (id_receptor = '{$user_documento}'
                        OR id_emisor = '{$user_documento}') AND (id_emisor = '{$outgoing_id}' 
                        OR id_receptor = '{$outgoing_id}') ORDER BY id_mensaje DESC LIMIT 1";
                        
                $query2 = mysqli_query($conexion, $sql2);
                $row2 = mysqli_fetch_assoc($query2);
                (mysqli_num_rows($query2) > 0) ? $result_msg = $row2['mensaje'] : $result_msg ="No hay mensajes disponibles";
                (strlen($result_msg) > 28) ? $msg =  substr($result_msg, 0, 28) . '...' : $msg = $result_msg;
                
                if(isset($row2['id_emisor'])){
                    ($outgoing_id == $row2['id_emisor']) ? $you = "Tú: " : $you = "";
                }else{
                    $you = "";
                }
                
                ($row['estado'] == "Desconectado ahora") ? $offline = "offline" : $offline = "";
                
                $foto_url = $row['foto_perfil_url'];
                if (empty($foto_url)) {
                    $foto_url = '/Iyasu-chat_corregido/ASSETS/IMG/Foto predeterminada.png';
                } else if (strpos($foto_url, '/') !== 0) {
                    $foto_url = '/Iyasu-chat_corregido/' . $foto_url;
                }
                $foto_url = str_replace(' ', '%20', $foto_url);
                
                $output .= '<a href="../../VIEW/vistas-chat/chat.php?id_usuario='. $row['documento'] .'">
                            <div class="content">
                            <img src="'. $foto_url .'" alt="">
                            <div class="details">
                                <span>'. $row['nickname'] .'</span>';
                
                if (isset($row['curso'])) {
                    $output .= '<p class="curso">Curso '. $row['curso'] .'</p>';
                }
                
                $output .= '<p class="last-message">'. $you . $msg .'</p>
                            </div>
                            </div>
                            <div class="status-dot '. $offline .'"><i class="fas fa-circle"></i></div>
                        </a>';
            }
        } else {
            $output .= 'No se encontraron pacientes con citas confirmadas que coincidan con su búsqueda.';
        }
        $stmt->close();
    }
    
} else if ($user_role === 'administrador') {
    // Para administradores: búsqueda normal
    $sql = "SELECT * FROM usuario 
            WHERE NOT documento = '{$outgoing_id}' 
            AND rol != 'administrador'
            AND (nickname LIKE '%{$searchTerm}%') 
            ORDER BY id_usuario DESC";

    $query = mysqli_query($conexion, $sql);
    
    if(mysqli_num_rows($query) > 0){
        include_once "data.php";
    }else{
        $output .= 'No se encontró ningún usuario relacionado con su término de búsqueda.';
    }
}

echo $output;
?>