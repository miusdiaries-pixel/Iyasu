document.querySelectorAll('.menu-desplegable .summary').forEach(button => {
  button.addEventListener('click', () => {
    const contenido = button.nextElementSibling;
    const menuDesplegable = button.parentElement;
    const abierto = contenido.classList.contains('abierto');

    // Cerrar todos los menús
    document.querySelectorAll('.menu-desplegable').forEach(menu => {
      menu.classList.remove('abierto');
      menu.querySelector('.contenido-subseccion').classList.remove('abierto');
    });

    // Si no estaba abierto, abrir este
    if (!abierto) {
      contenido.classList.add('abierto');
      menuDesplegable.classList.add('abierto');
    }
  });
});

// Opcional: cerrar desplegables al hacer clic fuera
document.addEventListener('click', e => {
  if (!e.target.closest('.menu-desplegable')) {
    document.querySelectorAll('.menu-desplegable').forEach(menu => {
      menu.classList.remove('abierto');
      menu.querySelector('.contenido-subseccion').classList.remove('abierto');
    });
  }
});
