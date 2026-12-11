document.addEventListener("DOMContentLoaded", () => {
    // MENÚ HAMBURGUESA
    const btnActivar = document.querySelector('.btn-ham');
    const listaMenu = document.querySelector('.lista');
    const menuItems = document.querySelectorAll('.menu-item > .menu-link');
    const closeMenuBtn = document.querySelector('.close-menu-btn'); // Mover esta línea aquí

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
    const closePopupBtn = document.querySelector('.close-popup-btn'); // Mover esta línea aquí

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
            popup.style.display = 'none';
        });
    }
});