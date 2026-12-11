// --- FUNCIONES GLOBALES (ACCESIBLES DESDE ONCLICK EN EL HTML GENERADO) ---

// Se definen globalmente para que funcionen con los atributos onclick generados
// en llenarLista, ya que estos se ejecutan en el contexto global de window.

function cerrarModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.remove();
    }
}

// Depende de cargarAgenda, que está en el scope del DOMContentLoaded.
// Para hacerlo global, necesita acceder a cargarAgenda indirectamente o
// cargarAgenda debe ser global (lo cual es riesgoso). La mejor práctica es
// pasar el control de vuelta al scope de DOMContentLoaded o hacer una
// función auxiliar global. Dado el contexto, la hago global y dependo de cargarAgenda
// para recargar (asumo que está accesible en el contexto de un módulo JS
// o hago una reestructuración). Por ahora, la dejo global
// y asumo que el resto de las funciones de recarga son accesibles.
// Función global para marcar cita como completada (actualizada)
window.marcarCitaCompletada = async (id_cita) => {
    if (!confirm('¿Estás seguro de que quieres marcar esta cita como completada?')) {
        return;
    }

    try {
        const response = await fetch('../CONTROLLER/marcar_cita_completada.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ id_cita: id_cita })
        });
        const data = await response.json();

        if (data.status === 'success') {
            alert(data.message);
            cargarAgenda(); // Recargar agenda
            // También recargar la sección de historias clínicas si está activa
            if (document.getElementById('historias-clinicas').classList.contains('active')) {
                cargarCitasHistoriaClinica();
            }
        } else {
            alert('Error: ' + data.message);
        }
    } catch (error) {
        alert('Error de conexión al marcar la cita como completada.');
        console.error('Error:', error);
    }
};

// Función para contar caracteres en tiempo real (necesaria para la pestaña 'publicaciones')
function setupContadorCaracteres() {
    const mensajeTextarea = document.getElementById('mensajeProfesional');
    const contador = document.getElementById('contadorProfesional');
    
    if (mensajeTextarea && contador) {
        // Remover listener anterior para evitar duplicados al cambiar de pestaña
        const oldListener = mensajeTextarea.__listener;
        if (oldListener) {
            mensajeTextarea.removeEventListener('input', oldListener);
        }
        
        const newListener = function() {
            const longitud = this.value.length;
            contador.textContent = longitud;
            
            if (longitud > 900) {
                contador.parentElement.classList.add('alerta');
            } else {
                contador.parentElement.classList.remove('alerta');
            }
        };
        
        mensajeTextarea.addEventListener('input', newListener);
        mensajeTextarea.__listener = newListener; // Guardar referencia
        
        // Inicializar contador
        contador.textContent = mensajeTextarea.value.length;
    }
}

// Se reestructura para que dependan del scope del DOMContentLoaded para las funciones de recarga
// o que el HTML generado use el scope global para las funciones de modal.
// Por simplicidad, se define el resto del código DENTRO de DOMContentLoaded
// y luego se inyectan las funciones globales de gestión de modales al objeto window
// si es necesario para el HTML generado.

document.addEventListener('DOMContentLoaded', () => {

setupFotoPerfil();
setupOpcionesCuenta();
setupEmailChange();
    
// Y actualiza el event listener del botón de recordatorios
document.getElementById('btn-send-reminder').addEventListener('click', enviarRecordatorios);

// Agrega esta función en el DOMContentLoaded
function setupFotoPerfil() {
    const fileInput = document.getElementById('fileFotoPerfil');
    const btnSubir = document.getElementById('btnSubirFoto');
    const preview = document.getElementById('profileImgPreview');
    const mensaje = document.getElementById('mensajeFotoPerfil');

    // Cargar la foto actual al iniciar
    cargarFotoActual();

    fileInput.addEventListener('change', function(e) {
        if (e.target.files && e.target.files[0]) {
            const file = e.target.files[0];
            
            // Validar tipo de archivo
            if (!file.type.match('image/jpeg') && !file.type.match('image/png')) {
                mensaje.textContent = 'Solo se permiten imágenes JPEG y PNG.';
                mensaje.style.color = 'var(--color-error)';
                btnSubir.disabled = true;
                return;
            }
            
            // Validar tamaño (5MB)
            if (file.size > 5 * 1024 * 1024) {
                mensaje.textContent = 'La imagen no debe superar 5MB.';
                mensaje.style.color = 'var(--color-error)';
                btnSubir.disabled = true;
                return;
            }
            
            // Mostrar preview
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                btnSubir.disabled = false;
                mensaje.textContent = 'Imagen seleccionada. Haz clic en "Subir Foto" para guardar.';
                mensaje.style.color = 'var(--color-success)';
            };
            reader.readAsDataURL(file);
        }
    });

    btnSubir.addEventListener('click', async function() {
        const file = fileInput.files[0];
        if (!file) {
            mensaje.textContent = 'Por favor selecciona una imagen.';
            mensaje.style.color = 'var(--color-error)';
            return;
        }

        const formData = new FormData();
        formData.append('foto_perfil', file);

        try {
            const response = await fetch('../CONTROLLER/upload_foto_perfil_profesional.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.status === 'success') {
                mensaje.textContent = data.message;
                mensaje.style.color = 'var(--color-success)';
                // Forzar recarga de la imagen evitando cache
                preview.src = data.url + '?t=' + new Date().getTime();
                btnSubir.disabled = true;
                
                // Actualizar la foto en toda la sesión
                sessionStorage.setItem('foto_perfil_actualizada', data.url);
            } else {
                mensaje.textContent = data.message;
                mensaje.style.color = 'var(--color-error)';
            }
        } catch (error) {
            console.error('Error al subir foto:', error);
            mensaje.textContent = 'Error al subir la foto. Intenta de nuevo.';
            mensaje.style.color = 'var(--color-error)';
        }
    });

    // Función para cargar la foto actual desde la BD
    async function cargarFotoActual() {
        try {
            const response = await fetch(`../CONTROLLER/get_foto_perfil.php?id=${profesionalId}`);
            const data = await response.json();
            if (data.status === 'success' && data.foto_url) {
                preview.src = data.foto_url + '?t=' + new Date().getTime();
            }
        } catch (error) {
            console.error('Error al cargar foto actual:', error);
        }
    }
}

// *** Inyección de funciones globales al scope de window ***
// Esto es necesario porque el HTML se genera dinámicamente con atributos `onclick="..."`
// y estos se ejecutan en el contexto global (window).
window.marcarCitaCompletada = async (id_cita) => {
    if (!confirm('¿Estás seguro de que quieres marcar esta cita como completada?')) {
        return;
    }

    try {
        const response = await fetch('../CONTROLLER/marcar_cita_completada.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ id_cita: id_cita })
        });
        const data = await response.json();

        if (data.status === 'success') {
            alert(data.message);
            cargarAgenda(); // Recargar agenda (función en scope actual)
        } else {
            alert('Error: ' + data.message);
        }
    } catch (error) {
        alert('Error de conexión al marcar la cita como completada.');
        console.error('Error:', error);
    }
};

window.mostrarModalRecomendaciones = mostrarModalRecomendaciones; // Definición local se hace global
window.mostrarModalHistoriaClinica = mostrarModalHistoriaClinica; // Definición local se hace global
window.descargarPDFHistoria = descargarPDFHistoria; // Definición local se hace global
window.cerrarModal = cerrarModal; // Definición local se hace global

