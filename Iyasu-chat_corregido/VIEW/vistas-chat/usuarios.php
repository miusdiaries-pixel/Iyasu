<?php 
session_start();
include_once "conexion.php";

if (!isset($_SESSION['documento_usr'])) { 
    header("Location: ../Iyasu6.php"); 
    exit(); 
}

// Obtener el rol y el documento del usuario
$documento_usr = isset($_SESSION['documento_usr']) ? mysqli_real_escape_string($conexion, $_SESSION['documento_usr']) : '';
$user_role = isset($_SESSION['rol']) ? $_SESSION['rol'] : '';
$user_id = $_SESSION['id_usuario'] ?? 0;

// Definir la URL de destino según el rol
$back_url = '../Iyasu6.php';

if ($user_role === 'paciente') {
    $back_url = '../Iyasu7.php';
} else if ($user_role === 'profesional') {
    $back_url = '../Iyasu10.php';
}

// Obtener usuarios con citas confirmadas según el rol
$usuarios_chat = [];

if ($user_role === 'paciente') {
    // Para pacientes: obtener profesionales con citas confirmadas
    $sql_citas = "SELECT DISTINCT u.id_usuario, u.documento, u.nickname, u.foto_perfil_url, u.estado, 
                         p.nombres, p.apellidos, p.especialidad
                  FROM citas c 
                  JOIN profesional p ON c.id_profesional = p.id_usuario 
                  JOIN usuario u ON p.id_usuario = u.id_usuario
                  WHERE c.id_paciente = ? AND c.estado = 'confirmada'
                  ORDER BY u.id_usuario DESC";
    
    $stmt = $conexion->prepare($sql_citas);
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $usuarios_chat[] = $row;
        }
        $stmt->close();
    }
} else if ($user_role === 'profesional') {
    // Para profesionales: obtener pacientes con citas confirmadas
    $sql_citas = "SELECT DISTINCT u.id_usuario, u.documento, u.nickname, u.foto_perfil_url, u.estado,
                         p.nombres, p.apellidos, p.curso
                  FROM citas c 
                  JOIN paciente p ON c.id_paciente = p.id_usuario 
                  JOIN usuario u ON p.id_usuario = u.id_usuario
                  WHERE c.id_profesional = ? AND c.estado = 'confirmada'
                  ORDER BY u.id_usuario DESC";
    
    $stmt = $conexion->prepare($sql_citas);
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $usuarios_chat[] = $row;
        }
        $stmt->close();
    }
} else if ($user_role === 'administrador') {
    // Para administradores: mostrar todos los usuarios (excepto otros administradores)
    $sql = "SELECT * FROM usuario 
            WHERE NOT documento = '{$documento_usr}' 
            AND rol != 'administrador'
            ORDER BY id_usuario DESC";
    $query = mysqli_query($conexion, $sql);
    while ($row = mysqli_fetch_assoc($query)) {
        $usuarios_chat[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Chat en tiempo real</title>
    <link rel="icon" type="image/png" href="../../ASSETS/IMG/Logo.png">
    <link rel="stylesheet" href="../../ASSETS/css-chat/estilos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css"/>
</head>
<body>
    <div class="wrapper">
        <section class="users">
            <header>
                <div class="content">
                    <?php 
                        $sq = "SELECT * FROM usuario WHERE documento = '{$documento_usr}'";
                        $sql = mysqli_query($conexion, $sq);
                        
                        if(mysqli_num_rows($sql) > 0){
                            $row = mysqli_fetch_assoc($sql);
                        } else {
                            $row = ['foto_perfil_url' => '/Iyasu-chat_corregido/ASSETS/IMG/Foto predeterminada.png', 'nickname' => 'Usuario Desconocido', 'estado' => 'Desconectado', 'documento' => '0'];
                        }
                        
                        $foto_url = $row['foto_perfil_url'];
                        
                        if (strpos($foto_url, '/') !== 0) {
                            $foto_url = '/' . $foto_url;
                        }
                        
                        $foto_url = str_replace(' ', '%20', $foto_url);
                    ?>
                    <img src="<?php echo $foto_url; ?>" alt=""> 
                    
                    <div class="details">
                        <span><?php echo $row['nickname'] ?></span>
                        <p><?php echo $row['estado']; ?></p>
                    </div>
                </div>
                
                <a href="<?php echo $back_url; ?>" class="logout">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
                
            </header>
            
            <div class="search">
                <span class="text">
                    <?php 
                        if ($user_role === 'paciente') {
                            echo "Seleccione un profesional con cita confirmada para chatear";
                        } else if ($user_role === 'profesional') {
                            echo "Seleccione un paciente con cita confirmada para chatear";
                        } else {
                            echo "Seleccione un usuario para iniciar el chat";
                        }
                    ?>
                </span>
                <input type="text" placeholder="Ingrese el nombre para buscar ...">
                <button><i class="fas fa-search"></i></button>
            </div>
            <div class="users-list">
                <?php
                if (empty($usuarios_chat)) {
                    echo '<div class="text no-users">';
                    if ($user_role === 'paciente') {
                        echo '<p>No tienes profesionales con citas confirmadas para chatear.</p>';
                    } else if ($user_role === 'profesional') {
                        echo '<p>No tienes pacientes con citas confirmadas para chatear.</p>';
                    } else {
                        echo '<p>No hay usuarios disponibles para chatear.</p>';
                    }
                    echo '</div>';
                } else {
                    foreach ($usuarios_chat as $row) {
                        // Obtener el último mensaje
                        $user_documento = mysqli_real_escape_string($conexion, $row['documento']);
                        $sql2 = "SELECT * FROM mensajes_chat WHERE (id_receptor = '{$user_documento}'
                                OR id_emisor = '{$user_documento}') AND (id_emisor = '{$documento_usr}' 
                                OR id_receptor = '{$documento_usr}') ORDER BY id_mensaje DESC LIMIT 1";
                                
                        $query2 = mysqli_query($conexion, $sql2);
                        $row2 = mysqli_fetch_assoc($query2);
                        (mysqli_num_rows($query2) > 0) ? $result = $row2['mensaje'] : $result ="No hay mensajes disponibles";
                        (strlen($result) > 28) ? $msg =  substr($result, 0, 28) . '...' : $msg = $result;
                        
                        if(isset($row2['id_emisor'])){
                            ($documento_usr == $row2['id_emisor']) ? $you = "Tú: " : $you = "";
                        }else{
                            $you = "";
                        }
                        
                        ($row['estado'] == "Desconectado ahora") ? $offline = "offline" : $offline = "";
                        
                        // Manejar imagen de perfil
                        $foto_url = $row['foto_perfil_url'];
                        if (empty($foto_url)) {
                            $foto_url = '/Iyasu-chat_corregido/ASSETS/IMG/Foto predeterminada.png';
                        } else if (strpos($foto_url, '/') !== 0) {
                            $foto_url = '/Iyasu-chat_corregido/' . $foto_url;
                        }
                        $foto_url = str_replace(' ', '%20', $foto_url);
                        
                        echo '<a href="../../VIEW/vistas-chat/chat.php?id_usuario='. $row['documento'] .'">
                                <div class="content">
                                <img src="'. $foto_url .'" alt="">
                                <div class="details">
                                    <span>'. $row['nickname'] .'</span>';
                        
                        // Mostrar información adicional según el rol
                        if ($user_role === 'paciente' && isset($row['especialidad'])) {
                            echo '<p class="especialidad">'. $row['especialidad'] .'</p>';
                        } else if ($user_role === 'profesional' && isset($row['curso'])) {
                            echo '<p class="curso">Curso '. $row['curso'] .'</p>';
                        }
                        
                        echo '<p class="last-message">'. $you . $msg .'</p>
                                </div>
                                </div>
                                <div class="status-dot '. $offline .'"><i class="fas fa-circle"></i></div>
                            </a>';
                    }
                }
                ?>
            </div>
        </section>
    </div>

    <script src="../../ASSETS/js-chat/usuarios.js"></script>
</body>
</html>