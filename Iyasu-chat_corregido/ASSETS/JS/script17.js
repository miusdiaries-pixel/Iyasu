// Obtener referencias a los elementos del DOM
const resetPasswordForm = document.getElementById('resetPasswordForm');
const newPasswordInput = document.getElementById('new_password');
const confirmPasswordInput = document.getElementById('confirm_password');
const btnRestablecer = document.getElementById('btnRestablecer');
const formMessage = document.getElementById('formMessage');

// Asegurarse de que el formulario existe antes de añadir el event listener
if (resetPasswordForm) {
    resetPasswordForm.addEventListener('submit', async (e) => {
        e.preventDefault(); // Prevenir el envío normal del formulario

        const newPassword = newPasswordInput.value.trim();
        const confirmPassword = confirmPasswordInput.value.trim();
        // El token está en un campo oculto del formulario
        const token = resetPasswordForm.querySelector('input[name="token"]').value.trim();

        // Validaciones del lado del cliente
        if (newPassword.length < 8) {
            formMessage.textContent = 'La nueva contraseña debe tener al menos 8 caracteres.';
            formMessage.className = 'message error-message';
            return;
        }

        if (newPassword !== confirmPassword) {
            formMessage.textContent = 'Las contraseñas no coinciden.';
            formMessage.className = 'message error-message';
            return;
        }

        // Deshabilitar el botón y mostrar mensaje de carga
        btnRestablecer.disabled = true;
        formMessage.textContent = 'Restableciendo contraseña...';
        formMessage.className = 'message'; // Quitar clases de error/éxito temporalmente

        try {
            // Realizar la solicitud al controlador PHP para actualizar la contraseña
            const response = await fetch('../CONTROLLER/actualizar_contrasena.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    token: token,
                    new_password: newPassword
                })
            });

            const result = await response.json(); // Esperar la respuesta JSON del servidor

            if (result.status === 'success') {
                formMessage.textContent = result.message;
                formMessage.className = 'message success-message';
                // Opcional: Limpiar los campos o redirigir al usuario al login
                newPasswordInput.value = '';
                confirmPasswordInput.value = '';
                // Puedes redirigir al usuario a la página de login después de un tiempo
                setTimeout(() => {
                    window.location.href = 'Iyasu2.php'; // Ajusta esto a tu página de login
                }, 3000); 
            } else {
                formMessage.textContent = result.message;
                formMessage.className = 'message error-message';
            }
        } catch (error) {
            console.error('Error al restablecer la contraseña:', error);
            formMessage.textContent = 'Error de conexión. Por favor, inténtalo de nuevo.';
            formMessage.className = 'message error-message';
        } finally {
            btnRestablecer.disabled = false; // Habilitar el botón de nuevo
        }
    });
}