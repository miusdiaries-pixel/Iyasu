// ASSETS/JS/script7.js

// NOTA IMPORTANTE DE SEGURIDAD:
// TODOS los endpoints del backend (archivos PHP en CONTROLLER) DEBEN 
// obtener el ID del paciente directamente de la sesión de PHP ($_SESSION['id_paciente']).

// --- Elementos DOM ---
const formPerfil = document.getElementById("formPerfil");
const nombrePacienteInput = document.getElementById("nombrePaciente");
const apellidosPacienteInput = document.getElementById("apellidosPaciente");
const emailPacienteInput = document.getElementById("emailPaciente");
const telefonoPacienteInput = document.getElementById("telefonoPaciente");
const fechaNacimientoPacienteInput = document.getElementById("fechaNacimientoPaciente");
const edadPacienteInput = document.getElementById("edadPaciente");
const domicilioPacienteInput = document.getElementById("domicilioPaciente");
const cursoPacienteInput = document.getElementById("cursoPaciente");
const jornadaPacienteInput = document.getElementById("jornadaPaciente");
const nombreAcudienteInput = document.getElementById("nombreAcudiente");
const telefonoAcudienteInput = document.getElementById("telefonoAcudiente");
const btnGuardarPerfil = document.getElementById("btnGuardarPerfil");

// NUEVOS ELEMENTOS PARA FOTO DE PERFIL
const formFotoPerfil = document.getElementById("formFotoPerfil");
const fileFotoPerfilInput = document.getElementById("fileFotoPerfil");
const profileImgPreview = document.getElementById("profileImgPreview");
const btnSubirFoto = document.getElementById("btnSubirFoto");
const mensajeFotoPerfil = document.getElementById("mensajeFotoPerfil");

// NUEVOS CAMPOS NO EDITABLES
const tipoDocumentoPacienteInput = document.getElementById("tipoDocumentoPaciente");
const documentoPacienteInput = document.getElementById("documentoPaciente");
const nicknamePacienteInput = document.getElementById("nicknamePaciente");
// NUEVO ELEMENTO: Advertencia de perfil
const perfilWarning = document.getElementById("perfilWarning"); 

const fechaCitaInput = document.getElementById("fechaCita");
const horaCitaSelect = document.getElementById("horaCita");
const btnBuscarEspecialistas = document.getElementById("btnBuscarEspecialistas");
const listaEspecialistasDisponibles = document.getElementById("listaEspecialistasDisponibles");
const mensajeEspecialistas = document.getElementById("mensajeEspecialistas");
const tituloPaso2 = document.getElementById("tituloPaso2");

const citasPendientesUl = document.getElementById("citasPendientes");
const citasCompletadasUl = document.getElementById("citasCompletadas"); 
const listaCitasUl = document.getElementById("listaCitas"); 

const recordatoriosUl = document.getElementById("recordatorios");

const inhabilitarCuentaBtn = document.getElementById("inhabilitarCuenta");

// --- CAMBIOS SOLICITADOS ---
const formCambiarContrasena = document.getElementById("formCambiarContrasena");
const currentPasswordInput = document.getElementById("currentPassword");
const newPasswordInput = document.getElementById("newPassword");
const confirmNewPasswordInput = document.getElementById("confirmNewPassword");
const mensajeCambioContrasena = document.getElementById("mensajeCambioContrasena");

// Componentes de "Olvidaste tu contraseña?"
const btnOlvideContrasena = document.getElementById("btnOlvideContrasena");
const recuperarContrasenaForm = document.getElementById("recuperarContrasenaForm");
// NUEVO ELEMENTO: El formulario de recuperación de Iyasu7
const formRecuperacionIyasu7 = document.getElementById("formRecuperacionIyasu7"); 
const emailRecuperarInput = document.getElementById("emailRecuperar");
const btnRecuperar = document.getElementById("btnRecuperar");
const mensajeRecuperacion = document.getElementById("mensajeRecuperacion");

cargarRecomendaciones();

let profileComplete = false;

// Almacenar el email original cargado para detectar cambios
let originalEmail = '';

// --- Constantes de Validación ---
const MAX_LENGTH_NAME = 50;
const MAX_LENGTH_DEFAULT = 100;
const MIN_AGE = 13;
const PHONE_LENGTH = 10;
// SOLO LETRAS y espacios (para nombres y acudientes)
const PATTERN_NAME = /^[A-Za-zñÑáéíóúÁÉÍÓÚ\s]+$/; 
// Solo números, exactamente 10 dígitos (para teléfonos)
const PATTERN_PHONE = /^\d{10}$/; 
// MEJORA: Permite letras, números, espacios, comas, guiones, puntos y el símbolo # (para Calle 5 # 15-25)
const PATTERN_ALPHANUMERIC_ADDRESS = /^[A-Za-z0-9ñÑáéíóúÁÉÍÓÚ\s,._#-]+$/; 
// MEJORA: Contraseña robusta: Mínimo 8 caracteres, 1 mayúscula, 1 minúscula, 1 número, 1 símbolo.
const PATTERN_PASSWORD_ROBUST = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*()_+={}\[\]:;"'<>,.?\/\\|~`]).{8,}$/;


// --- Funciones de Utilidad y Validación ---

/**
 * Valida si la fecha de nacimiento corresponde a una persona mayor o igual a la edad mínima.
 * @param {string} dobString - Fecha de nacimiento en formato 'YYYY-MM-DD'.
 * @returns {boolean} True si es mayor o igual a la edad mínima, False si no.
 */
function isAboveMinAge(dobString) {
    if (!dobString) return false;
    const dob = new Date(dobString);
    const today = new Date();
    // Crea una fecha que es la edad mínima a partir de hoy
    const minAgeDate = new Date(today.getFullYear() - MIN_AGE, today.getMonth(), today.getDate());
    
    // Si la fecha de nacimiento es anterior o igual a la fecha de la edad mínima, la persona cumple o excede la edad.
    return dob <= minAgeDate;
}

function calculateAge(dobString) {
    if (!dobString || dobString === '0000-00-00') {
        return '';
    }
    const dob = new Date(dobString);
    const today = new Date();
    let age = today.getFullYear() - dob.getFullYear();
    const m = today.getMonth() - dob.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) {
        age--;
    }
    return age;
}

/**
 * Función central de validación de campos del perfil (Robustez).
 * @param {HTMLInputElement} input El elemento de input a validar.
 * @returns {boolean} True si el campo es válido, False si no.
 */
