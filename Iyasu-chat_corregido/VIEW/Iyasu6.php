<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iyasu - Iniciar Sesión</title>
    <link rel="stylesheet" href="../ASSETS/CSS/estilo6.css"> 
    <link rel="icon" type="image/png" href="../ASSETS/IMG/Logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>


    <?php
    // Este bloque PHP debe ir aquí, al inicio del body, para mostrar las alertas
    if (isset($_GET['error'])) {
        $error_message = '';
        switch ($_GET['error']) {
            case 'campos_vacios':
                $error_message = 'Por favor, complete todos los campos.';
                break;
            case 'credenciales_invalidas':
                $error_message = 'Documento o contraseña incorrectos.';
                break;
            case 'cuenta_inactiva':
                $error_message = 'Tu cuenta no está activa. Por favor, contacta al administrador.';
                break;
            case 'rol_invalido':
                $error_message = 'Error en el rol de usuario. Por favor, contacta al soporte.';
                break;
            // Puedes añadir más casos si tienes otros tipos de errores
        }

        if (!empty($error_message)) {
            // Usa JavaScript alert() para mostrar el mensaje
            echo '<script>alert("' . htmlspecialchars($error_message) . '");</script>';
        }
    }
    ?>

    <div class="contenedor cajon">
        <header class="cabecera caja1">
            <h1>Iyasu</h1>
        </header>

        <nav class="menu caja2">
    <button class="btn-ham">☰</button>
    <ul class="lista" id="menu-lista">
        <button class="close-menu-btn">×</button>
        <li class="titulo-menu menu-item"><a href="#">Menú</a></li>

        <li class="menu-item azul">
            <a href="#" class="menu-link">Acerca de</a>
            <ul class="submenu">
                <li><a href="../VIEW/Iyasu16.php#que_es">¿Qué es Iyasu?</a></li>
                <li><a href="../VIEW/Iyasu16.php#mision_valores">Misión y valores</a></li>
                <li><a href="../VIEW/Iyasu16.php#compromiso">Compromiso</a></li>
                <li><a href="../VIEW/Iyasu16.php#terminos_condiciones">Términos y condiciones</a></li>
                <li><a href="../VIEW/Iyasu16.php#politica_privacidad">Política de privacidad</a></li>
                <li><a href="../VIEW/Iyasu16.php#contacto">Contacto</a></li>
            </ul>
        </li>

        <li class="menu-item rosa">
            <a href="#" class="menu-link">Consejos y ayuda</a>
            <ul class="submenu">
                <li><a href="../VIEW/Iyasu16.php#tecnicas_respiracion">Técnicas de respiración</a></li>
                <li><a href="../VIEW/Iyasu16.php#sentirse_mejor">¿Cómo sentirse mejor?</a></li>
                <li><a href="../VIEW/Iyasu16.php#habitos_rutina">Hábitos y rutina</a></li>
                <li><a href="../VIEW/Iyasu16.php#musica_relajante">Música relajante</a></li>
            </ul>
        </li>

        <li class="menu-item gris">
            <a href="#" class="menu-link">Recursos locales</a>
            <ul class="submenu">
                <li><a href="../VIEW/Iyasu16.php#lineas_ayuda">Líneas de ayuda</a></li>
                <li><a href="../VIEW/Iyasu16.php#sitios_fisicos">Sitios físicos</a></li>
                <li><a href="../VIEW/Iyasu16.php#normas">Normas de la comunidad</a></li>
            </ul>
        </li>

            <li class="menu-item footer-menu">
            <a href="../INNOVATECH/index.html" class="menu-link-logo">
                <img src="../ASSETS/IMG/Icon Innovatech.png" alt="Logo Innovatech" class="logo-innovatech">
            </a>
        </li>

    </ul>
</nav>

        <section class="cuerpo caja3">
            <div class="imagen-con-burbuja">
                <div class="imagen1">
                    <img src="../ASSETS/IMG/Iyasu e Issho.png" alt="Iyasu e Issho">
                </div>
                <div class="burbuja-1"><b><p>¡Hola! Soy Issho.</p></b></div>
                <div class="burbuja-2"><b><p>¡Hola! Yo soy Iyasu.</p></b></div>
            </div>
        </section>

        <footer class="pie caja4">
            <article class="cajita-1">
                <h2>"Sanemos juntos"</h2>
            </article>
            <article class="cajita-2">
                <button class="btn-footer" onclick="window.location.href = '../VIEW/Iyasu15.php';">Muro</button>
                <button class="btn-footer" onclick="window.location.href = '../VIEW/Iyasu2.php';">Ingresar</button>
            </article>
        </footer>

        <div class="popup-container" id="popup">
            <form class="popup-content" id="login-form" method="POST" action="../CONTROLLER/login_unificado.php" novalidate>
                <button class="close-popup-btn" type="button">×</button>
                <h3>Iniciar Sesión</h3>
            
                <div class="nickname">
                    <p class="info">Tipo de documento</p>
                    <div class="nickname-container">
                        <div class="nickname-box">
                            <select id="tipoDocumento" name="tipoDocumento" required>
                                <option value="" disabled selected>-- Selecciona tu tipo de documento --</option>
                                <option value="CC">Cédula de ciudadanía</option>
                                <option value="TI">Tarjeta de identidad</option>
                                <option value="CE">Cédula de extranjería</option>
                                <option value="PA">Pasaporte</option>
                                <option value="RC">Registro civil</option>
                                <option value="PEP">PEP</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="nickname">
    <p class="info">Número de documento</p>
    <div class="nickname-container">
        <div class="nickname-box">
            <input type="number" id="numeroDocumento" name="numeroDocumento" placeholder="Ingresa tu número de documento" pattern="[0-9]{5,15}" title="Solo números, entre 5 y 15 dígitos" maxlength="15" required inputmode="numeric">
        </div>
    </div>
</div>

                <div class="password">
    <p class="info">Contraseña</p>
    <div class="password-box password-input-container"> 
        <input type="password" id="password" name="password" placeholder="Ingresa tu contraseña" maxlength="100" required>
        <i class="fas fa-eye toggle-password" data-target="password"></i>
    </div>
</div>

                <div class="recover">
                    <p class="enlace"><a href="../VIEW/Iyasu14.php">¿Olvidaste tu contraseña?</a></p>
                </div>

                <div class="buttons">
                    <button type="submit" id="login-btn" class="register"><b>INICIAR SESIÓN</b></button>
                </div>
            </form>
        </div>
    </div>

<script src="../ASSETS/JS/inicio.js"></script>
<script src="../ASSETS/JS/script6.js"></script>
</body>
</html>