// *** NUEVA VARIABLE MUTABLE ***
let currentHorarios = initialHorarios; // Aquí toma el valor inicial

    // Variables globales pasadas desde PHP
    // profesionalId, initialHorarios, initialPerfilData
    console.log("Profesional ID:", profesionalId);
    console.log("Horarios Iniciales:", currentHorarios);
    console.log("Datos de Perfil Iniciales (desde PHP):", initialPerfilData); // Ahora contiene todos los campos

    // --- Elementos DOM para Editar Especialista Completo ---
    const editSpecialistForm = document.getElementById("editSpecialistForm");
    const editSpecialistIdInput = document.getElementById("editSpecialistId");
    const editSpecialistNicknameInput = document.getElementById("editSpecialistNickname");
    const editSpecialistEmailInput = document.getElementById("editSpecialistEmail");
    const editSpecialistTipoDocSelect = document.getElementById("editSpecialistTipoDoc");
    const editSpecialistDocNumInput = document.getElementById("editSpecialistDocNum");
    const editSpecialistStatusSelect = document.getElementById("editSpecialistStatus");

    const editProfesionalNombresInput = document.getElementById("editProfesionalNombres");
    const editProfesionalApellidosInput = document.getElementById("editProfesionalApellidos");
    const editProfesionalDomicilioInput = document.getElementById("editProfesionalDomicilio");
    const editProfesionalTelefonoInput = document.getElementById("editProfesionalTelefono");
    const editProfesionalEspecialidadInput = document.getElementById("editProfesionalEspecialidad");
    const editProfesionalCargoInput = document.getElementById("editProfesionalCargo");
    const editProfesionalJornadaInput = document.getElementById("editProfesionalJornada");
    const editProfesionalLicenciaInput = document.getElementById("editProfesionalLicencia");

    const perfilMsg = document.getElementById("perfil-msg"); // Para mensajes de feedback en el perfil

    // --- Navegación por pestañas ---
    const tabs = document.querySelectorAll('nav button.tab-btn');
    const sections = document.querySelectorAll('main section');

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            tabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            const target = tab.dataset.target; // <--- 'target' se define aquí
            sections.forEach(sec => {
                sec.classList.toggle('active', sec.id === target);
            });
            // Recargar datos específicos de la pestaña si es necesario
            if (target === 'solicitudes') {
                cargarSolicitudes(); // Carga las solicitudes pendientes
            } else if (target === 'agenda') {
                cargarAgenda();
            } else if (target === 'lista-pacientes') {
                cargarListaPacientes();
            } else if (target === 'publicaciones') {
                cargarPublicaciones(); // Carga las publicaciones del profesional
            } else if (target === 'chats-pasados') {
                cargarChatsPasados();
            } else if (target === 'muro') {
                cargarPublicacionesMuro(); // Carga las publicaciones pendientes para el muro
                    } else if (target === 'historias-clinicas') {
            cargarCitasHistoriaClinica(); // Cargar citas para historias clínicas
        } else if (target === 'mis-pacientes') {
    cargarListaPacientes();
}
            // Para la pestaña de perfil, los datos ya están precargados al inicio
            // y no se recargan a menos que el usuario guarde cambios.
        });
    });

    // --- Funciones para mostrar mensajes ---
    function showMessage(element, message, type = 'success') {
        element.textContent = message;
        element.className = `message-area visible ${type}`;
        setTimeout(() => {
            element.className = 'message-area'; // Oculta y limpia clases
            element.textContent = '';
        }, 3000);
    }

    // --- Cargar solicitudes de citas (REAL) ---
    async function cargarSolicitudes() {
        const ul = document.getElementById('lista-solicitudes');
        ul.innerHTML = '<li>Cargando solicitudes...</li>';

        try {
            const response = await fetch('../CONTROLLER/get_solicitudes_citas.php');
            const data = await response.json();

            if (data.status === 'success') {
                ul.innerHTML = ''; // Limpiar mensaje de carga
                if (data.solicitudes && data.solicitudes.length > 0) {
                    data.solicitudes.forEach(s => {
                        const li = document.createElement('li');
                        li.innerHTML = `
                            Paciente: <strong>${s.nombre_completo}</strong><br>
                            Fecha y Hora: ${s.fecha_hora}<br>
                            Motivo: ${s.motivo || 'N/A'}
                            <div class="solicitud-acciones">
                                <button class="aprobar-btn" data-id="${s.id_cita}">Aprobar</button>
                                <button class="rechazar-btn" data-id="${s.id_cita}">Rechazar</button>
                            </div>
                        `;
                        ul.appendChild(li);
                    });

                    // Añadir event listeners a los botones recién creados
                    ul.querySelectorAll('.aprobar-btn').forEach(button => {
                        button.addEventListener('click', () => {
                            manejarSolicitudCita(button.dataset.id, 'confirmada'); // Cambiado a 'confirmada'
                        });
                    });

                    ul.querySelectorAll('.rechazar-btn').forEach(button => {
                        button.addEventListener('click', () => {
                            manejarSolicitudCita(button.dataset.id, 'cancelada'); // Cambiado a 'cancelada'
                        });
                    });

                } else {
                    ul.innerHTML = '<li>No hay solicitudes de citas entrantes.</li>';
                }
            } else {
                ul.innerHTML = `<li>Error al cargar solicitudes: ${data.message}</li>`;
                console.error('Error al cargar solicitudes:', data.message);
            }
        } catch (error) {
            ul.innerHTML = '<li>Error de conexión al cargar solicitudes.</li>';
            console.error('Error de red al cargar solicitudes:', error);
        }
    }

// --- Nueva función para manejar la acción de aprobar/rechazar ---
async function manejarSolicitudCita(id_cita, accion) {
    if (!confirm(`¿Estás seguro de que quieres ${accion} esta cita?`)) {
        return; // Cancelar si el usuario no confirma
    }

    try {
        // CORRECCIÓN CLAVE: Cambiado de JSON a 'application/x-www-form-urlencoded' 
        // para compatibilidad con $_POST simple en el controlador PHP.
        const response = await fetch('../CONTROLLER/update_cita_status.php', {
            method: 'POST',
            headers: {
                // Se usa el header estándar de formulario
                'Content-Type': 'application/x-www-form-urlencoded' 
            },
            // Se envían los datos como string de formulario
            body: `id_cita=${encodeURIComponent(id_cita)}&accion=${encodeURIComponent(accion)}`
        });
        const data = await response.json();

        if (data.status === 'success') {
            alert(data.message); // Muestra un mensaje de éxito
            cargarSolicitudes(); // Recarga las solicitudes para actualizar la lista
            cargarAgenda(); // Recarga la agenda para que la cita aprobada aparezca en "Próximas"
            cargarListaPacientes(); // Opcional: recargar si la lógica de pacientes se basa en citas confirmadas
        } else {
            // Aquí se encontraba el error "Datos inválidos para la acción."
            alert('Error: ' + data.message); // Muestra un mensaje de error
            console.error('Error al manejar solicitud:', data.message);
        }
    } catch (error) {
        alert('Error de conexión al procesar la solicitud.');
        console.error('Error de red al manejar solicitud:', error);
    }
}

// Agrega esta función
async function enviarRecordatorios() {
    try {
        const response = await fetch('../CONTROLLER/enviar_recordatorios.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ profesional_id: profesionalId })
        });
        const data = await response.json();

        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Recordatorios Enviados',
                text: data.message,
                confirmButtonColor: '#667eea'
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message,
                confirmButtonColor: '#667eea'
            });
        }
    } catch (error) {
        console.error('Error al enviar recordatorios:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error de Conexión',
            text: 'No se pudieron enviar los recordatorios.',
            confirmButtonColor: '#667eea'
        });
    }
}

// Función para validar email
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Función para mostrar mensajes en el modal
function showModalMessage(element, message, type = 'success') {
    element.textContent = message;
    element.className = `message-area visible ${type}`;
    setTimeout(() => {
        element.textContent = '';
        element.className = 'message-area';
    }, 5000);
}