function validateFieldRobust(input) {
    const value = input.value.trim();
    const fieldName = input.id;

    if (input.hasAttribute('required') && value === '') {
        return false; // Campo requerido vacío
    }
    
    // Si no es requerido y está vacío, es válido
    if (!input.hasAttribute('required') && value === '') {
        return true; 
    }

    // Validación de longitud general
    if (value.length > MAX_LENGTH_DEFAULT) return false;

    switch (fieldName) {
        case 'nombrePaciente':
        case 'apellidosPaciente':
            if (value.length > MAX_LENGTH_NAME) return false;
            // MEJORA: Solo permite letras y espacios
            return PATTERN_NAME.test(value); 

        case 'nombreAcudiente':
            // MEJORA: Solo permite letras y espacios
            return PATTERN_NAME.test(value); 

        case 'emailPaciente':
            // Validación de email: JavaScript nativo es suficiente para la robustez inicial
            return input.checkValidity();

        case 'telefonoPaciente':
        case 'telefonoAcudiente':
            // MEJORA: 10 dígitos, solo números
            return PATTERN_PHONE.test(value); 

        case 'domicilioPaciente':
            // MEJORA: Permite formato de dirección (letras, números, #, -, , .)
            return PATTERN_ALPHANUMERIC_ADDRESS.test(value);

        case 'fechaNacimientoPaciente':
            return isAboveMinAge(value); // Lógica de edad mínima

        case 'cursoPaciente':
        case 'jornadaPaciente':
            // Se valida que no sea el valor inicial vacío o nulo
            return value !== '' && value !== '0';
            
        default:
            return true;
    }
}


/**
 * Valida si todos los campos obligatorios del perfil están llenos y son válidos.
 * @returns {boolean} True si el perfil está completo y válido, False si no.
 */
function validateProfileComplete() {
    const requiredInputs = formPerfil.querySelectorAll('[required]');
    let isCompleteAndValid = true;

    requiredInputs.forEach(input => {
        if (!validateFieldRobust(input)) {
             isCompleteAndValid = false;
        }
    });

    profileComplete = isCompleteAndValid;

    // LÓGICA CLAVE: Mostrar/Ocultar el mensaje de advertencia
    if (perfilWarning) {
        perfilWarning.style.display = isCompleteAndValid ? 'none' : 'block';
    }


    const tabSolicitarCita = document.getElementById('tabSolicitarCita');
    if (tabSolicitarCita) {
        if (!profileComplete) {
            tabSolicitarCita.title = "Debe completar y validar todos los campos obligatorios de su perfil antes de solicitar una cita.";
            tabSolicitarCita.classList.add('disabled-tab');
        } else {
            tabSolicitarCita.title = "";
            tabSolicitarCita.classList.remove('disabled-tab');
        }
    }

    return isCompleteAndValid;
}

// --- NUEVA LÓGICA: SUBIDA DE FOTO DE PERFIL ---

// 1. Previsualización de la imagen
fileFotoPerfilInput.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            profileImgPreview.src = e.target.result;
            btnSubirFoto.disabled = false; // Habilitar botón de subida
            mensajeFotoPerfil.textContent = `Archivo seleccionado: ${file.name}. Presiona "Subir Foto".`;
            mensajeFotoPerfil.style.color = 'var(--color-text-dark)';
        };
        reader.readAsDataURL(file);
    } else {
        btnSubirFoto.disabled = true;
        mensajeFotoPerfil.textContent = '';
    }
});

// 2. Manejo de la subida de la foto
formFotoPerfil.addEventListener('submit', async function(e) {
    e.preventDefault();

    if (fileFotoPerfilInput.files.length === 0) {
        mensajeFotoPerfil.textContent = 'Selecciona una imagen primero.';
        mensajeFotoPerfil.style.color = 'var(--color-accent-pink-hover)';
        return;
    }
    
    const formData = new FormData(formFotoPerfil);
    
    btnSubirFoto.disabled = true;
    btnSubirFoto.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Subiendo...';
    mensajeFotoPerfil.textContent = 'Subiendo imagen...';
    mensajeFotoPerfil.style.color = 'var(--color-dark-blue-button)';

    try {
        const response = await fetch('../CONTROLLER/upload_foto_perfil.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();

        if (result.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: '¡Foto Actualizada!',
                text: result.message,
                confirmButtonColor: 'var(--color-darker-blue-button)'
            });
            // Añadir anti-cache a la nueva URL
            if (result.url) {
                profileImgPreview.src = result.url + '?' + new Date().getTime(); 
            }
            fileFotoPerfilInput.value = ''; // Limpiar input file
            btnSubirFoto.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> Subir Foto';
            btnSubirFoto.disabled = true;
            mensajeFotoPerfil.textContent = '¡Foto subida con éxito!';
            mensajeFotoPerfil.style.color = 'green';

        } else {
            throw new Error(result.message || 'Error desconocido al subir la foto.');
        }

    } catch (error) {
        console.error("Error al subir la foto:", error);
        Swal.fire({
            icon: 'error',
            title: 'Error de Subida',
            text: error.message || 'Ocurrió un error al subir tu foto de perfil. Asegúrate de que es una imagen válida (JPEG/PNG) y que no excede el límite de tamaño.',
            confirmButtonColor: 'var(--color-accent-pink)'
        });
        btnSubirFoto.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> Subir Foto';
        btnSubirFoto.disabled = false; // Re-habilitar
        mensajeFotoPerfil.textContent = 'Error: ' + (error.message || 'Inténtalo de nuevo.');
        mensajeFotoPerfil.style.color = 'var(--color-accent-pink-hover)';
    }
});

// --- Lógica de Cambio de Correo Electrónico con Verificación ---

/**
 * Maneja la solicitud de cambio de correo electrónico enviando un token de verificación.
 */
