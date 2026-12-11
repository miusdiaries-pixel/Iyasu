<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iyasu - Entrar o registrarse</title>

    <link rel="stylesheet" href="../ASSETS/CSS/estilo2.css">
    <link rel="icon" type="image/png" href="../ASSETS/IMG/Logo.png">
</head>
<body>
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
    <div class="imagen-con-burbuja">       <!-- contenedor común -->
      <div class="imagen1">
        <img src="../ASSETS/IMG/Iyasu e Issho.png" alt="Iyasu e Issho">
      </div>
      <div class="burbuja-1">
        <b><p>¡Hola! Soy Issho.</p></b>
      </div>
      <div class="burbuja-2">
        <b><p>¡Hola! Yo soy Iyasu.</p></b>
      </div>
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
  <div class="popup-content">
    <button class="close-popup-btn">×</button>
    
    <!-- Título principal -->
    <h3>Crea una cuenta o inicia sesión</h3>
    
    <!-- Contenedor de las dos columnas -->
    <div class="column-container">
      
      <!-- Chat Anónimo -->
      <div class="chat-block">
        <h2 class="subtitulo">Chat Anónimo</h2>
        <img class="chat-anonimo" src="../ASSETS/IMG/Chat Anónimo.png" alt="Chat Anónimo">
        <p>Empieza a chatear con otros usuarios de forma anónima</p>
        <div class="buttons">
          <button onclick="window.location.href = '../VIEW/Iyasu3.php';">
            <b>Ingresar</b>
          </button>
        </div>
      </div>

      <!-- Chat Profesional -->
      <div class="chat-block">
        <h2 class="subtitulo">Chat Profesional</h2>
        <img class="chat-profesional" src="../ASSETS/IMG/Chat Profesional.png" alt="Chat Profesional">
        <p>Chatea con un profesional en vivo</p>
        <div class="buttons">
          <button onclick="window.location.href = '../VIEW/Iyasu6.php';">
            <b>Ingresar</b>
          </button>
        </div>
      </div>

    </div>
  </div>
</div>

    </div>
    <script src="../ASSETS/JS/script2.js"></script>
</body>
</html>