// Agrega estas funciones en el DOMContentLoaded
function setupOpcionesCuenta() {
    // Cambiar contraseña
const formCambiarContrasena = document.getElementById('formCambiarContrasena');
if (formCambiarContrasena) {
    formCambiarContrasena.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const currentPassword = document.getElementById('currentPassword').value;
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmNewPassword').value;
        const mensaje = document.getElementById('mensajeCambioContrasena');

        // Validar que las contraseñas coincidan
        if (newPassword !== confirmPassword) {
            mensaje.textContent = 'Las contraseñas no coinciden.';
            mensaje.style.color = 'var(--color-error)';
            return;
        }

        // Validar fortaleza de la nueva contraseña
        if (!validarFortalezaContrasena(newPassword)) {
            mensaje.textContent = mostrarRequisitosContrasena();
            mensaje.style.color = 'var(--color-error)';
            return;
        }

        try {
            const response = await fetch('../CONTROLLER/cambiar_contrasena_perfil.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    current_password: currentPassword,
                    new_password: newPassword,
                    confirm_password: confirmPassword
                })
            });
            const data = await response.json();

            if (data.status === 'success') {
                mensaje.textContent = data.message;
                mensaje.style.color = 'var(--color-success)';
                formCambiarContrasena.reset();
            } else {
                mensaje.textContent = data.message;
                mensaje.style.color = 'var(--color-error)';
            }
        } catch (error) {
            console.error('Error al cambiar contraseña:', error);
            mensaje.textContent = 'Error de conexión. Intenta de nuevo.';
            mensaje.style.color = 'var(--color-error)';
        }
    });
}

    // --- Lógica de Olvidaste Contraseña (Recuperación) - CORREGIDA ---
const btnOlvideContrasena = document.getElementById('btnOlvideContrasena');
const recuperarContrasenaForm = document.getElementById('recuperarContrasenaForm');
const formRecuperacionIyasu7 = document.getElementById('formRecuperacionIyasu7');
const emailRecuperarInput = document.getElementById('emailRecuperar');
const mensajeRecuperacion = document.getElementById('mensajeRecuperacion');
const btnRecuperar = document.getElementById('btnRecuperar');

if (btnOlvideContrasena && recuperarContrasenaForm) {
    btnOlvideContrasena.addEventListener("click", () => {
        // Toggle de visibilidad del formulario de recuperación
        const isVisible = recuperarContrasenaForm.style.display === 'block';
        recuperarContrasenaForm.style.display = isVisible ? 'none' : 'block';
        mensajeRecuperacion.textContent = ""; // Limpiar mensaje al mostrar/ocultar
        emailRecuperarInput.value = ''; // Limpiar campo
    });
}

// CLAVE: Ahora escuchamos el evento 'submit' del formulario
if (formRecuperacionIyasu7) { 
    formRecuperacionIyasu7.addEventListener("submit", async (e) => {
        e.preventDefault(); // Prevenir el envío normal del formulario

        mensajeRecuperacion.textContent = ""; 
        const email = emailRecuperarInput.value.trim();
        
        if (!email) {
            mensajeRecuperacion.textContent = "Por favor, ingrese su correo electrónico.";
            mensajeRecuperacion.style.color = "var(--color-warning, orange)";
            return;
        }

        // Mejorar UX: Deshabilitar el botón y mostrar estado de envío
        btnRecuperar.disabled = true;
        mensajeRecuperacion.textContent = "Enviando solicitud...";
        mensajeRecuperacion.style.color = "var(--color-info, blue)";

        try {
            const response = await fetch('../CONTROLLER/solicitar_restablecimiento.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email: email })
            });
            const result = await response.json();

            // Usamos el mensaje neutral para no revelar si el correo existe o no (buena práctica de seguridad)
            if (result.status === 'success') {
                mensajeRecuperacion.textContent = "✅ Si tu correo electrónico está registrado, recibirás un enlace para restablecer tu contraseña en breve.";
                mensajeRecuperacion.style.color = "var(--color-success, green)";
                emailRecuperarInput.value = '';
            } else {
                // Mensaje en caso de un error en el servidor que retorna un JSON no 'success'
                mensajeRecuperacion.textContent = "❌ Error: Hubo un problema al procesar tu solicitud. Por favor, inténtalo de nuevo más tarde.";
                mensajeRecuperacion.style.color = "var(--color-error, red)";
            }
        } catch (error) {
            console.error("Error al recuperar contraseña:", error);
            mensajeRecuperacion.textContent = "❌ Error de conexión al intentar recuperar contraseña. Revisa tu conexión a internet.";
            mensajeRecuperacion.style.color = "var(--color-error, red)";
        } finally {
            btnRecuperar.disabled = false; // Habilitar de nuevo
        }
    });
}

    // Inhabilitar cuenta
    const btnInhabilitar = document.getElementById('inhabilitarCuenta');
    if (btnInhabilitar) {
        btnInhabilitar.addEventListener('click', function() {
            Swal.fire({
                title: '¿Estás seguro?',
                text: "Esta acción inhabilitará tu cuenta. Podrás reactivarla contactando al administrador.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, inhabilitar',
                cancelButtonText: 'Cancelar'
            }).then(async (result) => {
                if (result.isConfirmed) {
                    try {
                        const response = await fetch('../CONTROLLER/inhabilitar_cuenta.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({ id_usuario: profesionalId })
                        });
                        const data = await response.json();

                        if (data.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Cuenta Inhabilitada',
                                text: data.message,
                                confirmButtonColor: '#667eea'
                            }).then(() => {
                                window.location.href = '../VIEW/Iyasu6.php';
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message,
                                confirmButtonColor: '#667eea'
                            });
                        }
                    } catch (error) {
                        console.error('Error al inhabilitar cuenta:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error de Conexión',
                            text: 'No se pudo inhabilitar la cuenta.',
                            confirmButtonColor: '#667eea'
                        });
                    }
                }
            });
        });
    }

    // Cerrar sesión
    const btnLogout = document.getElementById('btn-logout');
    if (btnLogout) {
        btnLogout.addEventListener('click', function() {
            Swal.fire({
                title: '¿Cerrar sesión?',
                text: "Serás redirigido al inicio de sesión.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, cerrar sesión',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '../CONTROLLER/logout.php';
                }
            });
        });
    }
}

