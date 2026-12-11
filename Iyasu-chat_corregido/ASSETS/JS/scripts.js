document.addEventListener("DOMContentLoaded", function () {
    const menuItems = document.querySelectorAll(".menu-item");

    menuItems.forEach(item => {
        const link = item.querySelector(".menu-link");

        if (link) {
            link.addEventListener("click", function (e) {
                e.preventDefault(); // Evita que se desplace a la sección

                // Cierra cualquier otro menú abierto
                menuItems.forEach(el => {
                    if (el !== item) {
                        el.classList.remove("open");
                    }
                });

                // Alterna el menú actual
                item.classList.toggle("open");
            });
        }
    });

    // Cierra los submenús si haces clic fuera
    document.addEventListener("click", function (e) {
        const isClickInsideMenu = e.target.closest(".menu-item");
        const isClickOnLink = e.target.closest(".menu-link");

        if (!isClickInsideMenu || (isClickInsideMenu && !isClickOnLink)) {
            menuItems.forEach(item => item.classList.remove("open"));
        }
    });
});
