// ASSETS/JS/script6.js
// Contiene la lógica del menú hamburguesa y la nueva función para mostrar/ocultar contraseña.

// --- FUNCIONALIDAD DE MOSTRAR/OCULTAR CONTRASEÑA ---

function setupPasswordToggle() {
    // Solo necesitamos seleccionar el icono de contraseña de este formulario.
    const togglePasswordIcon = document.querySelector('.toggle-password');
    const passwordInput = document.getElementById('password');

    if (togglePasswordIcon && passwordInput) {
        togglePasswordIcon.addEventListener('click', function () {
            // 1. Toggle del atributo 'type' (password <-> text)
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);

            // 2. Toggle del icono (fa-eye <-> fa-eye-slash)
            this.classList.toggle('fa-eye'); // ojo abierto
            this.classList.toggle('fa-eye-slash'); // ojo tachado
        });
    }
}


// --- LÓGICA DEL MENÚ HAMBURGUESA (Copiada de script2.js) ---

function setupHamburgerMenu() {
    const btnActivar = document.querySelector('.btn-ham');
    const listaMenu = document.querySelector('.lista');
    const menuItems = document.querySelectorAll('.menu-item > .menu-link');
    const closeMenuBtn = document.querySelector('.close-menu-btn'); 

    // Mostrar/ocultar el menú principal
    btnActivar?.addEventListener('click', (e) => {
        e.stopPropagation();
        listaMenu.classList.toggle('mostrar');
    });

    // Ocultar el menú si se hace clic fuera
    document.addEventListener('click', (event) => {
        if (!listaMenu?.contains(event.target) && !btnActivar?.contains(event.target)) {
            listaMenu?.classList.remove('mostrar');
        }
    });

    // Añade un evento de clic al botón de cerrar del menú
    if (closeMenuBtn) {
        closeMenuBtn.addEventListener('click', () => {
            listaMenu.classList.remove('mostrar');
        });
    }

    // Mostrar/ocultar submenús
    menuItems.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const submenu = link.nextElementSibling;
            if (submenu && submenu.classList.contains('submenu')) {
                submenu.style.display = (submenu.style.display === 'block') ? 'none' : 'block';
            }
        });
    });

    // VENTANA EMERGENTE (POPUP)
    const popup = document.getElementById('popup');
    const popupContent = popup?.querySelector('.popup-content');
    const closePopupBtn = document.querySelector('.close-popup-btn'); 

    // Cierre del popup si se hace clic fuera del contenido
    if (popup && popupContent) {
        window.addEventListener('click', (event) => {
            // Se asume que el popup tiene display: 'none' por defecto en CSS
            // Solo se oculta si está visible y el clic es fuera del contenido
            if (event.target === popup) { 
                popup.style.display = 'none';
            }
        });
    }
    
    // Cierre del popup si se hace clic en el botón de cerrar
    if (closePopupBtn) {
        closePopupBtn.addEventListener('click', () => {
            popup.style.display = 'none';
        });
    }
}


// --- Inicialización ---
document.addEventListener("DOMContentLoaded", () => {
    // 1. Inicializa la lógica del menú hamburguesa/popups
    setupHamburgerMenu();
    
    // 2. Inicializa la lógica del icono de contraseña
    setupPasswordToggle();
});