// --- Función para llenar las listas de la agenda (Actualizada) ---
function llenarLista(ulElement, citasArray, mensajeVacio, tipoLista) {
    ulElement.innerHTML = '';
    if (citasArray && citasArray.length > 0) {
        citasArray.forEach(c => {
            const li = document.createElement('li');
            li.style.border = '1px solid #ddd';
            li.style.padding = '15px';
            li.style.margin = '10px 0';
            li.style.borderRadius = '8px';
            li.style.backgroundColor = '#f9f9f9';
            
            let botones = '';
            const citaJson = JSON.stringify(c).replace(/"/g, '&quot;');
            
            if (tipoLista === 'proximas' && c.estado === 'confirmada') {
                // SOLO botón de completar para citas próximas
                botones = `
                    <div class="cita-acciones">
                        <button class="btn-completar" onclick="marcarCitaCompletada(${c.id_cita})">
                            <i class="fas fa-check"></i> Marcar Completada
                        </button>
                    </div>
                `;
            } 
            // ELIMINADO: Los botones de recomendaciones e historia clínica ya no aparecen en "cumplidas"
            // Solo aparecerán en la sección específica de "Historias Clínicas"
            
            li.innerHTML = `
                <div class="cita-info">
                    <strong>${c.paciente}</strong><br>
                    ${c.fecha_hora}<br>
                    <small>Estado: ${c.estado}</small>
                </div>
                ${botones}
            `;
            ulElement.appendChild(li);
        });
    } else {
        ulElement.innerHTML = `<li>${mensajeVacio}</li>`;
    }
}

 // --- Cargar agenda (REAL) ---
async function cargarAgenda() {
    const ulProximas = document.getElementById('citas-proximas');
    const ulPendientes = document.getElementById('citas-pendientes');
    const ulCumplidas = document.getElementById('citas-cumplidas');

    ulProximas.innerHTML = '<li>Cargando citas próximas...</li>';
    ulPendientes.innerHTML = '<li>Cargando citas pendientes...</li>';
    ulCumplidas.innerHTML = '<li>Cargando citas cumplidas...</li>';

    try {
        const response = await fetch('../CONTROLLER/get_agenda_citas.php');
        const data = await response.json();

        console.log('Datos de agenda recibidos:', data); // Para debug

        if (data.status === 'success') {
            // Asegúrate de que los arrays existen
            const citasProximas = data.citasProximas || [];
            const citasPendientes = data.citasPendientes || [];
            const citasCumplidas = data.citasCumplidas || [];
            
            console.log('Citas cumplidas:', citasCumplidas); // Para debug
            
            llenarLista(ulProximas, citasProximas, 'No hay citas próximas.', 'proximas');
            llenarLista(ulPendientes, citasPendientes, 'No hay citas pendientes.', 'pendientes');
            llenarLista(ulCumplidas, citasCumplidas, 'No hay citas cumplidas.', 'cumplidas');

        } else {
            ulProximas.innerHTML = `<li>Error al cargar agenda: ${data.message}</li>`;
            ulPendientes.innerHTML = '<li>Error al cargar citas pendientes</li>';
            ulCumplidas.innerHTML = '<li>Error al cargar citas cumplidas</li>';
            console.error('Error al cargar agenda:', data.message);
        }
    } catch (error) {
        ulProximas.innerHTML = '<li>Error de conexión al cargar agenda.</li>';
        ulPendientes.innerHTML = '<li>Error de conexión</li>';
        ulCumplidas.innerHTML = '<li>Error de conexión</li>';
        console.error('Error de red al cargar agenda:', error);
    }
}
    // --- Cargar lista de pacientes (REAL) ---
    async function cargarListaPacientes() {
        const ul = document.getElementById('pacientes-list');
        ul.innerHTML = '<li>Cargando lista de pacientes...</li>';

        try {
            // RUTA CORREGIDA
            const response = await fetch('../CONTROLLER/get_lista_pacientes.php?profesional_id=' + profesionalId);
            const data = await response.json();

            if (data.status === 'success') {
                ul.innerHTML = '';
                if (data.pacientes && data.pacientes.length > 0) {
                    data.pacientes.forEach(p => {
                        const li = document.createElement('li');
                        // Asegúrate de que las propiedades del objeto paciente coincidan con las que retorna get_lista_pacientes.php
                        li.textContent = `${p.nombres || ''} ${p.apellidos || ''}`.trim(); // Concatena nombres y apellidos
                        li.addEventListener('click', () => {
                            mostrarInfoPaciente(p);
                            // Cambiar a la pestaña de info-paciente
                        });
                        ul.appendChild(li);
                    });
                } else {
                    ul.innerHTML = '<li>No hay pacientes asociados a tu perfil.</li>';
                }
            } else {
                ul.innerHTML = `<li>Error al cargar pacientes: ${data.message}</li>`;
                console.error('Error al cargar pacientes:', data.message);
            }
        } catch (error) {
            ul.innerHTML = '<li>Error de conexión al cargar pacientes.</li>';
            console.error('Error de red al cargar pacientes:', error);
        }
    }

    // Función auxiliar para mostrar información detallada del paciente
    function mostrarInfoPaciente(paciente) {
        const div = document.getElementById('info-paciente-detalle');
        // Asegúrate de que las propiedades del objeto paciente coincidan con las de tu BD
        div.innerHTML = `
            <h3>${paciente.nombres || ''} ${paciente.apellidos || ''}</h3>
            <p><strong>Email:</strong> ${paciente.correo_electronico || 'N/A'}</p>
            <p><strong>Teléfono:</strong> ${paciente.telefono || 'N/A'}</p>
            <p><strong>Fecha de Nacimiento:</strong> ${paciente.fecha_nacimiento || 'N/A'}</p>
            <p><strong>Edad:</strong> ${paciente.edad || 'N/A'}</p>
            <p><strong>Curso:</strong> ${paciente.curso || 'N/A'}</p>
            <p><strong>Jornada:</strong> ${paciente.jornada || 'N/A'}</p>
            <p><strong>Domicilio:</strong> ${paciente.domicilio || 'N/A'}</p>
            <p><strong>Acudiente:</strong> ${paciente.nombre_acudiente || 'N/A'}</p>
            <p><strong>Teléfono Acudiente:</strong> ${paciente.telefono_acudiente || 'N/A'}</p>
        `;
    }

 // --- Cargar publicaciones pendientes para el muro (REAL) ---
async function cargarPublicacionesMuro() {
    const ul = document.getElementById('publicaciones-muro-list');
    ul.innerHTML = '<li>Cargando publicaciones pendientes...</li>';

    try {
        const response = await fetch('../CONTROLLER/get_publicaciones_pendientes_muro.php');
        const data = await response.json();

        if (data.status === 'success') {
            ul.innerHTML = '';
            if (data.publicaciones && data.publicaciones.length > 0) {
                data.publicaciones.forEach(pub => {
                    const li = document.createElement('li');
                    li.style.border = '1px solid #ddd';
                    li.style.padding = '15px';
                    li.style.margin = '10px 0';
                    li.style.borderRadius = '8px';
                    li.style.backgroundColor = '#f9f9f9';
                    
                    li.innerHTML = `
                        <div style="margin-bottom: 10px;">
                            <strong>Autor:</strong> ${pub.nombre_autor || 'N/A'}<br>
                            <strong>Fecha:</strong> ${pub.fecha_publicacion || 'N/A'} ${pub.hora_publicacion || ''}<br>
                            <strong>Contenido:</strong><br>
                            <div style="background: white; padding: 10px; border-radius: 5px; margin: 5px 0;">
                                ${pub.contenido || 'Sin contenido'}
                            </div>
                        </div>
                        <div class="publicacion-acciones">
                            <button class="aprobar-btn" data-id="${pub.id_publicacion}">Aprobar</button>
                            <button class="rechazar-btn" data-id="${pub.id_publicacion}">Rechazar</button>
                        </div>
                    `;
                    ul.appendChild(li);
                });

                // CORRECCIÓN: Usar los selectores correctos para los botones
                ul.querySelectorAll('.aprobar-btn').forEach(button => {
                    button.addEventListener('click', () => {
                        manejarPublicacion(button.dataset.id, 'activa');
                    });
                });

                ul.querySelectorAll('.rechazar-btn').forEach(button => {
                    button.addEventListener('click', () => {
                        manejarPublicacion(button.dataset.id, 'inactiva');
                    });
                });

            } else {
                ul.innerHTML = '<li>No hay publicaciones pendientes por revisar.</li>';
            }
        } else {
            ul.innerHTML = `<li>Error al cargar publicaciones: ${data.message}</li>`;
            console.error('Error al cargar publicaciones del muro:', data.message);
        }
    } catch (error) {
        ul.innerHTML = '<li>Error de conexión al cargar publicaciones.</li>';
        console.error('Error de red al cargar publicaciones del muro:', error);
    }
}

    // --- Cargar chats pasados (REAL) ---
    async function cargarChatsPasados() {
        const ul = document.getElementById('chats-pasados-list');
        ul.innerHTML = '<li>Cargando chats pasados...</li>';

        try {
            // RUTA CORREGIDA
            const response = await fetch('../CONTROLLER/get_chats_pasados.php?profesional_id=' + profesionalId);
            const data = await response.json();

            if (data.status === 'success') {
                ul.innerHTML = '';
                if (data.chats && data.chats.length > 0) {
                    data.chats.forEach(chat => {
                        const li = document.createElement('li');
                        li.textContent = `Paciente: ${chat.nombre_paciente || 'N/A'} - Fecha: ${chat.fecha || 'N/A'} - Resumen: ${chat.resumen || 'N/A'}`;
                        // Podrías añadir un enlace para ver el historial de chat completo
                        ul.appendChild(li);
                    });
                } else {
                    ul.innerHTML = '<li>No hay chats pasados.</li>';
                }
            } else {
                ul.innerHTML = `<li>Error al cargar chats pasados: ${data.message}</li>`;
                console.error('Error al cargar chats pasados:', data.message);
            }
        } catch (error) {
            ul.innerHTML = '<li>Error de conexión al cargar chats pasados.</li>';
            console.error('Error de red al cargar chats pasados:', error);
        }
    }


    // --- Lógica para la Edición de Perfil Completo ---
    // Función para precargar los datos del perfil en el formulario (usando initialPerfilData de PHP)
    function loadFullSpecialistDataForEdit() {
        // Asignar datos de usuario
        editSpecialistIdInput.value = profesionalId;
        editSpecialistNicknameInput.value = initialPerfilData.nickname;
        editSpecialistEmailInput.value = initialPerfilData.correo_electronico;
        editSpecialistDocNumInput.value = initialPerfilData.documento;
        // La selección de estado y tipo de documento ya está hecha en el PHP con 'selected'

        // Asignar datos de profesional
        editProfesionalNombresInput.value = initialPerfilData.nombres;
        editProfesionalApellidosInput.value = initialPerfilData.apellidos;
        editProfesionalDomicilioInput.value = initialPerfilData.domicilio;
        editProfesionalTelefonoInput.value = initialPerfilData.telefono;
        editProfesionalEspecialidadInput.value = initialPerfilData.especialidad;
        editProfesionalCargoInput.value = initialPerfilData.cargo;
        editProfesionalJornadaInput.value = initialPerfilData.jornada;
        editProfesionalLicenciaInput.value = initialPerfilData.num_licencia;

        // Cargar horarios al inicio
        renderHorarios();
    }

    // Manejador del formulario de edición de perfil completo
editSpecialistForm.addEventListener("submit", async function(event) {
    event.preventDefault();

    // Verificar si el email fue modificado (pero no debería ser posible ahora)
    const currentEmail = editSpecialistEmailInput.value;
    if (currentEmail !== initialPerfilData.correo_electronico) {
        alert('Por favor, usa el botón "Cambiar Email" para modificar tu correo electrónico.');
        editSpecialistEmailInput.value = initialPerfilData.correo_electronico;
        return;
    }

    // Recolección de datos
    const data = {
        id_usuario: profesionalId,
        nickname: editSpecialistNicknameInput.value,
        correo_electronico: editSpecialistEmailInput.value,
        nombres: editProfesionalNombresInput.value,
        apellidos: editProfesionalApellidosInput.value,
        domicilio: editProfesionalDomicilioInput.value,
        telefono: editProfesionalTelefonoInput.value,
        especialidad: editProfesionalEspecialidadInput.value,
        cargo: editProfesionalCargoInput.value,
        jornada: editProfesionalJornadaInput.value,
        num_licencia: editProfesionalLicenciaInput.value
    };

    try {
        const response = await fetch('../CONTROLLER/update_profesional_perfil_completo.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.status === 'success') {
            // Mostrar alerta de éxito
            Swal.fire({
                icon: 'success',
                title: '¡Cambios guardados!',
                text: 'Los datos de tu perfil se han actualizado correctamente.',
                confirmButtonColor: '#667eea'
            });
            showMessage(perfilMsg, result.message, 'success');
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Error: ' + result.message,
                confirmButtonColor: '#667eea'
            });
            showMessage(perfilMsg, "Error: " + result.message, 'error');
        }
    } catch (error) {
        console.error("Error de red al actualizar perfil completo:", error);
        Swal.fire({
            icon: 'error',
            title: 'Error de conexión',
            text: 'No se pudieron guardar los cambios. Intenta de nuevo.',
            confirmButtonColor: '#667eea'
        });
        showMessage(perfilMsg, "Error de conexión al actualizar su perfil.", 'error');
    }
});

