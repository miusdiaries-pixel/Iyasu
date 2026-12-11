<?php 
session_start();
include_once "conexion.php";

if(!isset($_SESSION['documento_usr'])){
    header("location: ../Iyasu6.php");
    exit();
}

$user_id = mysqli_real_escape_string($conexion, $_GET['id_usuario']);
$current_user_id = $_SESSION['id_usuario'] ?? 0;
$user_role = $_SESSION['rol'] ?? '';

// Validar que el usuario actual tenga permiso para chatear con el usuario destino
$has_permission = false;

if ($user_role === 'paciente') {
    // Verificar si el paciente tiene cita confirmada con este profesional
    $sql_check = "SELECT COUNT(*) as count FROM citas c 
                  JOIN profesional p ON c.id_profesional = p.id_usuario 
                  JOIN usuario u ON p.id_usuario = u.id_usuario
                  WHERE c.id_paciente = ? 
                  AND u.documento = ?
                  AND c.estado = 'confirmada'";
    
    $stmt = $conexion->prepare($sql_check);
    if ($stmt) {
        $stmt->bind_param("is", $current_user_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $has_permission = ($row['count'] > 0);
        $stmt->close();
    }
    
} else if ($user_role === 'profesional') {
    // Verificar si el profesional tiene cita confirmada con este paciente
    $sql_check = "SELECT COUNT(*) as count FROM citas c 
                  JOIN paciente p ON c.id_paciente = p.id_usuario 
                  JOIN usuario u ON p.id_usuario = u.id_usuario
                  WHERE c.id_profesional = ? 
                  AND u.documento = ?
                  AND c.estado = 'confirmada'";
    
    $stmt = $conexion->prepare($sql_check);
    if ($stmt) {
        $stmt->bind_param("is", $current_user_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $has_permission = ($row['count'] > 0);
        $stmt->close();
    }
    
} else if ($user_role === 'administrador') {
    // Administradores pueden chatear con todos
    $has_permission = true;
}

if (!$has_permission) {
    header("location: usuarios.php");
    exit();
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
    <section class="chat-area">
      <header>
        <?php 
          $sql = mysqli_query($conexion, "SELECT * FROM usuario WHERE documento = '{$user_id}'"); 
          
          if(mysqli_num_rows($sql) > 0){
            $row = mysqli_fetch_assoc($sql);
          }else{
            header("location: usuarios.php");
            exit(); 
          }

          // ✅ CORRECCIÓN MEJORADA: Manejar rutas de imágenes correctamente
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
        ?>
        <a href="usuarios.php" class="back-icon"><i class="fas fa-arrow-left"></i></a>
        <img src="<?php echo $foto_url; ?>" alt="" onerror="this.src='/Iyasu-chat_corregido/ASSETS/IMG/Foto%20predeterminada.png'">
        <div class="details">
          <span><?php echo $row['nickname'] ?></span>
          <p><?php echo $row['estado']; ?></p>
        </div>
      </header>
      <div class="chat-box">

      </div>
      <form action="#" class="typing-area">
        <input type="text" class="incoming_id" name="incoming_id" id="incoming_id" value="<?php echo $user_id; ?>" hidden>
        <input type="text" name="message" class="input-field" placeholder="Escribe un mensaje aquí ..." autocomplete="off">
        <button><i class="fab fa-telegram-plane"></i></button>
      </form>
    </section>
  </div>

  <script src="../../ASSETS/js-chat/chat.js"></script>

</body>
</html>