async function handleEmailChangeRequest(newEmail) {
    // Implementar un modal o un mensaje claro para el usuario
    const confirmChange = confirm("Estás intentando cambiar tu correo electrónico. Para confirmar el cambio, te enviaremos un enlace de verificación al nuevo correo (" + newEmail + "). ¿Deseas continuar?");
    
    if (!confirmChange) {
        // Restaurar el valor original si el usuario cancela
        emailPacienteInput.value = originalEmail; 
        return;
    }

    // Aquí iría una función para deshabilitar el formulario mientras se envía la solicitud
    alert("Enviando enlace de verificación a " + newEmail + ". Por favor, revisa tu bandeja de entrada.");
    
    try {
        const response = await fetch('../CONTROLLER/solicitar_cambio_email.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ new_email: newEmail })
        });
        const result = await response.json();

        if (result.status === 'success') {
            // Se debe notificar al usuario que la confirmación está pendiente en el nuevo correo.
            alert("✅ Solicitud enviada. Revisa tu nuevo correo (" + newEmail + "). y haz clic en el enlace para completar el cambio. El email actual se mantendrá hasta la verificación.");
        } else {
            alert("❌ Error al solicitar el cambio: " + result.message + ". El correo no se ha modificado.");
            emailPacienteInput.value = originalEmail; // Restaurar si hay un error
        }
    } catch (error) {
        console.error("Error de conexión al solicitar cambio de email:", error);
        alert("❌ Error de conexión. El correo no se ha modificado. Intenta de nuevo.");
        emailPacienteInput.value = originalEmail; // Restaurar si hay error de red
    }
}


// --- Funciones de Carga de Datos ---

/**
 * Función para cargar los datos del paciente en el formulario.
 */
async function cargarDatosPaciente() {
    try {
        const response = await fetch('../CONTROLLER/get_perfil_paciente.php'); 
        const data = await response.json();

        if (data.status === 'success' && data.data) {
            const p = data.data;
            
            // Campos NO editables
            tipoDocumentoPacienteInput.value = p.tipo_documento || '';
            documentoPacienteInput.value = p.documento || '';
            nicknamePacienteInput.value = p.nickname || '';
            
            // Campos editables
            nombrePacienteInput.value = p.nombres || ''; 
            apellidosPacienteInput.value = p.apellidos || '';
            emailPacienteInput.value = p.correo_electronico || ''; 
            telefonoPacienteInput.value = p.telefono || ''; 
            fechaNacimientoPacienteInput.value = p.fecha_nacimiento || ''; 
            domicilioPacienteInput.value = p.domicilio || '';
            cursoPacienteInput.value = p.curso || '';
            jornadaPacienteInput.value = p.jornada || '';
            nombreAcudienteInput.value = p.nombre_acudiente || '';
            telefonoAcudienteInput.value = p.telefono_acudiente || '';

            // Guardar el email original para la verificación de cambio
            originalEmail = p.correo_electronico || '';

            if (p.fecha_nacimiento) {
                edadPacienteInput.value = calculateAge(p.fecha_nacimiento);
            }
            
            // CORRECCIÓN: Cargar la URL de la foto de perfil - MOVER DENTRO DEL BLOQUE
            // CORRECCIÓN: Cargar la URL de la foto de perfil - MOVER DENTRO DEL BLOQUE
if (p.foto_perfil_url) {
    // Las URLs ahora son absolutas desde la raíz, no necesitan ../
    profileImgPreview.src = p.foto_perfil_url + '?' + new Date().getTime();
} else {
    profileImgPreview.src = '/Iyasu-chat_corregido/ASSETS/IMG/Foto predeterminada.png';
}
            
            // Revalida el perfil después de cargar los datos
            validateProfileComplete(); 

        } else {
            // Si la respuesta es success, pero sin data, valida con campos vacíos
            validateProfileComplete(); 
        }
    } catch (error) {
        console.error("Error de conexión o parseo al cargar datos del paciente:", error);
        validateProfileComplete(); 
    }
    
    // ELIMINAR ESTAS LÍNEAS QUE ESTÁN FUERA DEL BLOQUE (líneas 390-397 aproximadamente)
    // Ya no están aquí porque las movimos dentro del bloque if
}

async function cargarRecordatorios() {
    recordatoriosUl.innerHTML = "<li><i class='fas fa-spinner fa-spin'></i> Cargando recordatorios...</li>";
    
    try {
        // Usar el endpoint específico para recordatorios
        const response = await fetch('../CONTROLLER/get_recordatorios_paciente.php');
        const result = await response.json();

        if (result.status === 'success' && result.data && result.data.length > 0) {
            recordatoriosUl.innerHTML = "";
            
            result.data.forEach(c => {
                const li = document.createElement("li");
                
                const fechaCita = new Date(`${c.fecha}T${c.hora}`);
                const hoy = new Date();
                const diffDias = Math.ceil((fechaCita - hoy) / (1000 * 60 * 60 * 24));
                
                let icono = 'fas fa-calendar';
                let texto = `Cita con ${c.profesional_nombre} - ${c.fecha} ${c.hora.substring(0, 5)}`;
                
                if (diffDias <= 2 && diffDias >= 0) {
                    icono = 'fas fa-exclamation-circle';
                    texto = `⚠️ CITA PRÓXIMA: ${c.profesional_nombre} - ${c.fecha} ${c.hora.substring(0, 5)}`;
                } else if (diffDias < 0) {
                    icono = 'fas fa-clock';
                    texto = `⏰ CITA PASADA: ${c.profesional_nombre} - ${c.fecha} ${c.hora.substring(0, 5)}`;
                }
                
                li.innerHTML = `<i class="${icono}"></i> ${texto}`;
                recordatoriosUl.appendChild(li);
            });
        } else {
            recordatoriosUl.innerHTML = "<li>No hay citas pendientes.</li>";
        }
    } catch (error) {
        console.error("Error al cargar recordatorios:", error);
        recordatoriosUl.innerHTML = "<li>Error de conexión al cargar recordatorios.</li>";
    }
}

