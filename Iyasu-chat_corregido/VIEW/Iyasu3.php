<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingresa al chat anónimo</title>

    <link rel="stylesheet" href="../ASSETS/CSS/estilo3.css">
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
    
    <!-- Sección IZQUIERDA: personajes -->
    <div class="left-section">
      <h3>Chat Anónimo</h3>

      <div class="personaje">
        <p class="character">Escoge un personaje</p>
        <div class="personaje-grid">

          <div class="card" data-personaje="Iyasu">
            <img src="../ASSETS/IMG/Iyasu.png" alt="Iyasu">
            <div class="tooltip azul">
              <h4>🧊 Iyasu</h4>
              <p>Carismático, optimista y siempre con una sonrisa. Ideal si eres sociable, positivo y buen consejero.</p>
            </div>
          </div>

          <div class="card" data-personaje="Issho">
            <img src="../ASSETS/IMG/Issho.png" alt="Issho">
            <div class="tooltip rosa">
              <h4>🌸 Issho</h4>
              <p>Dulce y extrovertida. Perfecta si eres soñador, alegre y te encanta brillar.</p>
            </div>
          </div>

          <div class="card" data-personaje="Kōji">
            <img src="../ASSETS/IMG/Kōji.png" alt="Kōji">
            <div class="tooltip cafe">
              <h4>📘 Kōji</h4>
              <p>Inteligente y observador. Si amas el conocimiento y eres introspectivo, este es tu personaje.</p>
            </div>
          </div>

          <div class="card" data-personaje="Raku">
            <img src="../ASSETS/IMG/Raku.png" alt="Raku">
            <div class="tooltip verde">
              <h4>🌿 Raku</h4>
              <p>Espontáneo y divertido. Ideal si eres juguetón, impredecible y lleno de entusiasmo.</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Sección DERECHA: nickname, edad, términos y botón -->

    <form method="POST" action="../controller/guardar_invitado.php">

              <!-- Input oculto para almacenar el personaje seleccionado -->
          <input type="hidden" id="personajeSeleccionado" name="personaje">

    <div class="right-section">
      <!-- Nickname -->
      <div class="nickname">
        <p class="info">Nickname</p>
        <div class="nickname-container">
          <div class="nickname-box">
            <input type="text" id="nickname" name="nickname" class="nickname-input" readonly placeholder="Genera un nickname" required>
          </div>
          <div class="random">
            <button onclick="generarNickname()">
              <img src="../ASSETS/IMG/Dado.png" alt="dado">
            </button>
          </div>
        </div>
      </div>

      <!-- Edad -->
      <div class="edad">
        <p class="info">Edad</p>
        <div class="edad-box">
          <input type="number" id="edad" name="edad" min="13" max="99" step="1" required placeholder="Ingresa tu edad">
        </div>
      </div>

      <!-- Términos y condiciones -->
      <div class="terms">
        <input type="checkbox" id="terms-checkbox" required>
        <label for="terms-checkbox">
          <p class="condiciones">
            Aceptas nuestras 
            <a href="../VIEW/Iyasu16.php#terminos_condiciones">condiciones del servicio</a> 
            y nuestra 
            <a href="../VIEW/Iyasu16.php#politica_privacidad">política de privacidad</a>
          </p>
        </label>
      </div>

       <!-- Botón Ingresar -->
  <div class="buttons">
    <button type="submit" class="register"><b>Ingresar</b></button>
  </div>
</form>
    </div>
  </div>
</div>

    </div>
    <script src="../ASSETS/JS/script2.js"></script>
        <script src="../ASSETS/JS/script3.js"></script>
</body>
</html>
