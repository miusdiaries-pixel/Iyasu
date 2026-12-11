document.addEventListener("DOMContentLoaded", () => {
    const btnActivar = document.querySelector('.btn-ham');
    const listaMenu = document.querySelector('.lista');
    const menuItems = document.querySelectorAll('.menu-item > .menu-link');

    // Mostrar u ocultar el menú principal
    btnActivar.addEventListener('click', (e) => {
        e.stopPropagation(); // Evita que se cierre inmediatamente
        listaMenu.classList.toggle('mostrar');
    });

    // Cerrar el menú si se hace clic fuera de él
    document.addEventListener('click', (event) => {
        if (!listaMenu.contains(event.target) && !btnActivar.contains(event.target)) {
            listaMenu.classList.remove('mostrar');
        }
    });

    // Mostrar u ocultar submenús al hacer clic
    menuItems.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault(); // Previene navegación
            const submenu = link.nextElementSibling;
            if (submenu && submenu.classList.contains('submenu')) {
                submenu.style.display = (submenu.style.display === 'block') ? 'none' : 'block';
            }
        });
    });
});

// Añade este código a tu archivo JavaScript
const closeMenuBtn = document.querySelector('.close-menu-btn');
const menuLista = document.getElementById('menu-lista');

// Función para cerrar el menú
function closeMenu() {
    menuLista.classList.remove('mostrar');
}

// Añade un evento de clic al botón de cerrar
if (closeMenuBtn) {
    closeMenuBtn.addEventListener('click', closeMenu);
}