async function cargarCitas() {
    citasPendientesUl.innerHTML = "<li><i class='fas fa-spinner fa-spin'></i> Cargando citas pendientes...</li>";
    listaCitasUl.innerHTML = "<li><i class='fas fa-spinner fa-spin'></i> Cargando historial de citas...</li>"; 
    citasCompletadasUl.innerHTML = "<li><i class='fas fa-spinner fa-spin'></i> Cargando citas completadas...</li>";

    try {
        const response = await fetch('../CONTROLLER/get_citas_paciente.php');
        const result = await response.json();

        citasPendientesUl.innerHTML = "";
        citasCompletadasUl.innerHTML = "";
        listaCitasUl.innerHTML = "";

        if (result.status === 'success' && result.data && result.data.length > 0) {
            const citas = result.data;
            const now = new Date();
            let hayPendientes = false;
            let hayCompletadas = false;
            
            citas.forEach(c => {
                const citaDateTime = new Date(`${c.fecha}T${c.hora}`);
                const isCompleted = (c.estado === 'Completada' || c.estado === 'completada');
                const isConfirmed = (c.estado === 'Confirmada' || c.estado === 'confirmada');
                const isCancelled = (c.estado === 'Cancelada' || c.estado === 'cancelada');

                const li = document.createElement("li");
                li.className = "cita-item";
                
                if (isCompleted) li.classList.add("completed");
                if (isCancelled) li.classList.add("cancelled");
                if (isConfirmed) li.classList.add("confirmed");

                // Info con estado
                const infoDiv = document.createElement("div");
                infoDiv.className = "cita-info";
                
                let estadoBadge = '';
                if (isCompleted) estadoBadge = '<span class="estado-badge completada">Completada</span>';
                else if (isConfirmed) estadoBadge = '<span class="estado-badge confirmada">Confirmada</span>';
                else if (isCancelled) estadoBadge = '<span class="estado-badge cancelada">Cancelada</span>';
                else estadoBadge = '<span class="estado-badge solicitada">Solicitada</span>';

                infoDiv.innerHTML = `
                    ${estadoBadge}
                    <strong>${c.profesional_nombre || 'Especialista'} ${c.profesional_apellido || ''}</strong> (${c.especialidad || 'No Asignada'})<br>
                    ${c.fecha} a las ${c.hora ? c.hora.substring(0, 5) : '00:00'}
                `;
                li.appendChild(infoDiv);

                // SOLO PARA CITAS PENDIENTES/CONFIRMADAS: Botón de Chat
                if (!isCompleted && !isCancelled) {
                    const chatButton = document.createElement("button");
                    chatButton.textContent = 'Abrir Chat';
                    chatButton.className = "chat-btn-cita";
                    
                    const diffMinutes = (citaDateTime - now) / (1000 * 60);
                    // Habilitar 15 minutos antes
                    if (diffMinutes <= 15 && diffMinutes >= -60) { 
                        chatButton.disabled = false;
                        chatButton.onclick = () => {
                            window.open(`Iyasu8.php?profesional_id=${c.id_profesional}`, '_blank'); 
                        };
                    } else {
                        chatButton.disabled = true;
                        chatButton.textContent = 'En espera';
                    }
                    li.appendChild(chatButton);
                    citasPendientesUl.appendChild(li); 
                    hayPendientes = true;
                }
                
                // PARA CITAS COMPLETADAS: Sin botón
                if (isCompleted) {
                    citasCompletadasUl.appendChild(li.cloneNode(true)); 
                    listaCitasUl.appendChild(li); 
                    hayCompletadas = true;
                }
                
                // PARA CITAS CANCELADAS: Sin botón
                if (isCancelled) {
                    listaCitasUl.appendChild(li); 
                }
            });

            if (!hayPendientes) citasPendientesUl.innerHTML = "<li>No hay citas pendientes.</li>";
            if (!hayCompletadas) citasCompletadasUl.innerHTML = "<li>No hay citas completadas.</li>";
            if (!hayPendientes && !hayCompletadas) listaCitasUl.innerHTML = "<li>No hay citas registradas.</li>";

        } else {
            citasPendientesUl.innerHTML = "<li>No hay citas pendientes.</li>";
            citasCompletadasUl.innerHTML = "<li>No hay citas completadas.</li>";
            listaCitasUl.innerHTML = "<li>No hay citas registradas.</li>";
        }
    } catch (error) {
        console.error("Error al cargar citas:", error);
        citasPendientesUl.innerHTML = "<li>Error de conexión al cargar citas.</li>";
        citasCompletadasUl.innerHTML = "<li>Error de conexión al cargar citas.</li>";
        listaCitasUl.innerHTML = "<li>Error de conexión al cargar citas.</li>";
    }
}

// --- Funciones de Citas y Horarios (sin cambios, excepto la corrección en cargarHorasDisponiblesPorDia) ---

async function cargarHorasDisponiblesPorDia() {
    horaCitaSelect.innerHTML = '<option value="">Cargando horas...</option>';
    horaCitaSelect.disabled = true;
    btnBuscarEspecialistas.disabled = true;
    listaEspecialistasDisponibles.innerHTML = '<p id="mensajeEspecialistas">Selecciona fecha y hora para buscar disponibilidad.</p>';
    mensajeEspecialistas.style.display = 'block';
    tituloPaso2.style.display = 'none';
    
    const fecha = fechaCitaInput.value;

    if (!fecha) {
        horaCitaSelect.innerHTML = '<option value="">Seleccione una fecha</option>';
        return;
    }

    try {
        const response = await fetch('../CONTROLLER/get_horas_disponibles.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ fecha: fecha })
        });
        const result = await response.json();
        
        horaCitaSelect.innerHTML = '<option value="">Seleccione la hora</option>';

        if (result.status === 'success' && result.data && result.data.length > 0) {
            result.data.forEach(h => {
                const option = document.createElement("option");
                // CORRECCIÓN: 'h' ya es la hora (ej: "06:00"), no es necesario h.hora
                option.value = h;
                // CORRECCIÓN: Usar 'h' directamente para mostrar y verificar
                option.textContent = h ? h.substring(0, 5) : 'Hora No Especificada'; 
                horaCitaSelect.appendChild(option);
            });
            horaCitaSelect.disabled = false;
            // Solo habilitar el botón de búsqueda si se selecciona una hora
            horaCitaSelect.addEventListener('change', () => {
                btnBuscarEspecialistas.disabled = !horaCitaSelect.value;
            }, {once: true});
        } else {
            horaCitaSelect.innerHTML = '<option value="">No hay horas disponibles en esta fecha</option>';
        }
    } catch (error) {
        console.error("Error al cargar horas:", error);
        horaCitaSelect.innerHTML = '<option value="">Error de conexión</option>';
    }
}

// --------------------------------------------------------------------------------------

