// script14.js - Este script maneja ÚNICAMENTE la lógica del formulario de recuperación de contraseña.

document.addEventListener("DOMContentLoaded", () => {
    // Obtener elementos del DOM relacionados con el formulario de recuperación
    const formRecuperarContrasena = document.getElementById('form-recuperar-contrasena');
    const emailRecuperarInput = document.getElementById('emailRecuperarInput');
    const btnRecuperar = document.getElementById('btnRecuperar');
    const mensajeRecuperacion = document.getElementById('mensajeRecuperacion');

    // Evento para el envío del formulario de recuperación de contraseña
    if (formRecuperarContrasena) {
        formRecuperarContrasena.addEventListener('submit', async (e) => {
            e.preventDefault(); // Prevenir el envío normal del formulario

            const email = emailRecuperarInput.value.trim();

            if (!email) {
                mensajeRecuperacion.textContent = "Por favor, ingresa tu correo electrónico.";
                mensajeRecuperacion.style.color = "#e05572";
                return;
            }

            // Deshabilitar el botón para evitar múltiples envíos
            btnRecuperar.disabled = true;
            mensajeRecuperacion.textContent = "Enviando solicitud...";
            mensajeRecuperacion.style.color = "#1296ee";

            try {
                const response = await fetch('../CONTROLLER/solicitar_restablecimiento.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ email: email })
                });

                const result = await response.json();

                if (result.status === 'success') {
                    mensajeRecuperacion.textContent = "Si tu correo electrónico está registrado, recibirás un enlace para restablecer tu contraseña en breve.";
                    mensajeRecuperacion.style.color = "#1296ee";
                    emailRecuperarInput.value = ''; // Limpiar el campo
                } else {
                    mensajeRecuperacion.textContent = "Hubo un problema al procesar tu solicitud. Por favor, inténtalo de nuevo más tarde.";
                    mensajeRecuperacion.style.color = "#ff8fa3";
                    console.error("Error del servidor:", result.message);
                }
            } catch (error) {
                console.error("Error de red o en la solicitud:", error);
                mensajeRecuperacion.textContent = "Error de conexión. Por favor, revisa tu conexión a internet o inténtalo de nuevo.";
                mensajeRecuperacion.style.color = "#e05572";
            } finally {
                btnRecuperar.disabled = false; // Habilitar el botón de nuevo
            }
        });
    }
});