// Agrega esta función en el DOMContentLoaded
function setupEmailChange() {
    const btnCambiarEmail = document.getElementById('btnCambiarEmail');
    const modalCambioEmail = document.getElementById('modalCambioEmail');
    const formCambioEmail = document.getElementById('formCambioEmail');
    const nuevoEmailInput = document.getElementById('nuevoEmail');
    const mensajeCambioEmail = document.getElementById('mensajeCambioEmail');
    const emailActualInput = document.getElementById('editSpecialistEmail');

    // Función para cerrar el modal
    window.cerrarModalCambioEmail = function() {
        if (modalCambioEmail) {
            modalCambioEmail.style.display = 'none';
            nuevoEmailInput.value = '';
            mensajeCambioEmail.textContent = '';
        }
    };

    // Abrir modal
    if (btnCambiarEmail) {
        btnCambiarEmail.addEventListener('click', function() {
            if (modalCambioEmail) {
                modalCambioEmail.style.display = 'flex';
                nuevoEmailInput.value = '';
                mensajeCambioEmail.textContent = '';
            }
        });
    }

    // Cerrar modal haciendo clic fuera del contenido
    if (modalCambioEmail) {
        modalCambioEmail.addEventListener('click', function(e) {
            if (e.target === modalCambioEmail) {
                cerrarModalCambioEmail();
            }
        });
    }

    // Enviar formulario
    if (formCambioEmail) {
        formCambioEmail.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const nuevoEmail = nuevoEmailInput.value.trim();
            
            if (!nuevoEmail) {
                showModalMessage(mensajeCambioEmail, 'Por favor ingresa un email', 'error');
                return;
            }
            
            if (!isValidEmail(nuevoEmail)) {
                showModalMessage(mensajeCambioEmail, 'Por favor ingresa un email válido', 'error');
                return;
            }

            if (nuevoEmail === emailActualInput.value) {
                showModalMessage(mensajeCambioEmail, 'El nuevo email no puede ser igual al actual', 'error');
                return;
            }

            try {
                // Mostrar loading
                const submitBtn = formCambioEmail.querySelector('button[type="submit"]');
                const originalText = submitBtn.textContent;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
                submitBtn.disabled = true;

                const response = await fetch('../CONTROLLER/solicitar_cambio_email_profesional.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ 
                        new_email: nuevoEmail,
                        id_profesional: profesionalId 
                    })
                });
                
                const result = await response.json();

                // Restaurar botón
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;

                if (result.status === 'success') {
                    showModalMessage(mensajeCambioEmail, result.message, 'success');
                    setTimeout(() => {
                        cerrarModalCambioEmail();
                    }, 3000);
                } else {
                    showModalMessage(mensajeCambioEmail, 'Error: ' + result.message, 'error');
                }
            } catch (error) {
                console.error("Error de conexión:", error);
                showModalMessage(mensajeCambioEmail, 'Error de conexión. Intenta de nuevo.', 'error');
                
                // Restaurar botón en caso de error
                const submitBtn = formCambioEmail.querySelector('button[type="submit"]');
                submitBtn.innerHTML = 'Solicitar Cambio';
                submitBtn.disabled = false;
            }
        });
    }
}

// Función para validar fortaleza de contraseña
function validarFortalezaContrasena(password) {
    // Incluye el punto (.) como carácter especial válido
    const regex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.])[A-Za-z\d@$!%*?&.]{8,}$/;
    return regex.test(password);
}

function mostrarRequisitosContrasena() {
    const mensaje = `
        La contraseña debe contener:
        • Mínimo 8 caracteres
        • Al menos una letra mayúscula
        • Al menos una letra minúscula  
        • Al menos un número
        • Al menos un carácter especial (@$!%*?&.)
    `;
    return mensaje;
}

    // --- Lógica para la Disponibilidad Horaria (CRUD) ---
    const addHorarioForm = document.getElementById('addHorarioForm');
    const listaHorarios = document.getElementById('lista-horarios');
    const disponibilidadMsg = document.getElementById('disponibilidad-msg');

// Función para renderizar los horarios desde la variable inicial (o después de un CRUD)
    function renderHorarios() {
        listaHorarios.innerHTML = '';
        if (currentHorarios.length > 0) {
            currentHorarios.forEach((h) => {
                const li = document.createElement('li');
                li.innerHTML = `
                    ${h.dia_semana}: ${h.hora_inicio} - ${h.hora_fin}
                    <button class="delete-horario-btn" data-dia="${h.dia_semana}" data-inicio="${h.hora_inicio}" data-fin="${h.hora_fin}">Eliminar</button>
                `; // Se elimina data-index
                listaHorarios.appendChild(li);
            });

            // Añadir event listeners para eliminar
            listaHorarios.querySelectorAll('.delete-horario-btn').forEach(button => {
                button.addEventListener('click', () => {
                    eliminarHorario(button.dataset.dia, button.dataset.inicio, button.dataset.fin);
                });
            });

        } else {
            listaHorarios.innerHTML = '<li>No tienes horarios de disponibilidad definidos.</li>';
        }
    }