async function buscarEspecialistasDisponibles() {
    if (!profileComplete) {
        alert("¡Alerta! Debe completar y validar todos los datos de su perfil antes de solicitar una cita.");
        return;
    }

    listaEspecialistasDisponibles.innerHTML = '<p id="mensajeEspecialistas"><i class="fas fa-spinner fa-spin"></i> Buscando especialistas...</p>';
    mensajeEspecialistas.style.display = 'block';
    tituloPaso2.style.display = 'none';

    const fecha = fechaCitaInput.value;
    const hora = horaCitaSelect.value;

    if (!fecha || !hora) return;

    try {
        const response = await fetch('../CONTROLLER/get_especialistas_disponibles_por_hora.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ fecha: fecha, hora: hora })
        });
        const result = await response.json();

        listaEspecialistasDisponibles.innerHTML = '';
        tituloPaso2.style.display = 'block';

        if (result.status === 'success' && result.data && result.data.length > 0) {
            result.data.forEach(e => {
                const card = document.createElement("div");
                card.className = "especialista-card";
                
                // CORRECCIÓN: Usar la URL de la foto y el Cargo real.
                const fotoUrl = e.foto_perfil_url ? `../${e.foto_perfil_url}` : '../ASSETS/IMG/Foto predeterminada.png';

                card.innerHTML = `
                    <div class="especialista-foto">
                        <img src="${fotoUrl}" alt="Foto de ${e.nombres}">
                    </div>
                    <div class="especialista-info">
                        <h4>${e.nombres} ${e.apellidos}</h4>
                        <p><strong>Especialidad:</strong> ${e.especialidad}</p>
                        <p><strong>Cargo:</strong> ${e.cargo || 'Especialista sin cargo asignado.'}</p>
                    </div>
                    <button class="btn-seleccionar-profesional" data-profesional-id="${e.id_usuario}">
                        <i class="fas fa-check"></i> Seleccionar y Agendar
                    </button>
                `;
                listaEspecialistasDisponibles.appendChild(card);
            });
            // Añadir listener para el botón de seleccionar
            document.querySelectorAll('.btn-seleccionar-profesional').forEach(btn => {
                // Eliminar cualquier listener anterior antes de añadir el nuevo (para evitar duplicados)
                btn.removeEventListener('click', handleAgendarCita);
                btn.addEventListener('click', handleAgendarCita);
            });
        } else {
            listaEspecialistasDisponibles.innerHTML = '<p id="mensajeEspecialistas" style="color: var(--color-error); font-weight: bold;">No hay especialistas disponibles para la hora seleccionada.</p>';
        }
    } catch (error) {
        console.error("Error de red al buscar especialistas:", error);
        listaEspecialistasDisponibles.innerHTML = '<p id="mensajeEspecialistas" style="color: var(--color-error);">Error de conexión al buscar especialistas.</p>';
    }
}

// --------------------------------------------------------------------------------------

async function handleAgendarCita(event) {
    const especialistaId = event.target.getAttribute('data-profesional-id');
    const fecha = fechaCitaInput.value;
    const hora = horaCitaSelect.value;
    
    try {
        const response = await fetch('../CONTROLLER/solicitar_cita.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                // El backend debe obtener el paciente_id de $_SESSION['id_paciente']
                profesional_id: especialistaId,
                fecha: fecha,
                hora: hora
            })
        });
        const result = await response.json();

        if (result.status === 'success') {
            alert(result.message + " La cita ha sido agendada con éxito.");
            
            // Regresar a la pestaña de Mis Citas después de agendar
            document.querySelector('nav button[data-target="citas"]').click();
            
            // Limpiar formulario de solicitud de cita
            fechaCitaInput.value = "";
            horaCitaSelect.innerHTML = '<option value="">Seleccione una fecha</option>';
            horaCitaSelect.disabled = true;
            btnBuscarEspecialistas.disabled = true;
            listaEspecialistasDisponibles.innerHTML = '<p id="mensajeEspecialistas">Selecciona fecha y hora para buscar disponibilidad.</p>';
            
            // Recargar citas
            cargarCitas();

        } else {
            alert("Error al solicitar cita: " + result.message);
        }
    } catch (error) {
        console.error("Error al solicitar cita:", error);
        alert("Error de conexión al solicitar la cita.");
    }
}

// --- Lógica de Cambio de Pestañas ---

function setupTabSwitching() {
    const tabButtons = document.querySelectorAll("nav .tab-btn");
    const contentSections = document.querySelectorAll("main .content-section");

    tabButtons.forEach(button => {
        button.addEventListener("click", (event) => {
            const targetId = event.currentTarget.getAttribute("data-target");
            
            // Validación de perfil para la pestaña "Solicitar Cita"
            if (targetId === 'solicitarCita' && !profileComplete) {
                alert("¡Alerta! Debe completar y validar todos los campos obligatorios de su perfil antes de solicitar una cita.");
                // Forzar el regreso a la pestaña de Perfil
                document.querySelector('nav button[data-target="perfil-agenda"]').click();
                return;
            }
            
            // Si la pestaña está deshabilitada (por el CSS .disabled-tab), no hacer nada
            if (event.currentTarget.classList.contains('disabled-tab') && targetId !== 'perfil-agenda') {
                 return;
            }

            // Quitar 'active' de todos los botones y secciones
            tabButtons.forEach(btn => btn.classList.remove("active"));
            contentSections.forEach(section => section.classList.remove("active"));

            // Añadir 'active' al botón clicado y a la sección de destino
            event.currentTarget.classList.add("active");

            const targetSection = document.getElementById(targetId);
            if (targetSection) {
                targetSection.classList.add("active");
                
                // Lógica específica para recargar datos cuando se cambia de pestaña
                if (targetId === 'perfil-agenda') {
                    cargarDatosPaciente();
                    cargarRecordatorios();
                    cargarCitas();
                } else if (targetId === 'citas') {
                    cargarCitas();
                } 
                // No hay lógica de carga para Muro por ahora, pero se puede añadir si es necesario.
            }
        });
    });
}

// --- Event Listeners ---

