document.addEventListener("DOMContentLoaded", () => {
    // MENÚ HAMBURGUESA
    const btnActivar = document.querySelector('.btn-ham');
    const listaMenu = document.querySelector('.lista');
    const menuItems = document.querySelectorAll('.menu-item > .menu-link');

    // Mueve la declaración y la lógica del botón de cerrar menú aquí dentro
    const closeMenuBtn = document.querySelector('.close-menu-btn');
    if (closeMenuBtn) {
        closeMenuBtn.addEventListener('click', () => {
            listaMenu.classList.remove('mostrar');
        });
    }

    // Mostrar/ocultar el menú principal
    btnActivar?.addEventListener('click', (e) => {
        e.stopPropagation();
        listaMenu.classList.toggle('mostrar');
    });

    // Ocultar el menú si se hace clic fuera
    document.addEventListener('click', (event) => {
        if (!listaMenu.contains(event.target) && !btnActivar.contains(event.target)) {
            listaMenu.classList.remove('mostrar');
        }
    });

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
    const popup = document.getElementById('popup-recuperacion');
    const popupContent = popup?.querySelector('.popup-content');

    // Mueve la declaración y la lógica del botón de cerrar popup aquí dentro
    const closePopupBtn = document.querySelector('.close-popup-btn'); // Asumo que esta es la clase de tu nuevo botón

    // Cierre del popup si se hace clic fuera del contenido
    if (popup && popupContent) {
        window.addEventListener('click', (event) => {
            if (!popupContent.contains(event.target)) {
                popup.style.display = 'none';
            }
        });
    }

    // Cierre del popup si se hace clic en el botón de cerrar
    if (closePopupBtn) {
        closePopupBtn.addEventListener('click', () => {
            if (popup) {
                popup.style.display = 'none';
            }
        });
    }
});