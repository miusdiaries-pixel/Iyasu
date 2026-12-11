<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Iyasu - Muro</title>
    <link rel="stylesheet" href="../ASSETS/CSS/estilo15.css" />
    <link rel="icon" type="image/png" href="../ASSETS/IMG/Logo.png" />
    <script src="https://kit.fontawesome.com/4b3d9c839b.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="contenedor">
        <header class="cabecera">
            <div class="header-container">
                <div class="logo-titulo">
                    <div class="circle">
                        <a href="../VIEW/Iyasu1.php">
                            <img src="../ASSETS/IMG/Logo.png" alt="Logo Iyasu">
                        </a>
                    </div>
                    <div class="titulo">
                        <a href="../VIEW/Iyasu1.php">
                            <h1>Iyasu</h1>
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <main class="cuerpo">
            <?php
            // Incluir el archivo de conexión a la base de datos
            require_once("../CONTROLLER/conexion.php");

            // Consulta CORREGIDA para obtener las publicaciones activas
            $sql = "SELECT p.contenido, p.fecha_publicacion, p.hora_publicacion, p.estado,
                           u.nickname, u.rol, u.id_usuario, u.foto_perfil_url,
                           COALESCE(a.nombres, pr.nombres, pa.nombres, u.nickname) AS nombre_completo_o_nickname,
                           pr.especialidad AS especialidad_profesional
                    FROM publicacion p
                    LEFT JOIN usuario u ON u.id_usuario = COALESCE(p.id_administrador_autor, p.id_profesional_autor, p.id_paciente_autor)
                    LEFT JOIN administrador a ON p.id_administrador_autor = a.id_usuario
                    LEFT JOIN profesional pr ON p.id_profesional_autor = pr.id_usuario
                    LEFT JOIN paciente pa ON p.id_paciente_autor = pa.id_usuario
                    WHERE p.estado = 'activa'
                    ORDER BY p.fecha_publicacion DESC, p.hora_publicacion DESC";

            $resultado = $conexion->query($sql);

            if ($resultado->num_rows > 0) {
                // Iterar sobre cada publicación
                while ($fila = $resultado->fetch_assoc()) {
                    $clase_publicacion = '';
                    $info_adicional = '';
                    
                    // CORREGIR la ruta de la imagen - MEJORADO
                    $ruta_imagen = '../ASSETS/IMG/Foto predeterminada.png'; // Valor por defecto
                    
                    if (!empty($fila['foto_perfil_url'])) {
                        $ruta_foto = $fila['foto_perfil_url'];
                        
                        // Si la ruta empieza con '/', quitamos la barra inicial
                        if (strpos($ruta_foto, '/') === 0) {
                            $ruta_foto = ltrim($ruta_foto, '/');
                        }
                        
                        // Construir rutas posibles
                        $rutas_posibles = [
                            '../' . $ruta_foto,
                            $ruta_foto,
                            '../ASSETS/UPLOADS/PROFILE_PICS/' . basename($ruta_foto),
                            str_replace('/Iyasu-chat_corregido/', '../', $ruta_foto)
                        ];
                        
                        // Verificar cuál ruta existe
                        foreach ($rutas_posibles as $ruta) {
                            if (file_exists($ruta)) {
                                $ruta_imagen = $ruta;
                                break;
                            }
                        }
                    }

                    // Determinar la clase CSS y la información adicional según el rol
                    switch ($fila['rol']) {
                        case 'paciente':
                            $clase_publicacion = 'user';
                            $info_adicional = 'Paciente';
                            break;
                        case 'administrador':
                            $clase_publicacion = 'admin';
                            $info_adicional = 'Administrador';
                            break;
                        case 'profesional':
                            $clase_publicacion = 'especialista';
                            $info_adicional = $fila['especialidad_profesional'] ? htmlspecialchars($fila['especialidad_profesional']) : 'Especialista';
                            break;
                        default:
                            $clase_publicacion = 'user';
                            break;
                    }

                    // Formatear la fecha y calcular el tiempo transcurrido
                    $fecha_hora_publicacion = new DateTime($fila['fecha_publicacion'] . ' ' . $fila['hora_publicacion']);
                    $ahora = new DateTime();
                    $intervalo = $ahora->diff($fecha_hora_publicacion);

                    $tiempo_transcurrido = '';
                    if ($intervalo->y > 0) {
                        $tiempo_transcurrido = 'Hace ' . $intervalo->y . ($intervalo->y == 1 ? ' año' : ' años');
                    } elseif ($intervalo->m > 0) {
                        $tiempo_transcurrido = 'Hace ' . $intervalo->m . ($intervalo->m == 1 ? ' mes' : ' meses');
                    } elseif ($intervalo->d > 0) {
                        $tiempo_transcurrido = 'Hace ' . $intervalo->d . ($intervalo->d == 1 ? ' día' : ' días');
                    } elseif ($intervalo->h > 0) {
                        $tiempo_transcurrido = 'Hace ' . $intervalo->h . ($intervalo->h == 1 ? ' hora' : ' horas');
                    } elseif ($intervalo->i > 0) {
                        $tiempo_transcurrido = 'Hace ' . $intervalo->i . ($intervalo->i == 1 ? ' minuto' : ' minutos');
                    } else {
                        $tiempo_transcurrido = 'Hace unos segundos';
                    }

                    // Mostrar la publicación
                    echo '<article class="tarjeta-publicacion ' . $clase_publicacion . '">';
                    echo '  <div class="info-usuario">';
                    echo '    <img src="' . $ruta_imagen . '" alt="Foto de perfil de ' . htmlspecialchars($fila['nickname']) . '" class="foto-perfil" onerror="this.src=\'../ASSETS/IMG/Foto predeterminada.png\'" />';
                    echo '    <div>';
                    echo '      <strong>' . htmlspecialchars($fila['nickname']) . '</strong><br/>';
                    if (!empty($info_adicional)) {
                        echo '      <small>' . $info_adicional . ' • ' . $tiempo_transcurrido . '</small>';
                    } else {
                        echo '      <small>' . $tiempo_transcurrido . '</small>';
                    }
                    echo '    </div>';
                    echo '  </div>';
                    echo '  <div class="contenido-publicacion">' . $fila['contenido'] . '</div>';
                    echo '</article>';
                }
            } else {
                echo '<div class="sin-publicaciones">';
                echo '  <p>No hay publicaciones disponibles en este momento.</p>';
                echo '</div>';
            }

            // Cerrar la conexión
            $conexion->close();
            ?>
        </main>

        <footer class="pie">
            <article class="cajita-1">
                <h2>"Sanemos juntos"</h2>
                <p>&copy; Iyasu 2025</p>
            </article>
        </footer>
    </div>
</body>
</html>