// Perfil y Validación
formPerfil.addEventListener("submit", async (e) => {
    e.preventDefault();
    
    // Nueva validación robusta antes de enviar
    if (!validateProfileComplete()) {
        alert("Por favor, complete todos los campos obligatorios y asegúrese de que la información es válida (longitud, formato, edad mínima de 13 años).");
        return;
    }
    
    const formData = new FormData(formPerfil);
    const data = Object.fromEntries(formData.entries());
    
    // El campo de correo electrónico se maneja con el listener de 'change'
    // Si ha cambiado, el valor en el input ya debería estar restaurado al original si la verificación está pendiente.
    // Solo enviamos si el email no ha cambiado. El backend debe verificar si el email es el original.

    const inputEmailValue = data.correo_electronico; // Guardamos el valor
    
    // Eliminar los campos de solo lectura y el campo 'correo_electronico' del form
    delete data.tipo_documento;
    delete data.documento;
    delete data.nickname;
    delete data.correo_electronico; // Se elimina porque el backend espera 'email'

    if (inputEmailValue && inputEmailValue !== originalEmail) {
        // Si el email ha cambiado, la acción de guardar el perfil DEBE SER CANCELADA.
        alert("El campo de correo electrónico ha sido modificado. Debe verificar la nueva dirección antes de guardar otros cambios. \n\nPor favor, complete la verificación en el correo enviado a: " + inputEmailValue + ".");
        return; 
    }
    
    // 🚨 CORRECCIÓN CLAVE: Mapeo para el backend (update_perfil_paciente.php)
    // El backend espera la clave 'email'. Re-agregamos el valor del correo.
    if (inputEmailValue) {
        data.email = inputEmailValue; // Usamos la clave 'email' esperada por el backend
    }
    
    // Los campos de solo lectura se eliminan después de la lógica de email (mantenemos el flujo original)
    // Ya fueron eliminados arriba junto a correo_electronico para simplificar el objeto 'data'
    // delete data.tipo_documento; // Ya fue eliminado
    // delete data.documento; // Ya fue eliminado
    // delete data.nickname; // Ya fue eliminado

    try {
        const response = await fetch('../CONTROLLER/update_perfil_paciente.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();

        if (result.status === 'success') {
            alert(result.message + " ¡Perfil guardado con éxito!");
            // Recarga los datos inmediatamente después de guardar para ver los cambios
            cargarDatosPaciente(); 
        } else {
            alert("Error al guardar cambios: " + result.message);
        }
    } catch (error) {
        console.error("Error al guardar perfil:", error);
        alert("Error de conexión al guardar el perfil.");
    }
});

// Listener para la VERIFICACIÓN de cambio de correo electrónico
emailPacienteInput.addEventListener('change', () => {
    const newEmail = emailPacienteInput.value.trim();
    if (newEmail && newEmail !== originalEmail) {
        if (emailPacienteInput.checkValidity()) {
            handleEmailChangeRequest(newEmail);
        } else {
            alert("El nuevo correo electrónico ingresado no es válido.");
            // emailPacienteInput.value = originalEmail; // No se restaura, se deja el campo inválido para que el usuario corrija.
        }
    }
    // Llama a validateProfileComplete() para actualizar el estado del botón de Guardar/pestaña
    validateProfileComplete(); 
});


// Listener para calcular edad y validar al cambiar la fecha de nacimiento
fechaNacimientoPacienteInput.addEventListener('change', () => {
    edadPacienteInput.value = calculateAge(fechaNacimientoPacienteInput.value);
    validateProfileComplete();
});

// Listener para validar el perfil inmediatamente al cambiar cualquier campo requerido
formPerfil.querySelectorAll('[required]').forEach(input => {
    input.addEventListener('input', validateProfileComplete);
    input.addEventListener('change', validateProfileComplete); // Para selects y fechas
});


// Solicitud de Cita (sin cambios)
fechaCitaInput.addEventListener('change', cargarHorasDisponiblesPorDia);
horaCitaSelect.addEventListener('change', () => {
    btnBuscarEspecialistas.disabled = !horaCitaSelect.value;
    listaEspecialistasDisponibles.innerHTML = '<p id="mensajeEspecialistas">Presiona "Buscar Especialistas" para continuar.</p>';
    tituloPaso2.style.display = 'none';
});

btnBuscarEspecialistas.addEventListener('click', buscarEspecialistasDisponibles);


// --- Lógica de Cambio de Contraseña (AHORA ROBUSTA) ---

formCambiarContrasena.addEventListener("submit", async (e) => {
    e.preventDefault();
    mensajeCambioContrasena.textContent = "";
    
    const currentPassword = currentPasswordInput.value;
    const newPassword = newPasswordInput.value;
    const confirmNewPassword = confirmNewPasswordInput.value;

    if (newPassword.length < 8) {
        mensajeCambioContrasena.textContent = "⚠️ La nueva contraseña debe tener al menos 8 caracteres.";
        return;
    }
    
    // REGLA DE ROBUSTEZ: 1 mayúscula, 1 minúscula, 1 número, 1 símbolo.
    if (!PATTERN_PASSWORD_ROBUST.test(newPassword)) {
        mensajeCambioContrasena.textContent = "⚠️ La nueva contraseña no es lo suficientemente robusta. Debe incluir: min. 8 caracteres, 1 mayúscula, 1 minúscula, 1 número y 1 carácter especial.";
        return;
    }

    if (newPassword !== confirmNewPassword) {
        mensajeCambioContrasena.textContent = "⚠️ Las nuevas contraseñas no coinciden.";
        return;
    }

    if (currentPassword === newPassword) {
        mensajeCambioContrasena.textContent = "⚠️ La nueva contraseña no puede ser igual a la actual.";
        return;
    }

    try {
        // Endpoint que verifica la contraseña actual y actualiza
        const response = await fetch('../CONTROLLER/change_password.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                current_password: currentPassword, 
                new_password: newPassword 
            }) // El backend debe usar $_SESSION['id_paciente']
        });
        const result = await response.json();

        if (result.status === 'success') {
            mensajeCambioContrasena.textContent = "✅ Contraseña cambiada con éxito.";
            mensajeCambioContrasena.style.color = "var(--color-success, green)";
            // Limpiar los campos
            currentPasswordInput.value = '';
            newPasswordInput.value = '';
            confirmNewPasswordInput.value = '';
        } else {
            mensajeCambioContrasena.textContent = "❌ Error: " + result.message;
            mensajeCambioContrasena.style.color = "var(--color-error, red)";
        }
    } catch (error) {
        console.error("Error al cambiar contraseña:", error);
        mensajeCambioContrasena.textContent = "❌ Error de conexión al intentar cambiar la contraseña.";
        mensajeCambioContrasena.style.color = "var(--color-error, red)";
    }
});


// --- Lógica de Olvidaste Contraseña (Recuperación) - CORREGIDA A SUBMIT DE FORMULARIO (sin cambios) ---