// Manejador para agregar horario
    addHorarioForm.addEventListener('submit', async function(event) {
        event.preventDefault();

        const dia = document.getElementById('horarioDia').value;
        const inicio = document.getElementById('horarioInicio').value;
        const fin = document.getElementById('horarioFin').value;

        if (!dia || !inicio || !fin) {
            showMessage(disponibilidadMsg, "Por favor, completa todos los campos para el horario.", 'error');
            return;
        }

        try {
            // *** CAMBIO CLAVE: Usar manage_profesional_horarios.php con action=add ***
            const response = await fetch('../CONTROLLER/manage_profesional_horarios.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=add&profesional_id=${profesionalId}&dia_semana=${dia}&hora_inicio=${inicio}&hora_fin=${fin}`
            });
            const result = await response.json();

            if (result.status === 'success') {
                showMessage(disponibilidadMsg, result.message, 'success');
                
                // *** Actualizar la lista con el array devuelto por PHP ***
                currentHorarios = result.horarios_actualizados;
                renderHorarios(); // Re-renderizar con los datos frescos
            } else {
                showMessage(disponibilidadMsg, "Error al agregar horario: " + result.message, 'error');
            }
        } catch (error) {
            // Este error ya no debería aparecer si la ruta es correcta
            console.error("Error de red al agregar horario:", error);
            showMessage(disponibilidadMsg, "Error de conexión al agregar horario.", 'error');
        }
    });

