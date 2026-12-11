document.addEventListener('DOMContentLoaded', function() {
    
    /* ------------------------------------------------ */
    /* --- LÓGICA DEL MENÚ HAMBURGUESA Y NAVEGACIÓN --- */
    /* ------------------------------------------------ */
    const menuToggle = document.querySelector('.menu-toggle');
    const mainNav = document.querySelector('.main-nav'); // Reemplaza '.nav-list' con la clase CSS principal del menú

    // Asegúrate de que estos elementos existan antes de intentar usarlos
    if (menuToggle && mainNav) {
        
        const navLinks = document.querySelectorAll('.main-nav a'); // Selecciona todos los enlaces dentro del menú
        const dropdownToggles = document.querySelectorAll('.dropdown-toggle');
        
        // 1. Toggle del menú principal al hacer clic en el botón de hamburguesa
        menuToggle.addEventListener('click', function() {
            mainNav.classList.toggle('active'); // Agrega/quita la clase 'active' para mostrar/ocultar el menú
            
            // Cambia el ícono de la hamburguesa (requiere Font Awesome)
            const icon = menuToggle.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-bars');
                icon.classList.toggle('fa-times'); // Cambia a un icono 'X'
            }
        });
        
        // 2. Cierra el menú al hacer clic en cualquier enlace (para móvil)
        navLinks.forEach(link => {
            link.addEventListener('click', () => {
                if (mainNav.classList.contains('active')) {
                    mainNav.classList.remove('active');
                    
                    // Vuelve a poner el ícono de la hamburguesa
                    const icon = menuToggle.querySelector('i');
                    if (icon) {
                        icon.classList.remove('fa-times');
                        icon.classList.add('fa-bars');
                    }
                }
            });
        });

        // 3. Manejo de Dropdown (si tienes menús desplegables)
        dropdownToggles.forEach(toggle => {
            toggle.addEventListener('click', (e) => {
                // Evita que el enlace de nivel superior navegue
                e.preventDefault(); 
                
                // Cierra otros menús
                dropdownToggles.forEach(otherToggle => {
                    if (otherToggle !== toggle && otherToggle.parentElement.classList.contains('open')) {
                        otherToggle.parentElement.classList.remove('open');
                    }
                });
                
                // Abre/cierra el menú actual
                toggle.parentElement.classList.toggle('open');
            });
        });
    }

    // 4. Código para el efecto de scroll en el header (si tienes clases '.scrolled' en tu CSS)
    window.addEventListener('scroll', () => {
        const header = document.querySelector('.main-header');
        if (header) {
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        }
    });

    /* ----------------------------------------------- */
    /* --- LÓGICA DE RESTRICCIÓN DE NÚMEROS EN INPUT --- */
    /* ----------------------------------------------- */
    const nameInput = document.getElementById('name');

    if (nameInput) {
        // Opción 1: Usa el evento 'input' para eliminar cualquier número que se escriba o pegue
        nameInput.addEventListener('input', function() {
            // Reemplaza todos los dígitos (0-9) con una cadena vacía
            this.value = this.value.replace(/[0-9]/g, '');
        });

        // Opción 2 (Adicional): Usa 'keydown' para evitar que la tecla numérica afecte el valor
        nameInput.addEventListener('keydown', function(event) {
            // Verifica si la tecla presionada es un número (0-9) o un número del teclado numérico
            // (e.key >= '0' && e.key <= '9') comprueba teclas numéricas
            // e.keyCode para el teclado numérico es menos fiable en navegadores modernos, pero se puede usar
            // La expresión regular en 'input' ya es suficiente, pero 'keydown' puede dar feedback más inmediato
            if (event.key.match(/[0-9]/) && !event.ctrlKey && !event.metaKey) {
                // Previene la acción por defecto de la tecla (que sería escribir el número)
                event.preventDefault();
            }
        });
    }
    /* --------------------------------------------- */
    /* --- CÓDIGO EXISTENTE DEL FORMULARIO (MANTENIDO) --- */
    /* --------------------------------------------- */
    const contactForm = document.getElementById('contactForm');
    const successModal = document.getElementById('successModal');
    const closeModalButton = document.querySelector('.close-button');

    if (contactForm) {
        contactForm.addEventListener('submit', function(event) {
            event.preventDefault(); // Evita el envío tradicional del formulario y la recarga de la página

            const formData = new FormData(this);

            fetch('../CONTROLLER/enviar_contacto.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Mostrar el modal de éxito
                    if (successModal) {
                        successModal.style.display = 'block';
                    }
                    // Limpiar el formulario
                    contactForm.reset();
                } else {
                    // Mostrar un mensaje de error (puedes usar un modal o una alerta)
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error en la solicitud:', error);
                alert('Ocurrió un error inesperado. Por favor, inténtalo de nuevo más tarde.');
            });
        });
    }
    
    // Cerrar el modal cuando se hace clic en el botón de cerrar
    if (closeModalButton && successModal) {
        closeModalButton.addEventListener('click', function() {
            successModal.style.display = 'none';
        });
    }

    // Cerrar el modal cuando el usuario hace clic fuera de él
    if (successModal) {
        window.addEventListener('click', function(event) {
            if (event.target == successModal) {
                successModal.style.display = 'none';
            }
        });
    }
});