if (btnOlvideContrasena) {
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


// --- Inhabilitar cuenta (CORREGIDO PARA ENVIAR TIPO DE USUARIO SI FUERA NECESARIO) ---
if (inhabilitarCuentaBtn) {
    inhabilitarCuentaBtn.addEventListener("click", async () => {
        if (confirm("¿Estás seguro de que deseas inhabilitar tu cuenta? Esta acción es reversible contactando a soporte.")) {
            
            // 🚨 CORRECCIÓN LÓGICA DE INHABILITACIÓN:
            // Es vital que el endpoint 'inhabilitar_cuenta.php' use $_SESSION['id_paciente']
            // y realice la inhabilitación solo sobre la tabla o registro del paciente.
            
            try {
                // No enviamos datos en el cuerpo, el backend debe confiar en la sesión.
                const response = await fetch('../CONTROLLER/inhabilitar_cuenta.php', {
                    method: 'POST',
                    // Si el backend lo necesita: headers: { 'Content-Type': 'application/json' },
                    // body: JSON.stringify({ user_type: 'paciente' }) 
                    // Pero la práctica más segura es usar SOLO el ID de sesión.
                });
                const result = await response.json();

                if (result.status === 'success') {
                    alert(result.message);
                    // Redirigir al logout/login
                    window.location.href = 'Iyasu6.php'; 
                } else {
                    alert("Error al inhabilitar cuenta: " + result.message);
                }
            } catch (error) {
                console.error("Error al inhabilitar cuenta:", error);
                alert("Error de conexión al inhabilitar la cuenta.");
            }
        }
    });
}


// --- Función mejorada para mostrar/ocultar contraseña ---
function setupPasswordToggle() {
    // Usar delegación de eventos para elementos dinámicos
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('toggle-password')) {
            const targetId = e.target.getAttribute('data-target');
            const passwordInput = document.getElementById(targetId);
            
            if (passwordInput) {
                // Toggle del tipo de input
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                // Toggle del icono
                e.target.classList.toggle('fa-eye');
                e.target.classList.toggle('fa-eye-slash');
            }
        }
    });
}

// También agregar esta función para inicializar los que ya existen
function initializeExistingPasswordToggles() {
    const togglePasswordIcons = document.querySelectorAll('.toggle-password');
    
    togglePasswordIcons.forEach(icon => {
        icon.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const passwordInput = document.getElementById(targetId);
            
            if (passwordInput) {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            }
        });
    });
}


// --- Inicialización ---
document.addEventListener("DOMContentLoaded", () => {
    setupTabSwitching();
    
    // Carga inicial para la pestaña predeterminada: Perfil y Agenda
    cargarDatosPaciente(); 
    cargarRecordatorios();
    cargarCitas();
    
    // Configuración para mostrar/ocultar contraseña - AMBOS MÉTODOS
    setupPasswordToggle(); // Delegación de eventos
    initializeExistingPasswordToggles(); // Inicialización directa
    
    // Set today's date minimum for date input
    const today = new Date().toISOString().split('T')[0];
    fechaCitaInput.min = today;
    
    // Configurar la fecha máxima de nacimiento (mínimo 13 años)
    const maxDate = new Date();
    maxDate.setFullYear(maxDate.getFullYear() - MIN_AGE);
    fechaNacimientoPacienteInput.max = maxDate.toISOString().split('T')[0];
    
    // Gestionar alertas del muro
    gestionarAlertasMuro();
});

// =================================================================================
// --- FUNCIONES ESPECÍFICAS PARA MURO DE PUBLICACIONES ---
// =================================================================================

/**
 * Realiza validaciones estrictas en el formulario de nueva publicación
 * antes de enviarlo al servidor.
 * @param {Event} event - El evento de envío del formulario.
 * @returns {boolean} - true si la validación es exitosa, false en caso contrario.
 */
function validarPublicacion(event) {
    // Obtener los valores de los campos
    const encabezado = document.getElementById('encabezado').value.trim();
    const mensaje = document.getElementById('mensaje').value.trim();
    const errorDiv = document.getElementById('validacionMuroError');
    const MAX_LENGTH_MENSAJE = 1000; // Define un límite máximo para el mensaje
    const MAX_LENGTH_ENCABEZADO = 255; // Define un límite máximo para el encabezado

    // Limpiar errores anteriores
    errorDiv.style.display = 'none';
    errorDiv.textContent = '';

    // 1. Validación de Mensaje (Requerido y Longitud)
    if (mensaje === "") {
        errorDiv.textContent = 'El campo Mensaje no puede estar vacío.';
        errorDiv.style.display = 'block';
        event.preventDefault(); // Detiene el envío
        return false;
    }

    if (mensaje.length > MAX_LENGTH_MENSAJE) {
        errorDiv.textContent = `El mensaje excede el límite de ${MAX_LENGTH_MENSAJE} caracteres.`;
        errorDiv.style.display = 'block';
        event.preventDefault(); // Detiene el envío
        return false;
    }

    // 2. Validación de Encabezado (Longitud)
    if (encabezado.length > MAX_LENGTH_ENCABEZADO) {
        errorDiv.textContent = `El Encabezado excede el límite de ${MAX_LENGTH_ENCABEZADO} caracteres.`;
        errorDiv.style.display = 'block';
        event.preventDefault(); // Detiene el envío
        return false;
    }

    // Si todo es correcto, permite el envío
    return true;
}

/**
 * Revisa los parámetros de la URL al cargar la página y muestra alertas
 * de SweetAlert2 si encuentra una notificación de éxito o error.
 */
function gestionarAlertasMuro() {
    const urlParams = new URLSearchParams(window.location.search);
    const success = urlParams.get('success');
    const error = urlParams.get('error');

    // --- Manejo de Éxito ---
    if (success === 'publicacion_pendiente') {
        // Alerta específica de éxito para paciente (publicación en espera)
        Swal.fire({
            icon: 'success',
            title: '¡Publicación enviada! 🥳',
            text: 'Tu publicación ha sido enviada exitosamente. Entra en estado de espera y será revisada por un especialista antes de ser activada en el muro.',
            confirmButtonColor: 'var(--color-dark-blue-button)'
        });
    }

    // --- Manejo de Errores ---
    // Error si el mensaje estaba vacío (validación backend)
    if (error === 'mensaje_vacio') {
        Swal.fire({
            icon: 'error',
            title: 'Mensaje Requerido',
            text: 'El mensaje de la publicación no puede estar vacío.',
            confirmButtonColor: 'var(--color-accent-pink)'
        });
    }
    // Error si hubo un problema de base de datos
    if (error === 'error_bd' || error === 'error_preparar_consulta') {
        Swal.fire({
            icon: 'error',
            title: 'Error Interno',
            text: 'Hubo un error al intentar registrar tu publicación. Por favor, inténtalo de nuevo.',
            confirmButtonColor: 'var(--color-accent-pink)'
        });
    }
}