// Manejador para eliminar horario
    async function eliminarHorario(dia, inicio, fin) {
        if (!confirm(`¿Estás seguro de que quieres eliminar el horario ${dia} de ${inicio} a ${fin}?`)) {
            return;
        }

        try {
            // *** CAMBIO CLAVE: Usar manage_profesional_horarios.php con action=delete ***
            const response = await fetch('../CONTROLLER/manage_profesional_horarios.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=delete&profesional_id=${profesionalId}&dia_semana=${dia}&hora_inicio=${inicio}&hora_fin=${fin}`
            });
            const result = await response.json();

            if (result.status === 'success') {
                showMessage(disponibilidadMsg, result.message, 'success');
                // *** Actualizar la lista con el array devuelto por PHP ***
                currentHorarios = result.horarios_actualizados;
                renderHorarios();
            } else {
                showMessage(disponibilidadMsg, "Error al eliminar horario: " + result.message, 'error');
            }
        } catch (error) {
            console.error("Error de red al eliminar horario:", error);
            showMessage(disponibilidadMsg, "Error de conexión al eliminar horario.", 'error');
        }
    }

    // Simular función para recargar horarios (necesitarías crear un get_horarios.php)
    async function recargarHorariosDesdeBD() {
        // En un entorno real, deberías implementar este fetch a un controlador get_horarios.php
        // y actualizar la variable initialHorarios con los datos frescos.
        // Por ahora, solo re-renderizamos si se añade correctamente
        // Para este ejemplo, solo re-renderizamos para reflejar el cambio.
        // **NOTA: DEBES IMPLEMENTAR LA LÓGICA DE RECARGA REAL.**
        console.log("Simulando recarga de horarios. Necesitas implementar la llamada a get_horarios.php");
        // Si el controlador add_horario devuelve la lista completa, puedes usarla
        // Si no, debes añadir el nuevo elemento manualmente o forzar una recarga de la página.

        // Simulación: Recarga el listado haciendo un fetch real al que inicializa initialHorarios
        try {
            const response = await fetch('../CONTROLLER/get_horarios_profesional.php?id=' + profesionalId);
            const data = await response.json();
            if (data.status === 'success') {
                // Asume que la respuesta tiene un array de horarios
                currentHorarios = data.horarios;
                renderHorarios();
            }
        } catch(e) {
            // Manejo de error de recarga
        }

    }


    // --- Botón enviar recordatorio ---
    document.getElementById('btn-send-reminder').addEventListener('click', () => {
    });

    // --- Lógica para el toggle de disponibilidad general ---
    const toggleDisponibilidad = document.getElementById('toggle-disponibilidad');
    const estadoDisponibilidadTexto = document.getElementById('estado-disponibilidad-texto');

    // Inicializar el texto en base al estado de PHP
    if (toggleDisponibilidad) {
        estadoDisponibilidadTexto.textContent = toggleDisponibilidad.checked ? 'Disponible' : 'No Disponible';
    }


    toggleDisponibilidad.addEventListener('change', function() {
        const nuevoEstado = this.checked ? 1 : 0;
        fetch('../CONTROLLER/update_profesional_disponibilidad.php', { // RUTA CORREGIDA
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `profesional_id=${profesionalId}&estado=${nuevoEstado}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                estadoDisponibilidadTexto.textContent = nuevoEstado === 1 ? 'Disponible' : 'No Disponible';
                showMessage(disponibilidadMsg, data.message, 'success');
            } else {
                // Revertir el estado del toggle si la actualización falla
                this.checked = !this.checked;
                showMessage(disponibilidadMsg, "Error: " + data.message, 'error');
            }
        })
        .catch(error => {
            this.checked = !this.checked; // Revertir en caso de fallo de red
            showMessage(disponibilidadMsg, "Error de red al cambiar disponibilidad.", 'error');
            console.error('Error:', error);
        });
    });


    // --- Funciones de Publicación para el Muro (Scope local) ---

    // --- Cargar publicaciones pendientes para el muro (REAL) ---
    async function cargarPublicacionesMuro() {
        const ul = document.getElementById('publicaciones-muro-list');
        ul.innerHTML = '<li>Cargando publicaciones pendientes...</li>';

        try {
            const response = await fetch('../CONTROLLER/get_publicaciones_pendientes_muro.php');
            const data = await response.json();

            if (data.status === 'success') {
                ul.innerHTML = '';
                if (data.publicaciones && data.publicaciones.length > 0) {
                    data.publicaciones.forEach(pub => {
                        const li = document.createElement('li');
                        li.style.border = '1px solid #ddd';
                        li.style.padding = '15px';
                        li.style.margin = '10px 0';
                        li.style.borderRadius = '8px';
                        li.style.backgroundColor = '#f9f9f9';
                        
                        li.innerHTML = `
                            <div style="margin-bottom: 10px;">
                                <strong>Autor:</strong> ${pub.nombre_autor || 'N/A'}<br>
                                <strong>Fecha:</strong> ${pub.fecha_publicacion || 'N/A'} ${pub.hora_publicacion || ''}<br>
                                <strong>Contenido:</strong><br>
                                <div style="background: white; padding: 10px; border-radius: 5px; margin: 5px 0;">
                                    ${pub.contenido || 'Sin contenido'}
                                </div>
                            </div>
                            <div class="publicacion-acciones">
                                <button class="aprobar-btn" data-id="${pub.id_publicacion}">Aprobar</button>
                                <button class="rechazar-btn" data-id="${pub.id_publicacion}">Rechazar</button>
                            </div>
                        `;
                        ul.appendChild(li);
                    });

                    // Añadir event listeners a los botones recién creados
                    ul.querySelectorAll('.aprobar-btn').forEach(button => {
                        button.addEventListener('click', () => {
                            manejarPublicacion(button.dataset.id, 'activa');
                        });
                    });

                    ul.querySelectorAll('.rechazar-btn').forEach(button => {
                        button.addEventListener('click', () => {
                            manejarPublicacion(button.dataset.id, 'inactiva');
                        });
                    });

                } else {
                    ul.innerHTML = '<li>No hay publicaciones pendientes por revisar.</li>';
                }
            } else {
                ul.innerHTML = `<li>Error al cargar publicaciones: ${data.message}</li>`;
                console.error('Error al cargar publicaciones del muro:', data.message);
            }
        } catch (error) {
            ul.innerHTML = '<li>Error de conexión al cargar publicaciones.</li>';
            console.error('Error de red al cargar publicaciones del muro:', error);
        }
    }

    // --- Nueva función para manejar la acción de aprobar/rechazar publicación ---
    async function manejarPublicacion(id_publicacion, estado) {
        const accionTexto = estado === 'activa' ? 'aprobar' : 'rechazar';
        
        if (!confirm(`¿Estás seguro de que quieres ${accionTexto} esta publicación?`)) {
            return;
        }

        try {
            const response = await fetch('../CONTROLLER/cambiar_estado_publicacion.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `id_publicacion=${id_publicacion}&estado=${estado}`
            });
            
            const data = await response.json();

            if (data.success) {
                alert(data.message);
                cargarPublicacionesMuro(); // Recarga las publicaciones para actualizar la lista
            } else {
                alert('Error: ' + data.message);
                console.error('Error al manejar publicación:', data.message);
            }
        } catch (error) {
            alert('Error de conexión al procesar la publicación.');
            console.error('Error de red al manejar publicación:', error);
        }
    }

    // Función de validación para publicaciones del profesional
    function validarPublicacionProfesional(event) {
        const encabezado = document.getElementById('encabezadoProfesional').value.trim();
        const mensaje = document.getElementById('mensajeProfesional').value.trim();
        const errorDiv = document.getElementById('validacionPublicacionError');
        const MAX_LENGTH_MENSAJE = 1000;
        const MAX_LENGTH_ENCABEZADO = 255;

        // Limpiar errores anteriores
        errorDiv.style.display = 'none';
        errorDiv.textContent = '';

        // Validación de Mensaje (Requerido y Longitud)
        if (mensaje === "") {
            errorDiv.textContent = 'El campo Mensaje no puede estar vacío.';
            errorDiv.style.display = 'block';
            event.preventDefault();
            return false;
        }

        if (mensaje.length > MAX_LENGTH_MENSAJE) {
            errorDiv.textContent = `El mensaje excede el límite de ${MAX_LENGTH_MENSAJE} caracteres.`;
            errorDiv.style.display = 'block';
            event.preventDefault();
            return false;
        }

        // Validación de Encabezado (Longitud)
        if (encabezado.length > MAX_LENGTH_ENCABEZADO) {
            errorDiv.textContent = `El Encabezado excede el límite de ${MAX_LENGTH_ENCABEZADO} caracteres.`;
            errorDiv.style.display = 'block';
            event.preventDefault();
            return false;
        }

        // Si todo es correcto, permite el envío
        return true;
    }

    // Agregar la validación al formulario de publicación (asumo que tiene el id formNuevaPublicacionProfesional)
    const formNuevaPublicacionProfesional = document.getElementById('formNuevaPublicacionProfesional');
    if (formNuevaPublicacionProfesional) {
        formNuevaPublicacionProfesional.addEventListener('submit', validarPublicacionProfesional);
    }
    

    // Función para manejar mensajes de éxito (Swal.fire es de SweetAlert2, asumido disponible)
    function gestionarAlertasPublicaciones() {
        const urlParams = new URLSearchParams(window.location.search);
        const success = urlParams.get('success');

        if (success === 'publicacion_exitosa') {
            // Asegúrate de que Swal está disponible (SweetAlert2)
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: '¡Publicación Exitosa!',
                    text: 'Tu publicación ha sido publicada inmediatamente en el muro.',
                    confirmButtonColor: '#667eea'
                });
            } else {
                alert('¡Publicación Exitosa!');
            }
            
            // Limpiar el formulario después de publicar
            const form = document.getElementById('formNuevaPublicacionProfesional');
            if (form) {
                form.reset();
                const contador = document.getElementById('contadorProfesional');
                if (contador) contador.textContent = '0';
            }
        }
    }
    
    // --- Funciones de Modal de Recomendaciones (Scope local) ---

    // --- Función para mostrar modal de recomendaciones ---
    function mostrarModalRecomendaciones(cita) {
        // Cierra cualquier modal abierto
        cerrarModal('modalRecomendaciones');
        cerrarModal('modalHistoriaClinica'); 

        const modalHTML = `
            <div class="modal-overlay" id="modalRecomendaciones">
                <div class="modal-content">
                    <h3>Agregar Recomendaciones - ${cita.paciente}</h3>
                    <form id="formRecomendaciones">
                        <input type="hidden" id="recomendacionIdCita" value="${cita.id_cita}">
                        <input type="hidden" id="recomendacionIdPaciente" value="${cita.id_paciente}">
                        
                        <div class="form-group">
                            <label for="recomendacionesTexto">Recomendaciones:</label>
                            <textarea id="recomendacionesTexto" rows="8" placeholder="Escribe las recomendaciones para el paciente..." required></textarea>
                        </div>
                        
                        <div class="modal-actions">
                            <button type="button" class="btn-secondary" onclick="cerrarModal('modalRecomendaciones')">Cancelar</button>
                            <button type="submit" class="btn-primary">Guardar Recomendaciones</button>
                        </div>
                    </form>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        
        // Cargar recomendaciones existentes si las hay
        cargarRecomendacionesExistentes(cita.id_cita);
        
        document.getElementById('formRecomendaciones').addEventListener('submit', guardarRecomendaciones);
    }

    // --- Función para cargar recomendaciones existentes ---
    async function cargarRecomendacionesExistentes(id_cita) {
        try {
            const response = await fetch(`../CONTROLLER/gestionar_recomendaciones.php?id_cita=${id_cita}`);
            const data = await response.json();
            
            if (data.status === 'success' && data.data && data.data.recomendaciones) {
                document.getElementById('recomendacionesTexto').value = data.data.recomendaciones;
            } else {
                // Limpiar el campo si no hay datos o falla
                 document.getElementById('recomendacionesTexto').value = '';
            }
        } catch (error) {
            console.error('Error al cargar recomendaciones existentes:', error);
        }
    }

    // --- Función para guardar recomendaciones ---
    async function guardarRecomendaciones(event) {
        event.preventDefault();
        
        const id_cita = document.getElementById('recomendacionIdCita').value;
        const id_paciente = document.getElementById('recomendacionIdPaciente').value;
        const recomendaciones = document.getElementById('recomendacionesTexto').value;

        try {
            const response = await fetch('../CONTROLLER/gestionar_recomendaciones.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'guardar_recomendacion',
                    id_cita: id_cita,
                    id_paciente: id_paciente,
                    recomendaciones: recomendaciones
                })
            });
            const data = await response.json();

            if (data.status === 'success') {
                alert(data.message);
                cerrarModal('modalRecomendaciones');
            } else {
                alert('Error: ' + data.message);
            }
        } catch (error) {
            alert('Error de conexión al guardar las recomendaciones.');
            console.error('Error:', error);
        }
    }

    // --- Funciones de Modal de Historia Clínica (Scope local) ---
    
    // --- Función para mostrar modal de historia clínica ---
    function mostrarModalHistoriaClinica(cita) {
        // Cierra cualquier modal abierto
        cerrarModal('modalRecomendaciones');
        cerrarModal('modalHistoriaClinica');
        
        const modalHTML = `
            <div class="modal-overlay" id="modalHistoriaClinica">
                <div class="modal-content large-modal">
                    <h3>Historia Clínica - ${cita.paciente}</h3>
                    <form id="formHistoriaClinica">
                        <input type="hidden" id="historiaIdCita" value="${cita.id_cita}">
                        <input type="hidden" id="historiaIdPaciente" value="${cita.id_paciente}">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="fechaConsulta">Fecha de Consulta:</label>
                                <input type="date" id="fechaConsulta" value="${new Date().toISOString().split('T')[0]}" required>
                            </div>
                            <div class="form-group">
                                <label for="proximaCita">Próxima Cita:</label>
                                <input type="date" id="proximaCita">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="motivoConsulta">Motivo de Consulta:</label>
                            <textarea id="motivoConsulta" rows="3" placeholder="Describa el motivo principal de la consulta..." required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="historiaEnfermedadActual">Historia de la Enfermedad Actual:</label>
                            <textarea id="historiaEnfermedadActual" rows="4" placeholder="Desarrollo temporal, factores asociados..."></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="antecedentesPersonales">Antecedentes Personales:</label>
                                <textarea id="antecedentesPersonales" rows="3" placeholder="Historia médica, desarrollo, educación..."></textarea>
                            </div>
                            <div class="form-group">
                                <label for="antecedentesFamiliares">Antecedentes Familiares:</label>
                                <textarea id="antecedentesFamiliares" rows="3" placeholder="Historia familiar relevante..."></textarea>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="estadoMental">Evaluación del Estado Mental:</label>
                            <textarea id="estadoMental" rows="3" placeholder="Apariencia, conducta, lenguaje, afecto..."></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="evaluacionCognitiva">Evaluación Cognitiva:</label>
                                <textarea id="evaluacionCognitiva" rows="3" placeholder="Atención, memoria, pensamiento..."></textarea>
                            </div>
                            <div class="form-group">
                                <label for="evaluacionAfectiva">Evaluación Afectiva:</label>
                                <textarea id="evaluacionAfectiva" rows="3" placeholder="Estado de ánimo, emociones..."></textarea>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="evaluacionConductual">Evaluación Conductual:</label>
                            <textarea id="evaluacionConductual" rows="3" placeholder="Conducta observable, patrones..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="impresionDiagnostica">Impresión Diagnóstica:</label>
                            <textarea id="impresionDiagnostica" rows="3" placeholder="Análisis e impresión clínica..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="diagnosticoPrincipal">Diagnóstico Principal:</label>
                            <input type="text" id="diagnosticoPrincipal" placeholder="Diagnóstico según DSM-5/CIE-10">
                        </div>
                        
                        <div class="form-group">
                            <label for="diagnosticosSecundarios">Diagnósticos Secundarios:</label>
                            <textarea id="diagnosticosSecundarios" rows="2" placeholder="Otros diagnósticos relevantes..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="objetivosTerapeuticos">Objetivos Terapéuticos:</label>
                            <textarea id="objetivosTerapeuticos" rows="3" placeholder="Metas y objetivos del tratamiento..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="intervencionRealizada">Intervención Realizada:</label>
                            <textarea id="intervencionRealizada" rows="3" placeholder="Técnicas y abordajes utilizados..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="recomendacionesHistoria">Recomendaciones y Plan:</label>
                            <textarea id="recomendacionesHistoria" rows="3" placeholder="Recomendaciones específicas..."></textarea>
                        </div>
                        
                        <div class="modal-actions">
                            <button type="button" class="btn-secondary" onclick="cerrarModal('modalHistoriaClinica')">Cancelar</button>
                            <button type="button" class="btn-info" onclick="descargarPDFHistoria(${cita.id_cita})" id="btnDescargarPDF" style="display:none;">
                                <i class="fas fa-download"></i> Descargar PDF
                            </button>
                            <button type="submit" class="btn-primary">Guardar Historia Clínica</button>
                        </div>
                    </form>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        
        // Cargar historia clínica existente si la hay
        cargarHistoriaClinicaExistente(cita.id_cita);
        
        document.getElementById('formHistoriaClinica').addEventListener('submit', guardarHistoriaClinica);
    }

    // --- Función para cargar historia clínica existente ---
    async function cargarHistoriaClinicaExistente(id_cita) {
        try {
            const response = await fetch(`../CONTROLLER/gestionar_historias_clinicas.php?id_cita=${id_cita}`);
            const data = await response.json();
            
            if (data.status === 'success' && data.data) {
                const hc = data.data;
                document.getElementById('fechaConsulta').value = hc.fecha_consulta || '';
                document.getElementById('proximaCita').value = hc.proxima_cita || '';
                document.getElementById('motivoConsulta').value = hc.motivo_consulta || '';
                document.getElementById('historiaEnfermedadActual').value = hc.historia_enfermedad_actual || '';
                document.getElementById('antecedentesPersonales').value = hc.antecedentes_personales || '';
                document.getElementById('antecedentesFamiliares').value = hc.antecedentes_familiares || '';
                document.getElementById('estadoMental').value = hc.estado_mental || '';
                document.getElementById('evaluacionCognitiva').value = hc.evaluacion_cognitiva || '';
                document.getElementById('evaluacionAfectiva').value = hc.evaluacion_afectiva || '';
                document.getElementById('evaluacionConductual').value = hc.evaluacion_conductual || '';
                document.getElementById('impresionDiagnostica').value = hc.impresion_diagnostica || '';
                document.getElementById('diagnosticoPrincipal').value = hc.diagnostico_principal || '';
                document.getElementById('diagnosticosSecundarios').value = hc.diagnosticos_secundarios || '';
                document.getElementById('objetivosTerapeuticos').value = hc.objetivos_terapeuticos || '';
                document.getElementById('intervencionRealizada').value = hc.intervencion_realizada || '';
                document.getElementById('recomendacionesHistoria').value = hc.recomendaciones || '';
                
                // Mostrar botón de descarga
                document.getElementById('btnDescargarPDF').style.display = 'inline-block';
            }
        } catch (error) {
            console.error('Error al cargar historia clínica existente:', error);
        }
    }

    // --- Función para guardar historia clínica ---
    async function guardarHistoriaClinica(event) {
        event.preventDefault();
        
        const formData = {
            action: 'guardar_historia',
            id_cita: document.getElementById('historiaIdCita').value,
            id_paciente: document.getElementById('historiaIdPaciente').value,
            fecha_consulta: document.getElementById('fechaConsulta').value,
            motivo_consulta: document.getElementById('motivoConsulta').value,
            historia_enfermedad_actual: document.getElementById('historiaEnfermedadActual').value,
            antecedentes_personales: document.getElementById('antecedentesPersonales').value,
            antecedentes_familiares: document.getElementById('antecedentesFamiliares').value,
            estado_mental: document.getElementById('estadoMental').value,
            evaluacion_cognitiva: document.getElementById('evaluacionCognitiva').value,
            evaluacion_afectiva: document.getElementById('evaluacionAfectiva').value,
            evaluacion_conductual: document.getElementById('evaluacionConductual').value,
            impresion_diagnostica: document.getElementById('impresionDiagnostica').value,
            diagnostico_principal: document.getElementById('diagnosticoPrincipal').value,
            diagnosticos_secundarios: document.getElementById('diagnosticosSecundarios').value,
            objetivos_terapeuticos: document.getElementById('objetivosTerapeuticos').value,
            intervencion_realizada: document.getElementById('intervencionRealizada').value,
            recomendaciones: document.getElementById('recomendacionesHistoria').value,
            proxima_cita: document.getElementById('proximaCita').value || null
        };

        try {
            const response = await fetch('../CONTROLLER/gestionar_historias_clinicas.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(formData)
            });
            const data = await response.json();

            if (data.status === 'success') {
                alert(data.message);
                document.getElementById('btnDescargarPDF').style.display = 'inline-block';
            } else {
                alert('Error: ' + data.message);
            }
        } catch (error) {
            alert('Error de conexión al guardar la historia clínica.');
            console.error('Error:', error);
        }
    }

    // --- Función para descargar PDF ---
    function descargarPDFHistoria(id_cita) {
        window.open(`../CONTROLLER/generar_pdf_historia.php?id_cita=${id_cita}`, '_blank');
    }

    // --- Inicializar todas las funciones al cargar el DOM ---
    loadFullSpecialistDataForEdit(); // <-- Carga los datos del perfil completo y horarios al inicio
    gestionarAlertasPublicaciones(); // Maneja el mensaje de éxito de publicación

    // Activar la primera pestaña (Solicitudes) por defecto al cargar
    document.querySelector('.tab-btn[data-target="solicitudes"]').click();
}); // --- Fin de DOMContentLoaded

// NOTA: Las funciones manejarPublicacion, cargarPublicacionesMuro, validarPublicacionProfesional,
// setupContadorCaracteres, gestionarAlertasPublicaciones y las de gestión de modales
// se movieron DENTRO del DOMContentLoaded o se hicieron globales/injectadas en window
// para que funcionen correctamente. Las funciones globales de manejo de modales
// han sido inyectadas en window dentro del DOMContentLoaded.