// =================================================================================
// --- INTEGRACIÓN EN LA FUNCIÓN PRINCIPAL (DOMContentLoaded) ---
// =================================================================================

// Asegúrate de agregar la llamada a gestionarAlertasMuro
document.addEventListener("DOMContentLoaded", () => {
    // ... (otras funciones que ya tienes)

    setupTabSwitching();
    
    // Carga inicial para la pestaña predeterminada: Perfil y Agenda
    cargarDatosPaciente(); 
    cargarRecordatorios();
    cargarCitas();
    
    // Configuración para mostrar/ocultar contraseña
    setupPasswordToggle(); 
    
    // Set today's date minimum for date input
    const today = new Date().toISOString().split('T')[0];
    fechaCitaInput.min = today;
    
    // Configurar la fecha máxima de nacimiento (mínimo 13 años)
    const maxDate = new Date();
    maxDate.setFullYear(maxDate.getFullYear() - 13);
    fechaNacimientoPacienteInput.max = maxDate.toISOString().split('T')[0];
    
    // LLAMADA IMPORTANTE: Gestiona la alerta de éxito después del envío
    gestionarAlertasMuro(); // <-- AGREGA ESTA LÍNEA
});

// --- NUEVA FUNCIÓN: Cargar Recomendaciones ---
async function cargarRecomendaciones() {
    const recomendacionesContainer = document.getElementById('recomendaciones');
    if (!recomendacionesContainer) return;
    
    recomendacionesContainer.innerHTML = '<p><i class="fas fa-spinner fa-spin"></i> Cargando recomendaciones...</p>';
    
    try {
        const response = await fetch('../CONTROLLER/get_recomendaciones_paciente.php');
        const result = await response.json();

        if (result.status === 'success' && result.data && result.data.length > 0) {
            recomendacionesContainer.innerHTML = '';
            
            result.data.forEach(rec => {
                const card = document.createElement("div");
                card.className = "recomendacion-card";
                
                // Formatear fecha
                const fecha = new Date(rec.fecha_creacion);
                const fechaFormateada = fecha.toLocaleDateString('es-ES', {
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
                
                // Limitar longitud del texto y agregar "Leer más"
                let textoRecomendacion = rec.recomendaciones;
                let esTextoCompleto = false;
                
                if (textoRecomendacion.length > 200) {
                    textoRecomendacion = textoRecomendacion.substring(0, 200) + '...';
                } else {
                    esTextoCompleto = true;
                }
                
                card.innerHTML = `
                    <div class="recomendacion-header">
                        <div class="recomendacion-profesional">
                            <strong>${rec.profesional_nombre} ${rec.profesional_apellido}</strong>
                            <span class="especialidad">${rec.especialidad}</span>
                        </div>
                        <div class="recomendacion-fecha">
                            <i class="far fa-calendar"></i> ${fechaFormateada}
                        </div>
                    </div>
                    <div class="recomendacion-content">
                        <p class="recomendacion-texto">${textoRecomendacion}</p>
                        ${!esTextoCompleto ? '<button class="btn-leer-mas" onclick="toggleRecomendacion(this)">Leer más</button>' : ''}
                    </div>
                    <div class="recomendacion-footer">
                        <small>Cita del ${rec.fecha_cita} a las ${rec.hora_cita.substring(0, 5)}</small>
                    </div>
                `;
                
                // Guardar el texto completo como atributo
                card.querySelector('.recomendacion-texto').setAttribute('data-texto-completo', rec.recomendaciones);
                
                recomendacionesContainer.appendChild(card);
            });
        } else {
            recomendacionesContainer.innerHTML = `
                <div class="sin-recomendaciones">
                    <i class="fas fa-clipboard-list"></i>
                    <p>No hay recomendaciones disponibles todavía.</p>
                    <small>Las recomendaciones aparecerán aquí después de que completes una cita con un profesional.</small>
                </div>
            `;
        }
    } catch (error) {
        console.error("Error al cargar recomendaciones:", error);
        recomendacionesContainer.innerHTML = '<p>Error al cargar las recomendaciones.</p>';
    }
}

// Función para expandir/contraer recomendaciones
function toggleRecomendacion(button) {
    const contenido = button.previousElementSibling;
    const textoCompleto = contenido.getAttribute('data-texto-completo');
    
    if (button.textContent === 'Leer más') {
        contenido.textContent = textoCompleto;
        button.textContent = 'Leer menos';
    } else {
        contenido.textContent = textoCompleto.substring(0, 200) + '...';
        button.textContent = 'Leer más';
    }
}

// Función para mostrar recomendaciones de una cita específica
async function mostrarRecomendacionesCita(idCita, profesionalNombre) {
    try {
        const response = await fetch('../CONTROLLER/get_recomendaciones_paciente.php');
        const result = await response.json();
        
        if (result.status === 'success' && result.data) {
            const recomendacionCita = result.data.find(rec => rec.id_cita === idCita);
            
            if (recomendacionCita) {
                Swal.fire({
                    title: `Recomendaciones - ${profesionalNombre}`,
                    html: `
                        <div style="text-align: left; max-height: 400px; overflow-y: auto;">
                            <p><strong>Fecha de la cita:</strong> ${recomendacionCita.fecha_cita}</p>
                            <p><strong>Recomendaciones:</strong></p>
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 10px;">
                                ${recomendacionCita.recomendaciones.replace(/\n/g, '<br>')}
                            </div>
                        </div>
                    `,
                    confirmButtonText: 'Cerrar',
                    width: '600px'
                });
            } else {
                Swal.fire({
                    icon: 'info',
                    title: 'Sin recomendaciones',
                    text: `No hay recomendaciones registradas para esta cita con ${profesionalNombre}.`,
                    confirmButtonText: 'Entendido'
                });
            }
        }
    } catch (error) {
        console.error("Error al cargar recomendaciones:", error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'No se pudieron cargar las recomendaciones.',
            confirmButtonText: 'Cerrar'
        });
    }
}