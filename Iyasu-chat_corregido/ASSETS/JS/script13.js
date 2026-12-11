// ---------------------- PESTAÑAS ----------------------
const tabs = {
    users: document.getElementById("tab-users"),
    patients: document.getElementById("tab-patients"),
    admins: document.getElementById("tab-admins"),
    specialists: document.getElementById("tab-specialists"),
    reports: document.getElementById("tab-reports"),
    myProfile: document.getElementById("tab-my-profile"), // NUEVA
};

const sections = {
    users: document.getElementById("section-users"),
    patients: document.getElementById("section-patients"),
    admins: document.getElementById("section-admins"),
    specialists: document.getElementById("section-specialists"),
    reports: document.getElementById("section-reports"),
    myProfile: document.getElementById("section-my-profile"), // NUEVA
};
/**
 * Oculta todas las secciones de contenido y desactiva todas las pestañas,
 * luego muestra la sección especificada y activa su pestaña.
 * @param {string} name El nombre de la sección a mostrar (ej. 'users', 'patients').
 */
function showSection(name) {
    // Ocultar todas las secciones
    for (const sec in sections) {
        sections[sec].classList.add("hidden");
    }
    // Desactivar todas las pestañas
    for (const tab in tabs) {
        tabs[tab].classList.remove("active");
    }

    // Mostrar la sección seleccionada y activar su pestaña
    sections[name].classList.remove("hidden");
    tabs[name].classList.add("active");

    // Ocultar todos los formularios de edición al cambiar de sección
    document.getElementById("editUserForm").classList.add("hidden");
    document.getElementById("editPatientForm").classList.add("hidden");
    document.getElementById("editAdminForm").classList.add("hidden");
    document.getElementById("editSpecialistForm").classList.add("hidden");

    // Cargar datos para la sección seleccionada (si aplica)
    switch (name) {
        case 'users':
            cargarUsuarios();
            // Asegurarse de que el formulario dinámico para NUEVO USUARIO esté en el estado correcto
            handleRoleSelection();
            break;
        case 'patients':
            cargarPacientes();
            break;
        case 'admins':
            cargarAdministradores();
            break;
        case 'specialists':
            cargarEspecialistas();
            break;
        case 'reports':
            cargarReportes();
            break;
        case 'myProfile':
            setupMyProfileSection();
            break;
    }
}

// ---------------------- EVENTOS DE PESTAÑAS ----------------------
// Añadir listeners de click a cada pestaña para mostrar la sección correspondiente
for (const tabName in tabs) {
    tabs[tabName].addEventListener("click", () => showSection(tabName));
}

// ---------------------- FUNCIONES DE VALIDACIÓN GENERALES ----------------------

/**
 * Valida si una cadena es un correo electrónico válido.
 * @param {string} email El correo electrónico a validar.
 * @returns {boolean} True si es válido, false en caso contrario.
 */
function isValidEmail(email) {
    // Regex para validación de email: más permisiva para nombres de dominio, pero requiere @ y al menos un punto después.
    const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    if (!emailRegex.test(email)) {
        alert("Por favor, introduce un formato de correo electrónico válido (ej. usuario@dominio.com).");
        return false;
    }
    return true;
}

/**
 * Valida la fortaleza de una contraseña.
 * Requiere al menos 8 caracteres, una mayúscula, una minúscula y un número.
 * @param {string} password La contraseña a validar.
 * @returns {boolean} True si es válida, false en caso contrario.
 */
function isValidPassword(password) {
    if (password.length < 8) {
        alert("La contraseña debe tener al menos 8 caracteres.");
        return false;
    }
    if (!/[A-Z]/.test(password)) {
        alert("La contraseña debe contener al menos una letra mayúscula.");
        return false;
    }
    if (!/[a-z]/.test(password)) {
        alert("La contraseña debe contener al menos una letra minúscula.");
        return false;
    }
    if (!/[0-9]/.test(password)) {
        alert("La contraseña debe contener al menos un número.");
        return false;
    }
    return true;
}

/**
 * Valida un nombre o nickname.
 * Requiere al menos 3 caracteres y solo permite letras, espacios, guiones y apóstrofes.
 * @param {string} name El nombre o nickname a validar.
 * @returns {boolean} True si es válido, false en caso contrario.
 */
function isValidName(name) {
    const trimmedName = name.trim();
    if (trimmedName.length < 3) {
        alert("El nombre/nickname debe tener al menos 3 caracteres.");
        return false;
    }
    const nameRegex = /^[a-zA-ZñÑáéíóúÁÉÍÓÚ\s'-]+$/;
    if (!nameRegex.test(trimmedName)) {
        alert("El nombre/nickname solo puede contener letras, espacios, guiones y apóstrofes.");
        return false;
    }
    return true;
}

/**
 * Valida un número de documento según su tipo y longitud.
 * @param {string} typeDoc El tipo de documento (CC, TI, CE, PA, RC, PEP, Otro).
 * @param {string} docNum El número de documento.
 * @returns {boolean} True si es válido, false en caso contrario.
 */
function isValidDocumentNumber(typeDoc, docNum) {
    const trimmedDocNum = String(docNum).trim(); // Asegurarse de que sea string

    if (!/^[0-9]+$/.test(trimmedDocNum)) {
        alert("El número de documento solo debe contener dígitos.");
        return false;
    }

    switch (typeDoc) {
        case 'CC':
            if (trimmedDocNum.length !== 10) {
                alert("El número de Cédula de Ciudadanía debe tener 10 dígitos.");
                return false;
            }
            break;
        case 'TI':
            if (trimmedDocNum.length < 7 || trimmedDocNum.length > 11) { // Rango común para TI
                alert("El número de Tarjeta de Identidad debe tener entre 7 y 11 dígitos.");
                return false;
            }
            break;
        case 'CE':
            if (trimmedDocNum.length < 6 || trimmedDocNum.length > 15) { // Rango común para CE
                alert("La Cédula de Extranjería debe tener entre 6 y 15 dígitos.");
                return false;
            }
            break;
        case 'PA': // Pasaporte
            if (trimmedDocNum.length < 6 || trimmedDocNum.length > 15) { // Rango común para Pasaporte
                alert("El Pasaporte debe tener entre 6 y 15 dígitos.");
                return false;
            }
            break;
        case 'RC': // Registro Civil
            if (trimmedDocNum.length < 5 || trimmedDocNum.length > 15) {
                alert("El Registro Civil debe tener entre 5 y 15 dígitos.");
                return false;
            }
            break;
        case 'PEP': // Permiso Especial de Permanencia
            if (trimmedDocNum.length !== 15) {
                alert("El PEP debe tener 15 dígitos.");
                return false;
            }
            break;
        case 'Otro': // Para otros tipos, se puede definir un rango más amplio o flexible
            if (trimmedDocNum.length < 5 || trimmedDocNum.length > 20) {
                alert("El número de documento 'Otro' debe tener entre 5 y 20 dígitos.");
                return false;
            }
            break;
        default:
            alert("Por favor, selecciona un tipo de documento válido.");
            return false;
    }
    return true;
}

// ---------------------- FUNCIONES GLOBALES PARA MODALES ----------------------
/**
 * Abre un modal específico añadiendo la clase 'mostrar-modal'.
 * @param {string} modalId El ID del contenedor principal del modal (ej. 'editUserModal').
 */
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('mostrar-modal');
    }
}

/**
 * Cierra un modal específico eliminando la clase 'mostrar-modal'.
 * @param {string} modalId El ID del contenedor principal del modal.
 */
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('mostrar-modal');
    }
}


// ---------------------- USUARIOS ----------------------
function cargarUsuarios() {
    fetch('../CONTROLLER/get_usuarios.php')
        .then(res => res.json())
        .then(data => {
            if (data.status !== 'success') throw new Error(data.message);
            const tabla = document.getElementById('usersTableBody');
            tabla.innerHTML = ''; // Limpiar filas existentes

            data.data.forEach(usuario => {
                const textoBoton = usuario.estado === 'activo' ? 'Inhabilitar' : 'Activar';
                // Determinar la clase adicional para el botón de alternar estado
                const toggleClass = usuario.estado === 'inhabilitado' ? 'btn-activate' : '';

                const fila = document.createElement('tr');
                fila.innerHTML = `
                    <td>${usuario.nickname || 'N/A'}</td>
                    <td>${usuario.correo_electronico || 'N/A'}</td>
                    <td>${usuario.rol || 'N/A'}</td>
                    <td>${usuario.estado || 'N/A'}</td>
                    <td>
                        <button class="btn-edit" data-id="${usuario.id_usuario}">Editar</button>
                        <button class="btn-toggle ${toggleClass}" data-id="${usuario.id_usuario}" data-estado="${usuario.estado}">
                            ${textoBoton}
                        </button>
                    </td>
                `;
                tabla.appendChild(fila);
            });

            agregarEventosUsuarios();
        })
        .catch(err => alert('Error al cargar usuarios: ' + err.message));
}

function agregarEventosUsuarios() {
    document.querySelectorAll('.btn-edit').forEach(b => {
        b.onclick = () => mostrarFormularioEditarUsuario(b.dataset.id);
    });

    document.querySelectorAll('.btn-toggle').forEach(b => {
        b.onclick = () => {
            const id = b.dataset.id;
            fetch('../CONTROLLER/toggle_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id,
                        tipo: 'usuario'
                    })
                })
                .then(r => r.json())
                .then(res => {
                    alert(res.message);
                    cargarUsuarios(); // Recargar la tabla después de cambiar el estado
                })
                .catch(() => alert('Error al cambiar estado del usuario'));
        };
    });
}

function mostrarFormularioEditarUsuario(id) {
    fetch('../CONTROLLER/get_usuario_details.php?id=' + id) // Nuevo controlador para obtener detalles de un solo usuario
        .then(res => res.json())
        .then(data => {
            if (data.status !== 'success') throw new Error(data.message);
            const usuario = data.data; // Aquí esperamos directamente el objeto de usuario

            document.getElementById("editUserId").value = usuario.id_usuario;
            document.getElementById("editUserName").value = usuario.nickname;
            document.getElementById("editUserEmail").value = usuario.correo_electronico;
            document.getElementById("editUserRole").value = usuario.rol;
            document.getElementById("editUserStatus").value = usuario.estado;

            document.getElementById("editUserForm").classList.remove("hidden");
        })
        .catch(err => alert("Error al cargar datos del usuario para edición: " + err.message));
}

// --- Funciones de Utilidad (Añadir o asegurar que existan) ---

// Función para calcular la edad a partir de una fecha de nacimiento
function calculateAge(dobString) {
    if (!dobString || dobString === '0000-00-00') {
        return ''; // Retorna vacío si no hay fecha o es la fecha nula de la DB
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

// ---------------------- PACIENTES ----------------------
function cargarPacientes() {
    fetch('../CONTROLLER/get_pacientes.php')
        .then(res => res.json())
        .then(data => {
            if (data.status !== 'success') throw new Error(data.message);
            const tabla = document.getElementById('patientsTableBody');
            tabla.innerHTML = '';

            data.data.forEach(p => {
                const fila = document.createElement('tr');
                const toggleClass = p.estado === 'activo' ? '' : 'btn-activate';

                fila.innerHTML = `
                    <td>${p.nombres || 'N/A'}</td>
                    <td>${p.correo_electronico || 'N/A'}</td>
                    <td>${p.tipo_documento || 'N/A'}: ${p.documento || 'N/A'}</td>
                    <td>${p.estado || 'N/A'}</td>
                    <td>
                        <button class="btn-edit-paciente" data-id="${p.id_usuario}">Editar</button>
                        <button class="btn-toggle-paciente ${toggleClass}" data-id="${p.id_usuario}">
                            ${p.estado === 'activo' ? 'Inhabilitar' : 'Activar'}
                        </button>
                    </td>
                `;
                tabla.appendChild(fila);
            });

            agregarEventosPacientes();
        })
        .catch(err => alert('Error al cargar pacientes: ' + err.message));
}

function agregarEventosPacientes() {
    document.querySelectorAll('.btn-edit-paciente').forEach(b => {
        b.onclick = () => mostrarFormularioEditarPaciente(b.dataset.id);
    });

    document.querySelectorAll('.btn-toggle-paciente').forEach(b => {
        b.onclick = () => {
            const id = b.dataset.id;
            fetch('../CONTROLLER/toggle_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id,
                        tipo: 'paciente'
                    })
                })
                .then(r => r.json())
                .then(res => {
                    alert(res.message);
                    cargarPacientes();
                })
                .catch(() => alert('Error al cambiar estado del paciente'));
        };
    });
}

function mostrarFormularioEditarPaciente(id) {
    fetch('../CONTROLLER/get_paciente_details.php?id=' + id) // Nuevo controlador para obtener detalles de un solo paciente
        .then(res => res.json())
        .then(data => {
            if (data.status !== 'success') throw new Error(data.message);
            const paciente = data.data;

            // Rellenar campos comunes
            document.getElementById("editPatientId").value = paciente.id_usuario;
            document.getElementById("editPatientNickname").value = paciente.nickname;
            document.getElementById("editPatientEmail").value = paciente.correo_electronico;
            document.getElementById("editPatientTipoDoc").value = paciente.tipo_documento;
            document.getElementById("editPatientDocNum").value = paciente.documento;
            document.getElementById("editPatientStatus").value = paciente.estado;

            // Rellenar campos específicos del paciente
            document.getElementById("editPacienteNombres").value = paciente.nombres || '';
            document.getElementById("editPacienteApellidos").value = paciente.apellidos || '';

            // Fecha de Nacimiento y Edad calculada
            // Si la fecha es '0000-00-00', se muestra vacío en el input
            document.getElementById("editPacienteFechaNacimiento").value = (paciente.fecha_nacimiento === '0000-00-00' || !paciente.fecha_nacimiento) ? '' : paciente.fecha_nacimiento;
            // Calcular y mostrar edad (campo deshabilitado/solo lectura)
            document.getElementById("editPacienteEdad").value = calculateAge(paciente.fecha_nacimiento);

            // Asegurarse de que el input de edad esté deshabilitado/solo lectura
            document.getElementById("editPacienteEdad").readOnly = true; // o .disabled = true;

            // Teléfono
            document.getElementById("editPacienteTelefono").value = paciente.telefono || '';

            // Curso (ahora un select)
            document.getElementById("editPacienteCurso").value = paciente.curso || ''; // Asigna el valor del curso o cadena vacía

            // Jornada (ahora un select)
            document.getElementById("editPacienteJornada").value = paciente.jornada || ''; // Asigna el valor de la jornada o cadena vacía

            // Domicilio y Nombre Acudiente (manejar '0' y null)
            document.getElementById("editPacienteDomicilio").value = (paciente.domicilio === '0' || !paciente.domicilio) ? '' : paciente.domicilio;
            document.getElementById("editPacienteAcudiente").value = (paciente.nombre_acudiente === '0' || !paciente.nombre_acudiente) ? '' : paciente.nombre_acudiente;
            document.getElementById("editPacienteTelAcudiente").value = paciente.telefono_acudiente || '';

            document.getElementById("editPatientForm").classList.remove("hidden");

            // Añadir listener para recalcular la edad si la fecha de nacimiento cambia
            document.getElementById("editPacienteFechaNacimiento").addEventListener('change', function() {
                document.getElementById("editPacienteEdad").value = calculateAge(this.value);
            });

        })
        .catch(err => alert("Error al cargar datos del paciente para edición: " + err.message));
}

document.getElementById("editPatientForm").addEventListener("submit", function(e) {
    e.preventDefault();

    const id = document.getElementById("editPatientId").value;
    const nickname = document.getElementById("editPatientNickname").value;
    const email = document.getElementById("editPatientEmail").value;
    const tipoDocumento = document.getElementById("editPatientTipoDoc").value;
    const numeroDocumento = document.getElementById("editPatientDocNum").value;
    const estado = document.getElementById("editPatientStatus").value;

    // Campos específicos del paciente
    const nombres = document.getElementById("editPacienteNombres").value;
    const apellidos = document.getElementById("editPacienteApellidos").value;
    // Envía la fecha tal cual, si está vacía, se enviará como cadena vacía
    const fecha_nacimiento = document.getElementById("editPacienteFechaNacimiento").value;
    // const edad = document.getElementById("editPacienteEdad").value; // YA NO SE ENVÍA LA EDAD
    const telefono = document.getElementById("editPacienteTelefono").value;
    const curso = document.getElementById("editPacienteCurso").value; // Obtener del select
    const jornada = document.getElementById("editPacienteJornada").value; // Obtener del select
    const domicilio = document.getElementById("editPacienteDomicilio").value;
    const nombre_acudiente = document.getElementById("editPacienteAcudiente").value;
    const telefono_acudiente = document.getElementById("editPacienteTelAcudiente").value;

    // Validaciones básicas antes de enviar (asegúrate de que estas funciones existan)
    if (typeof isValidName !== 'function' || !isValidName(nickname)) {
        console.error("Validación de nombre fallida.");
        return;
    }
    if (typeof isValidEmail !== 'function' || !isValidEmail(email)) {
        console.error("Validación de email fallida.");
        return;
    }
    if (typeof isValidDocumentNumber !== 'function' || !isValidDocumentNumber(tipoDocumento, numeroDocumento)) {
        console.error("Validación de documento fallida.");
        return;
    }

    // Validaciones adicionales para campos específicos (si no son opcionales y/o tienen formato específico)
    // Curso: el select ya lo restringe, pero se puede añadir validación extra si el valor por defecto es ""
    if (curso !== "" && (parseInt(curso) < 8 || parseInt(curso) > 11)) {
        alert("El curso debe ser entre 8 y 11.");
        return;
    }
    // Jornada: el select ya lo restringe
    const validJornadas = ['Mañana', 'Tarde', 'Fines de Semana'];
    if (jornada !== "" && !validJornadas.includes(jornada)) {
        alert("La jornada debe ser 'Mañana', 'Tarde' o 'Fines de Semana'.");
        return;
    }

    fetch('../CONTROLLER/editar_paciente.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id,
                nickname,
                email,
                tipoDocumento,
                numeroDocumento,
                estado,
                nombres: nombres === '' ? null : nombres, // Enviar null si está vacío
                apellidos: apellidos === '' ? null : apellidos, // Enviar null si está vacío
                fecha_nacimiento: fecha_nacimiento === '' ? null : fecha_nacimiento, // Enviar null si está vacío
                telefono: telefono === '' ? null : telefono, // Enviar null si está vacío
                curso: curso === '' ? null : curso, // Enviar null si está vacío
                jornada: jornada === '' ? null : jornada, // Enviar null si está vacío
                domicilio: domicilio === '' ? null : domicilio, // Enviar null si está vacío
                nombre_acudiente: nombre_acudiente === '' ? null : nombre_acudiente, // Enviar null si está vacío
                telefono_acudiente: telefono_acudiente === '' ? null : telefono_acudiente // Enviar null si está vacío
            })
        })
        .then(res => res.json())
        .then(data => {
            alert(data.message);
            if (data.status === 'success') {
                document.getElementById("editPatientForm").classList.add("hidden");
                cargarPacientes(); // Recargar la lista de pacientes
            }
        })
        .catch(err => alert("Error al guardar cambios del paciente: " + err.message));
});

document.getElementById("cancelEditPatient").addEventListener("click", function() {
    document.getElementById("editPatientForm").classList.add("hidden");
});

// Asegúrate de que cargarPacientes() se llame al cargar la página
// document.addEventListener('DOMContentLoaded', cargarPacientes); // Si no lo tienes ya en otro listener


// ---------------------- ADMINISTRADORES ----------------------
function cargarAdministradores() {
    fetch('../CONTROLLER/get_administradores.php')
        .then(res => res.json())
        .then(data => {
            if (data.status !== 'success') throw new Error(data.message);
            const tabla = document.getElementById('adminsTableBody');
            tabla.innerHTML = '';

            data.data.forEach(a => {
                const textoBoton = a.estado === 'activo' ? 'Inhabilitar' : 'Activar';
                // Agregar la clase 'btn-activate' si el estado es 'inhabilitado'
                const toggleClass = a.estado === 'inhabilitado' ? 'btn-activate' : '';

                const fila = document.createElement('tr');
                fila.innerHTML = `
                    <td>${a.nombres || 'N/A'}</td>
                    <td>${a.correo_electronico || 'N/A'}</td>
                    <td>${a.tipo_documento || 'N/A'}</td>
                    <td>${a.documento || 'N/A'}</td>
                    <td>${a.cargo || 'N/A'}</td>
                    <td>${a.estado || 'N/A'}</td>
                    <td>
                        <button class="btn-edit-admin" data-id="${a.id_usuario}">Editar</button>
                        <button class="btn-toggle-admin ${toggleClass}" data-id="${a.id_usuario}" data-estado="${a.estado}">
                            ${textoBoton}
                        </button>
                    </td>
                `;
                tabla.appendChild(fila);
            });

            agregarEventosAdmins();
        })
        .catch(err => alert('Error al cargar administradores: ' + err.message));
}

function agregarEventosAdmins() {
    document.querySelectorAll('.btn-edit-admin').forEach(b => {
        b.onclick = () => mostrarFormularioEditarAdmin(b.dataset.id);
    });

    document.querySelectorAll('.btn-toggle-admin').forEach(b => {
        b.onclick = () => {
            const id = b.dataset.id;
            fetch('../CONTROLLER/toggle_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id,
                        tipo: 'administrador'
                    })
                })
                .then(r => r.json())
                .then(res => {
                    alert(res.message);
                    cargarAdministradores(); // Recargar la tabla después de cambiar el estado
                })
                .catch(() => alert('Error al cambiar estado del administrador'));
        };
    });
}

function mostrarFormularioEditarAdmin(id) {
    // AHORA LLAMAMOS A UN CONTROLADOR ESPECÍFICO PARA DETALLES DE UN ADMIN
    fetch('../CONTROLLER/get_admin_details.php?id=' + id)
        .then(res => res.json())
        .then(data => {
            if (data.status !== 'success') throw new Error(data.message);
            const admin = data.data; // Aquí esperamos directamente el objeto de administrador

            document.getElementById("editAdminId").value = admin.id_usuario;
            document.getElementById("editAdminNickname").value = admin.nickname; // Asume que el nickname viene
            document.getElementById("editAdminEmail").value = admin.correo_electronico;
            document.getElementById("editAdminTipoDoc").value = admin.tipo_documento;
            document.getElementById("editAdminDocNum").value = admin.documento;
            document.getElementById("editAdminStatus").value = admin.estado;

            // Campos específicos del administrador
            document.getElementById("editAdminNombres").value = admin.nombres;
            document.getElementById("editAdminApellidos").value = admin.apellidos;
            document.getElementById("editAdminCargo").value = admin.cargo;

            document.getElementById("editAdminForm").classList.remove("hidden");
        })
        .catch(err => alert("Error al cargar datos del administrador para edición: " + err.message));
}

document.getElementById("editAdminForm").addEventListener("submit", function(e) {
    e.preventDefault();

    const id = document.getElementById("editAdminId").value;
    const nickname = document.getElementById("editAdminNickname").value;
    const email = document.getElementById("editAdminEmail").value;
    const tipoDocumento = document.getElementById("editAdminTipoDoc").value;
    const numeroDocumento = document.getElementById("editAdminDocNum").value;
    const estado = document.getElementById("editAdminStatus").value;

    const nombres = document.getElementById("editAdminNombres").value;
    const apellidos = document.getElementById("editAdminApellidos").value;
    const cargo = document.getElementById("editAdminCargo").value;

    // Validaciones básicas antes de enviar
    if (!isValidName(nickname)) return;
    if (!isValidEmail(email)) return;
    if (!isValidDocumentNumber(tipoDocumento, numeroDocumento)) return;

    fetch('../CONTROLLER/editar_admin.php', { // Nuevo controlador para editar administrador
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id,
                nickname,
                email,
                tipoDocumento,
                numeroDocumento,
                estado,
                nombres,
                apellidos,
                cargo
            })
        })
        .then(res => res.json())
        .then(data => {
            alert(data.message);
            if (data.status === 'success') {
                document.getElementById("editAdminForm").classList.add("hidden");
                cargarAdministradores(); // Recargar la lista de administradores
            }
        })
        .catch(() => alert("Error al guardar cambios del administrador"));
});

document.getElementById("cancelEditAdmin").addEventListener("click", function() {
    document.getElementById("editAdminForm").classList.add("hidden");
});


// ---------------------- ESPECIALISTAS ----------------------
function cargarEspecialistas() {
    fetch('../CONTROLLER/get_especialistas.php')
        .then(res => res.json())
        .then(data => {
            if (data.status !== 'success') throw new Error(data.message);
            const tabla = document.getElementById('specialistsTableBody');
            tabla.innerHTML = '';

            data.data.forEach(e => {
                const textoBoton = e.estado === 'activo' ? 'Inhabilitar' : 'Activar';
                // Agregar la clase 'btn-activate' si el estado es 'inhabilitado'
                const toggleClass = e.estado === 'inhabilitado' ? 'btn-activate' : '';

                const fila = document.createElement('tr');
                fila.innerHTML = `
                    <td>${e.nombres || 'N/A'}</td>
                    <td>${e.correo_electronico || 'N/A'}</td>
                    <td>${e.tipo_documento || 'N/A'}: ${e.documento || 'N/A'}</td>
                    <td>${e.especialidad || 'N/A'}</td>
                    <td>${e.estado || 'N/A'}</td>
                    <td>
                        <button class="btn-edit-specialist" data-id="${e.id_usuario}">Editar</button>
                        <button class="btn-toggle-specialist ${toggleClass}" data-id="${e.id_usuario}" data-estado="${e.estado}">
                            ${textoBoton}
                        </button>
                    </td>
                `;
                tabla.appendChild(fila);
            });

            agregarEventosEspecialistas();
        })
        .catch(err => alert('Error al cargar especialistas: ' + err.message));
}

function agregarEventosEspecialistas() {
    document.querySelectorAll('.btn-edit-specialist').forEach(b => {
        b.onclick = () => mostrarFormularioEditarEspecialista(b.dataset.id);
    });

    document.querySelectorAll('.btn-toggle-specialist').forEach(b => {
        b.onclick = () => {
            const id = b.dataset.id;
            fetch('../CONTROLLER/toggle_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id,
                        tipo: 'profesional' // Asegúrate de que tu toggle_status.php maneje este 'tipo'
                    })
                })
                .then(r => r.json())
                .then(res => {
                    alert(res.message);
                    cargarEspecialistas();
                })
                .catch(() => alert('Error al cambiar estado del especialista'));
        };
    });
}

function mostrarFormularioEditarEspecialista(id) {
    fetch('../CONTROLLER/get_especialista_details.php?id=' + id) // Nuevo controlador para obtener detalles de un solo especialista
        .then(res => res.json())
        .then(data => {
            if (data.status !== 'success') throw new Error(data.message);
            const especialista = data.data;

            // Rellenar campos comunes
            document.getElementById("editSpecialistId").value = especialista.id_usuario;
            document.getElementById("editSpecialistNickname").value = especialista.nickname; // Asume que el nickname viene
            document.getElementById("editSpecialistEmail").value = especialista.correo_electronico;
            document.getElementById("editSpecialistTipoDoc").value = especialista.tipo_documento;
            document.getElementById("editSpecialistDocNum").value = especialista.documento;
            document.getElementById("editSpecialistStatus").value = especialista.estado;

            // Rellenar campos específicos del profesional
            document.getElementById("editProfesionalNombres").value = especialista.nombres;
            document.getElementById("editProfesionalApellidos").value = especialista.apellidos;
            document.getElementById("editProfesionalDomicilio").value = especialista.domicilio;
            document.getElementById("editProfesionalTelefono").value = especialista.telefono;
            document.getElementById("editProfesionalEspecialidad").value = especialista.especialidad;
            document.getElementById("editProfesionalCargo").value = especialista.cargo;
            document.getElementById("editProfesionalJornada").value = especialista.jornada;
            document.getElementById("editProfesionalLicencia").value = especialista.num_licencia;

            document.getElementById("editSpecialistForm").classList.remove("hidden");
        })
        .catch(err => alert("Error al cargar datos del especialista para edición: " + err.message));
}

document.getElementById("editSpecialistForm").addEventListener("submit", function(e) {
    e.preventDefault();

    const id = document.getElementById("editSpecialistId").value;
    const nickname = document.getElementById("editSpecialistNickname").value;
    const email = document.getElementById("editSpecialistEmail").value;
    const tipoDocumento = document.getElementById("editSpecialistTipoDoc").value;
    const numeroDocumento = document.getElementById("editSpecialistDocNum").value;
    const estado = document.getElementById("editSpecialistStatus").value;

    const nombres = document.getElementById("editProfesionalNombres").value;
    const apellidos = document.getElementById("editProfesionalApellidos").value;
    const domicilio = document.getElementById("editProfesionalDomicilio").value;
    const telefono = document.getElementById("editProfesionalTelefono").value;
    const especialidad = document.getElementById("editProfesionalEspecialidad").value;
    const cargo = document.getElementById("editProfesionalCargo").value;
    const jornada = document.getElementById("editProfesionalJornada").value;
    const num_licencia = document.getElementById("editProfesionalLicencia").value;

    // Validaciones antes de enviar para edición
    if (!isValidName(nickname)) return;
    if (!isValidEmail(email)) return;
    if (!isValidDocumentNumber(tipoDocumento, numeroDocumento)) return;

    fetch('../CONTROLLER/editar_especialista.php', { // Controlador para editar especialista
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id,
                nickname,
                email,
                tipoDocumento,
                numeroDocumento,
                estado,
                nombres,
                apellidos,
                domicilio,
                telefono,
                especialidad,
                cargo,
                jornada,
                num_licencia
            })
        })
        .then(res => res.json())
        .then(data => {
            alert(data.message);
            if (data.status === 'success') {
                document.getElementById("editSpecialistForm").classList.add("hidden");
                cargarEspecialistas(); // Recargar la lista de especialistas
            }
        })
        .catch(() => alert("Error al guardar cambios del especialista"));
});

document.getElementById("cancelEditSpecialist").addEventListener("click", function() {
    document.getElementById("editSpecialistForm").classList.add("hidden");
});


// ---------------------- REPORTES ----------------------

// *** IMPORTANTE: Asegúrate de que esta URL base sea correcta para tus controladores ***
const API_BASE_PATH_REPORTS = '../CONTROLLER/'; 


// Función para cargar y mostrar la tabla de reportes
function cargarReportes() {
    // Es buena práctica ocultar la sección de detalles al cargar nuevos reportes
    document.getElementById('reportDetailsSection')?.classList.add('hidden'); 

    fetch(API_BASE_PATH_REPORTS + 'get_reportes.php')
        .then(res => res.json())
        .then(data => {
            if (data.status !== 'success') throw new Error(data.message || 'Respuesta de get_reportes no fue exitosa.');
            const tabla = document.getElementById('reportsTableBody');
            tabla.innerHTML = '';

            data.data.forEach(r => {
                const tipoReportado = r.tipo_reportado || 'N/A';
                
                const fila = document.createElement('tr');
                fila.innerHTML = `
                    <td>${r.id_reporte}</td>
                    <td>${r.alias_reportado}</td>
                    <td>${tipoReportado}</td>
                    <td>${r.tipo_reporte}</td>
                    <td>${r.estado}</td>
                    <td>
                        <button class="btn-view-report" data-id="${r.id_reporte}">Ver</button>
                    </td>
                `;
                tabla.appendChild(fila);
            });

            agregarEventosReportes();
        })
        .catch(err => {
            console.error('Error al cargar reportes:', err);
            alert('Error al cargar reportes: ' + err.message);
        });
}


// Función para agregar los eventos de click a los botones de acción
function agregarEventosReportes() {
    // 1. Botón VER: Implementación de la función showReportDetails
    document.querySelectorAll('.btn-view-report').forEach(b => {
        // Al hacer clic, se muestra la sección desplegable
        b.onclick = () => showReportDetails(b.dataset.id);
    });

    // 3. Evento para el nuevo botón de cierre de la sección de detalles
    const closeBtn = document.getElementById('closeReportDetails');
    if (closeBtn) {
        // Ocultar la sección desplegable al hacer clic en 'x'
        closeBtn.onclick = () => document.getElementById('reportDetailsSection')?.classList.add('hidden');
    }
}


// Función para obtener y mostrar el detalle de un reporte en la SECCIÓN DESPLEGABLE
async function showReportDetails(reportId) {
    const section = document.getElementById('reportDetailsSection');
    const content = document.getElementById('reportDetailsContent');

    if (!section || !content) {
        console.error('Elementos de la sección de detalles de reporte no encontrados.');
        return;
    }

    // 1. Mostrar sección con mensaje de carga mientras se hace la petición
    content.innerHTML = 'Cargando detalles del reporte...';
    section.classList.remove('hidden');

    // 2. Desplazar la vista a la sección de detalles para que el usuario la vea
    section.scrollIntoView({ behavior: 'smooth', block: 'start' });

    try {
        const url = `${API_BASE_PATH_REPORTS}ver_reporte.php?id=${reportId}`;
        const response = await fetch(url);
        
        if (!response.ok) {
            const errorText = await response.text();
            console.error(`Error HTTP al intentar ver reporte: ${response.status}`, errorText);
            content.innerHTML = `Error del servidor (${response.status}) al obtener detalles. Revisa la consola para el error PHP.`;
            return;
        }

        const data = await response.json();

        if (data.status === 'success') {
            const reporte = data.reporte;
            
            // Usando una estructura de grid para mejor visualización
            let detailsHTML = `
                <h4 class="report-title">Detalles del Reporte #${reporte.id_reporte}</h4>
                <div class="report-details-grid">
                    <p><strong>Alias Reportado:</strong> <span>${reporte.alias_reportado}</span></p>
                    <p><strong>Tipo Reportado:</strong> <span>${reporte.tipo_reportado}</span></p>
                    <p><strong>Motivo Reporte:</strong> <span>${reporte.tipo_reporte}</span></p>
                    <p><strong>Descripción:</strong> <span class="long-text">${reporte.descripcion}</span></p>
                    <p><strong>Fecha:</strong> <span>${new Date(reporte.fecha_reporte).toLocaleString()}</span></p>
                    <p><strong>Estado:</strong> <span class="status-badge status-${reporte.estado.toLowerCase()}">${reporte.estado.toUpperCase()}</span></p>
                </div>
                <hr>
                <h5 class="reported-info-title">Información Detallada del Reportado:</h5>
                <div class="reported-details-grid">
            `;
            
            const detalles = reporte.detalles_reportado;
            if (detalles) {
                for (const key in detalles) {
                    detailsHTML += `<p><strong>${key}:</strong> <span>${detalles[key] || 'N/A'}</span></p>`;
                }
            }
            detailsHTML += `</div>`; 

            content.innerHTML = detailsHTML;
            
        } else {
            content.innerHTML = `Error al obtener detalles: ${data.message || 'Mensaje de error desconocido.'}`;
            alert('Error al obtener detalles: ' + (data.message || 'Mensaje de error desconocido.'));
        }
    } catch (error) {
        console.error('Error de parseo o de red al cargar detalles del reporte:', error);
        content.innerHTML = 'Error de red o parseo al obtener el reporte. Revisa la consola para más detalles.';
        alert('Error inesperado al procesar el reporte. Revisa la consola para más detalles.');
    }
}

// ---------------------- FORMULARIO NUEVO USUARIO (DINÁMICO) ----------------------

// Referencias a los contenedores de campos específicos de rol
const pacienteFields = document.getElementById("pacienteFields");
const profesionalFields = document.getElementById("profesionalFields");
const administradorFields = document.getElementById("administradorFields");

// Función para mostrar/ocultar campos según el rol seleccionado
function handleRoleSelection() {
    const selectedRole = document.getElementById("newUserRole").value;

    // Ocultar todos los grupos de campos específicos primero
    pacienteFields.classList.add("hidden");
    profesionalFields.classList.add("hidden");
    administradorFields.classList.add("hidden");

    // Mostrar el grupo de campos correspondiente al rol seleccionado
    switch (selectedRole) {
        case 'paciente':
            pacienteFields.classList.remove("hidden");
            break;
        case 'profesional':
            profesionalFields.classList.remove("hidden");
            break;
        case 'administrador':
            administradorFields.classList.remove("hidden");
            break;
    }
}


// Añadir el listener al select de rol para que la función se ejecute al cambiar
document.getElementById("newUserRole").addEventListener("change", handleRoleSelection);


document.getElementById("newUserForm").addEventListener("submit", function(e) {
    e.preventDefault();

    const nickname = document.getElementById("newUserName").value;
    const email = document.getElementById("newUserEmail").value;
    const password = document.getElementById("newUserPassword").value;
    const confirmPassword = document.getElementById("confirmNewUserPassword").value;
    const rol = document.getElementById("newUserRole").value;
    const tipoDocumento = document.getElementById("newUserTipoDoc").value;
    const numeroDocumento = document.getElementById("newUserDocNum").value;

    // --- Validaciones para los campos comunes ---
    if (!isValidName(nickname)) return;
    if (!isValidEmail(email)) return;
    if (!isValidPassword(password)) return;
    if (password !== confirmPassword) {
        document.getElementById("passwordMismatch").style.display = "block";
        return;
    } else {
        document.getElementById("passwordMismatch").style.display = "none";
    }
    if (!isValidDocumentNumber(tipoDocumento, numeroDocumento)) return;
    if (!rol) {
        alert("Por favor, selecciona un rol para el usuario.");
        return;
    }
    // --- Fin validaciones comunes ---

    // Recopilar datos específicos del rol
    const roleSpecificData = {};

    switch (rol) {
        case 'paciente':
            roleSpecificData.nombres = document.getElementById("newPacienteNombres").value;
            roleSpecificData.apellidos = document.getElementById("newPacienteApellidos").value;
            roleSpecificData.fecha_nacimiento = document.getElementById("newPacienteFechaNacimiento").value;
            roleSpecificData.edad = document.getElementById("newPacienteEdad").value;
            roleSpecificData.telefono = document.getElementById("newPacienteTelefono").value;
            roleSpecificData.curso = document.getElementById("newPacienteCurso").value;
            roleSpecificData.jornada = document.getElementById("newPacienteJornada").value;
            roleSpecificData.domicilio = document.getElementById("newPacienteDomicilio").value;
            roleSpecificData.nombre_acudiente = document.getElementById("newPacienteAcudiente").value;
            roleSpecificData.telefono_acudiente = document.getElementById("newPacienteTelAcudiente").value;
            break;
        case 'profesional':
            roleSpecificData.nombres = document.getElementById("newProfesionalNombres").value;
            roleSpecificData.apellidos = document.getElementById("newProfesionalApellidos").value;
            roleSpecificData.domicilio = document.getElementById("newProfesionalDomicilio").value;
            roleSpecificData.telefono = document.getElementById("newProfesionalTelefono").value;
            roleSpecificData.especialidad = document.getElementById("newProfesionalEspecialidad").value;
            roleSpecificData.cargo = document.getElementById("newProfesionalCargo").value;
            roleSpecificData.jornada = document.getElementById("newProfesionalJornada").value;
            roleSpecificData.num_licencia = document.getElementById("newProfesionalLicencia").value;
            break;
        case 'administrador':
            roleSpecificData.nombres = document.getElementById("newAdminNombres").value;
            roleSpecificData.apellidos = document.getElementById("newAdminApellidos").value;
            roleSpecificData.cargo = document.getElementById("newAdminCargo").value;
            break;
    }

    // Combinar datos comunes y específicos del rol
    const formData = {
        nickname,
        email,
        password,
        rol,
        tipoDocumento,
        numeroDocumento,
        ...roleSpecificData
    };

    fetch("../CONTROLLER/registrar_usuario.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify(formData),
        })
        .then(r => r.json())
        .then(res => {
            alert(res.message);
            if (res.status === "success") {
                this.reset();
                pacienteFields.classList.add("hidden");
                profesionalFields.classList.add("hidden");
                administradorFields.classList.add("hidden");
                document.getElementById("newUserRole").value = ""; // Resetear el select de rol
                cargarUsuarios();
            }
        })
        .catch(() => alert("Error de conexión al registrar usuario"));
});


// ---------------------- FORMULARIO PARA EDITAR USUARIO ----------------------
document.getElementById("editUserForm").addEventListener("submit", function(e) {
    e.preventDefault();

    const id = document.getElementById("editUserId").value;
    const nombre = document.getElementById("editUserName").value;
    const email = document.getElementById("editUserEmail").value;
    const rol = document.getElementById("editUserRole").value;
    const estado = document.getElementById("editUserStatus").value;

    // Validaciones antes de enviar para edición
    if (!isValidName(nombre)) return;
    if (!isValidEmail(email)) return;

    fetch('../CONTROLLER/editar_usuario.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id,
                nombre,
                email,
                rol,
                estado
            })
        })
        .then(res => res.json())
        .then(data => {
            alert(data.message);
            if (data.status === 'success') {
                document.getElementById("editUserForm").classList.add("hidden");
                cargarUsuarios(); // Recargar la lista de usuarios
            }
        })
        .catch(() => alert("Error al guardar cambios del usuario"));
});

document.getElementById("cancelEditUser").addEventListener("click", function() {
    document.getElementById("editUserForm").classList.add("hidden");
});


// ---------------------- MENU HAMBURGUESA ----------------------
const btnHam = document.querySelector(".btn-ham");
const menuLista = document.getElementById("menu-lista");

btnHam.addEventListener("click", () => {
    menuLista.classList.toggle("mostrar-menu");
});

// Optional: Close menu when a menu item is clicked (useful for single-page apps)
document.querySelectorAll('.menu-item a').forEach(item => {
    item.addEventListener('click', () => {
        menuLista.classList.remove('mostrar-menu');
    });
});

// ---------------------- PERFIL DE USUARIO EN MENÚ HAMBURGUESA ----------------------
const profilePicInput = document.getElementById('profile-pic-upload-input');
const profilePicDisplay = document.getElementById('profile-pic-display');

// Event listener para cuando se selecciona un archivo
profilePicInput.addEventListener('change', function(event) {
    const file = event.target.files[0];
    if (file) {
        uploadProfilePicture(file);
    }
});

// Función para subir la foto de perfil al servidor
function uploadProfilePicture(file) {
    const uploadUrl = profilePicInput.getAttribute('data-upload-url') || '../CONTROLLER/upload_foto_perfil_admin.php';
    
    const formData = new FormData();
    formData.append('foto_perfil', file);
    
    fetch(uploadUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            // Actualizar la imagen con la nueva URL
            if (data.url) {
                profilePicDisplay.src = data.url;
            }
            alert('¡Foto de perfil actualizada correctamente!');
            
            // Recargar la página para asegurar que los cambios se reflejen en todas partes
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            alert('Error al actualizar la foto: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al subir la foto de perfil');
    });
}

// ---------------------- Eventos de cierre de modales por 'X' ----------------------

// Ejecutar esto al cargar la página para mostrar la primera sección por defecto
document.addEventListener("DOMContentLoaded", () => {
    showSection('users');
    handleRoleSelection(); // Llama a esta función para establecer el estado inicial del formulario dinámico
    setupPasswordToggle(); // <-- AGREGAR ESTA LÍNEA
});

// --- Nuevos Eventos para abrir Modales de Publicaciones ---

// Evento para abrir el modal "Nueva publicación"
document.getElementById("openPostModal").addEventListener("click", function(event) {
    event.preventDefault(); // Evita que el navegador navegue a '#'
    openModal("modalNuevaPublicacion");
});

// Evento para abrir el modal "Gestionar publicaciones"
document.getElementById("openManagePostsModal").addEventListener("click", function(event) {
    event.preventDefault(); // Evita que el navegador navegue a '#'
    // Opcional: Si necesitas cargar las publicaciones ANTES de mostrar el modal,
    // puedes llamar a una función aquí. Por ahora, solo abrimos el modal.
    cargarPublicacionesParaGestion(); // Función que cargarías si existiera
    openModal("modalGestionPublicaciones");
});

// --- Eventos de cierre de modales por 'X' para los nuevos modales ---
// Identifica los spans de cierre dentro de cada modal.
// Tu HTML usa la clase 'cerrar-modal' para ambos. Podemos ser más específicos si tienen el mismo ID,
// o usar querySelector dentro de cada modal.

// Cierre para el modal "Nueva Publicación"
// Asumiendo que el span de cierre dentro de #modalNuevaPublicacion tiene la clase 'cerrar-modal'
const closeNuevaPublicacionBtn = document.querySelector("#modalNuevaPublicacion .cerrar-modal");
if (closeNuevaPublicacionBtn) {
    closeNuevaPublicacionBtn.addEventListener("click", () => closeModal("modalNuevaPublicacion"));
}

// Cierre para el modal "Gestionar Publicaciones"
// Asumiendo que el span de cierre dentro de #modalGestionPublicaciones tiene la clase 'cerrar-modal'
const closeGestionPublicacionesBtn = document.querySelector("#modalGestionPublicaciones .cerrar-modal");
if (closeGestionPublicacionesBtn) {
    closeGestionPublicacionesBtn.addEventListener("click", () => closeModal("modalGestionPublicaciones"));
}


// --- Función para cargar publicaciones (puedes implementarla según tu necesidad) ---
function cargarPublicacionesParaGestion() {
    const listaPublicacionesDiv = document.getElementById("listaPublicaciones");
    listaPublicacionesDiv.innerHTML = "Cargando publicaciones..."; // Mensaje mientras carga

    fetch('../CONTROLLER/get_publicaciones.php') // Asegúrate de que este sea el nombre correcto del archivo PHP y su ruta
        .then(res => {
            if (!res.ok) { // Verifica si la respuesta HTTP fue exitosa (códigos 2xx)
                // Si la respuesta no es OK, lanza un error para el .catch()
                return res.text().then(text => { // Intenta leer el cuerpo de la respuesta para depuración
                    throw new Error(`Error de red o servidor! Estado: ${res.status}. Respuesta: ${text}`);
                });
            }
            return res.json(); // Parsea la respuesta como JSON
        })
        .then(data => {
            if (data.status === 'success') {
                if (data.data && data.data.length > 0) {
                    let html = '<table>';
                    html += '<thead>';
                    html += '<tr>';
                    html += '<th>ID</th>';
                    html += '<th>Autor</th>';
                    html += '<th>Rol</th>';
                    html += '<th>Contenido</th>';
                    html += '<th>Fecha</th>';
                    html += '<th>Estado</th>';
                    html += '<th>Acciones</th>';
                    html += '</tr>';
                    html += '</thead>';
                    html += '<tbody>';

                    data.data.forEach(pub => {
                        // Asegúrate de que los nombres de las propiedades coincidan con el JSON devuelto por PHP
                        const idPublicacion = pub.id_publicacion || 'N/A';
                        const nicknameAutor = pub.nickname || 'N/A';
                        const nombreAutorCompleto = pub.nombre_autor ? ` (${pub.nombre_autor})` : '';
                        const rolAutor = pub.rol || 'N/A';
                        const contenidoPublicacion = pub.contenido || 'Sin contenido';
                        const fechaPublicacion = pub.fecha_publicacion || 'N/A';
                        const horaPublicacion = pub.hora_publicacion || '';
                        const estadoPublicacion = pub.estado || 'desconocido';

                        const toggleBtnClass = estadoPublicacion === 'activa' ? 'btn-deshabilitar' : 'btn-habilitar';
                        const toggleBtnText = estadoPublicacion === 'activa' ? 'Deshabilitar' : 'Habilitar';
                        const nuevoEstadoParaBoton = estadoPublicacion === 'activa' ? 'inactiva' : 'activa'; // Estado al que cambiará

                        html += `<tr>
                                    <td>${idPublicacion}</td>
                                    <td>${nicknameAutor}${nombreAutorCompleto}</td>
                                    <td>${rolAutor}</td>
                                    <td class="contenido-publicacion">${contenidoPublicacion}</td>
                                    <td>${fechaPublicacion} ${horaPublicacion}</td>
                                    <td class="estado-${estadoPublicacion}">${estadoPublicacion.charAt(0).toUpperCase() + estadoPublicacion.slice(1)}</td>
                                    <td>
                                        <button class="${toggleBtnClass}" data-id="${idPublicacion}" data-target-state="${nuevoEstadoParaBoton}">${toggleBtnText}</button>
                                    </td>
                                </tr>`;
                    });
                    html += '</tbody>';
                    html += '</table>';
                    listaPublicacionesDiv.innerHTML = html;

                    // Añadir listeners para botones de habilitar/deshabilitar
                    document.querySelectorAll('.btn-deshabilitar, .btn-habilitar').forEach(button => {
                        button.addEventListener('click', function() {
                            const publicacionId = this.dataset.id;
                            const targetState = this.dataset.targetState; // El estado al que queremos cambiar
                            if (confirm(`¿Estás seguro de ${targetState === 'activa' ? 'habilitar' : 'deshabilitar'} la publicación ID ${publicacionId}?`)) {
                                toggleEstadoPublicacion(publicacionId, targetState);
                            }
                        });
                    });

                } else {
                    listaPublicacionesDiv.innerHTML = "<p>No hay publicaciones para gestionar.</p>";
                }
            } else {
                // Maneja errores lógicos de la API (ej. data.status === 'error')
                listaPublicacionesDiv.innerHTML = `<p>Error al cargar publicaciones: ${data.message}</p>`;
                console.error('Error de API al cargar publicaciones:', data.message);
            }
        })
        .catch(error => {
            // Maneja errores de red o de parseo JSON
            console.error('Error al cargar publicaciones (fetch o parseo):', error);
            listaPublicacionesDiv.innerHTML = `<p>Error al cargar publicaciones. Por favor, intente de nuevo. ${error.message}</p>`;
        });
}

function toggleEstadoPublicacion(id, nuevoEstado) {
    fetch('../CONTROLLER/toggle_publicacion_estado.php', { // Crea este controlador si no existe
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ id_publicacion: id, estado: nuevoEstado })
    })
    .then(res => {
        if (!res.ok) {
            return res.text().then(text => {
                throw new Error(`Error de red o servidor! Estado: ${res.status}. Respuesta: ${text}`);
            });
        }
        return res.json();
    })
    .then(data => {
        alert(data.message);
        if (data.status === 'success') {
            cargarPublicacionesParaGestion(); // Recargar la lista después de actualizar
        }
    })
    .catch(error => {
        console.error('Error al cambiar estado de publicación:', error);
        alert('Error al cambiar estado de publicación: ' + error.message);
    });
}

// --- Funciones de Filtrado Genéricas para Tablas ---

/**
 * Filtra las filas de una tabla basándose en el texto de un input de búsqueda.
 * @param {string} tableBodyId El ID del elemento <tbody> de la tabla a filtrar.
 * @param {string} searchInputId El ID del input de texto que se usará para la búsqueda.
 */
function filterTable(tableBodyId, searchInputId) {
    const input = document.getElementById(searchInputId);
    if (!input) {
        console.warn(`Input de búsqueda con ID '${searchInputId}' no encontrado.`);
        return;
    }
    const filter = input.value.toLowerCase(); // Texto de búsqueda en minúsculas
    const tableBody = document.getElementById(tableBodyId);
    if (!tableBody) {
        console.warn(`Cuerpo de tabla con ID '${tableBodyId}' no encontrado.`);
        return;
    }
    const rows = tableBody.getElementsByTagName('tr'); // Obtiene todas las filas del tbody

    // Itera sobre cada fila de la tabla
    for (let i = 0; i < rows.length; i++) {
        // Obtiene el texto de toda la fila y lo convierte a minúsculas
        let rowText = rows[i].textContent.toLowerCase();

        // Si el texto de la fila incluye el filtro, muestra la fila; de lo contrario, la oculta.
        if (rowText.includes(filter)) {
            rows[i].style.display = ""; // Muestra la fila (display por defecto o table-row)
        } else {
            rows[i].style.display = "none"; // Oculta la fila
        }
    }
}

// --- Event Listeners para los campos de búsqueda ---

document.addEventListener("DOMContentLoaded", () => {
    // Para la tabla de Pacientes
    const searchPatientsInput = document.getElementById('searchPatients');
    if (searchPatientsInput) {
        // Asocia la función filterTable al evento 'keyup' (cuando se suelta una tecla)
        // y al evento 'input' (para capturar pegar texto o cambios con el ratón)
        searchPatientsInput.addEventListener('keyup', () => filterTable('patientsTableBody', 'searchPatients'));
        searchPatientsInput.addEventListener('input', () => filterTable('patientsTableBody', 'searchPatients'));
    }

    // Para la tabla de Administradores
    const searchAdminsInput = document.getElementById('searchAdmins');
    if (searchAdminsInput) {
        searchAdminsInput.addEventListener('keyup', () => filterTable('adminsTableBody', 'searchAdmins'));
        searchAdminsInput.addEventListener('input', () => filterTable('adminsTableBody', 'searchAdmins'));
    }

    // Para la tabla de Especialistas
    const searchSpecialistsInput = document.getElementById('searchSpecialists');
    if (searchSpecialistsInput) {
        searchSpecialistsInput.addEventListener('keyup', () => filterTable('specialistsTableBody', 'searchSpecialists'));
        searchSpecialistsInput.addEventListener('input', () => filterTable('specialistsTableBody', 'searchSpecialists'));
    }

    // Para la tabla de Reportes
    const searchReportsInput = document.getElementById('searchReports');
    if (searchReportsInput) {
        searchReportsInput.addEventListener('keyup', () => filterTable('reportsTableBody', 'searchReports'));
        searchReportsInput.addEventListener('input', () => filterTable('reportsTableBody', 'searchReports'));
    }

    const searchUsersInput = document.getElementById('searchUsers');
    if (searchUsersInput) {
        searchUsersInput.addEventListener('keyup', () => filterTable('usersTableBody', 'searchUsers'));
        searchUsersInput.addEventListener('input', () => filterTable('usersTableBody', 'searchUsers'));
    }
});

// Solución para prevenir que se escriban letras en los campos de documento
document.addEventListener("DOMContentLoaded", function() {
    const docNumberInputs = [
        document.getElementById("newUserDocNum"),
        document.getElementById("editPatientDocNum"),
        document.getElementById("editAdminDocNum"),
        document.getElementById("editSpecialistDocNum")
    ];

    docNumberInputs.forEach(input => {
        if (input) { // Asegurarse de que el elemento existe
            input.addEventListener('input', function(event) {
                // Reemplaza cualquier carácter que NO sea un número (0-9) con una cadena vacía
                this.value = this.value.replace(/[^0-9]/g, '');
            });
        }
    });
});

// ---------------------- MI PERFIL DE ADMINISTRADOR ----------------------

function setupMyProfileSection() {
    // Cargar datos del perfil primero
    loadMyProfileData();
    setupMyFotoPerfil();
    setupMyOpcionesCuenta();
    setupMyEmailChange();
    
    // Configurar el formulario de edición de perfil
    const editMyAdminForm = document.getElementById("editMyAdminForm");
    if (editMyAdminForm) {
        editMyAdminForm.addEventListener("submit", handleMyProfileUpdate);
    }
}

// Nueva función para cargar datos del perfil
async function loadMyProfileData() {
    try {
        const response = await fetch('../CONTROLLER/get_my_admin_profile.php');
        const result = await response.json();
        
        if (result.status === 'success') {
            // Los datos ya están en la sesión, podemos llenar el formulario
            fillMyProfileForm(result.data);
        } else {
            console.error('Error al cargar perfil:', result.message);
            // Intentar llenar con datos de la sesión como fallback
            fillWithSessionData();
        }
    } catch (error) {
        console.error('Error de conexión al cargar perfil:', error);
        // Intentar llenar con datos de la sesión como fallback
        fillWithSessionData();
    }
}

function fillMyProfileForm(adminData) {
    console.log('Llenando formulario con datos:', adminData);
    
    // Llenar campos del formulario con datos actualizados
    if (adminData.id_usuario) {
        document.getElementById('editMyAdminId').value = adminData.id_usuario;
    }
    if (adminData.nombres) {
        document.getElementById('editMyAdminNombres').value = adminData.nombres;
    }
    if (adminData.apellidos) {
        document.getElementById('editMyAdminApellidos').value = adminData.apellidos;
    }
    if (adminData.nickname) {
        document.getElementById('editMyAdminNickname').value = adminData.nickname;
    }
    if (adminData.correo_electronico) {
        document.getElementById('editMyAdminEmail').value = adminData.correo_electronico;
    }
    if (adminData.cargo) {
        document.getElementById('editMyAdminCargo').value = adminData.cargo;
    }
    
    // Actualizar foto de perfil si existe
    if (adminData.foto_perfil_url) {
        const preview = document.getElementById('myProfileImgPreview');
        if (preview) {
            preview.src = adminData.foto_perfil_url;
        }
    }
}

function fillWithSessionData() {
    // Fallback: intentar llenar con datos básicos de la sesión
    const adminId = document.getElementById('editMyAdminId');
    const nickname = document.getElementById('editMyAdminNickname');
    const email = document.getElementById('editMyAdminEmail');
    
    if (adminId && !adminId.value) {
        adminId.value = adminId.value || '';
    }
    if (nickname && !nickname.value) {
        nickname.value = nickname.getAttribute('value') || '';
    }
    if (email && !email.value) {
        email.value = email.getAttribute('value') || '';
    }
}

// Función para subir foto de perfil del admin
function setupMyFotoPerfil() {
    const fileInput = document.getElementById('fileMyFotoPerfil');
    const btnSubir = document.getElementById('btnSubirMyFoto');
    const preview = document.getElementById('myProfileImgPreview');
    const mensaje = document.getElementById('mensajeMyFotoPerfil');

    if (!fileInput || !btnSubir) {
        console.warn('Elementos de foto de perfil no encontrados');
        return;
    }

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
                if (preview) {
                    preview.src = e.target.result;
                }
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
            const response = await fetch('../CONTROLLER/upload_foto_perfil_admin.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.status === 'success') {
                mensaje.textContent = data.message;
                mensaje.style.color = 'var(--color-success)';
                if (preview && data.url) {
                    preview.src = data.url + '?t=' + new Date().getTime();
                }
                btnSubir.disabled = true;
                
                // Actualizar la foto en el menú también
                const menuProfilePic = document.getElementById('profile-pic-display');
                if (menuProfilePic && data.url) {
                    menuProfilePic.src = data.url + '?t=' + new Date().getTime();
                }
                
                // Limpiar el input de archivo
                fileInput.value = '';
            } else {
                mensaje.textContent = data.message || 'Error al subir la foto';
                mensaje.style.color = 'var(--color-error)';
            }
        } catch (error) {
            console.error('Error al subir foto:', error);
            mensaje.textContent = 'Error al subir la foto. Intenta de nuevo.';
            mensaje.style.color = 'var(--color-error)';
        }
    });
}

// Función para actualizar perfil
async function handleMyProfileUpdate(event) {
    event.preventDefault();

    const formData = {
        id_usuario: document.getElementById('editMyAdminId').value,
        nombres: document.getElementById('editMyAdminNombres').value,
        apellidos: document.getElementById('editMyAdminApellidos').value,
        cargo: document.getElementById('editMyAdminCargo').value
    };

    // Validaciones básicas
    if (!formData.nombres.trim()) {
        showAlert('Error', 'El campo nombres es obligatorio', 'error');
        return;
    }

    try {
        const response = await fetch('../CONTROLLER/update_admin_perfil.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        });

        const result = await response.json();

        if (result.status === 'success') {
            showAlert('¡Cambios guardados!', 'Los datos de tu perfil se han actualizado correctamente.', 'success');
            // Recargar datos actualizados
            setTimeout(() => {
                loadMyProfileData();
            }, 1000);
        } else {
            showAlert('Error', 'Error: ' + result.message, 'error');
        }
    } catch (error) {
        console.error("Error de red al actualizar perfil:", error);
        showAlert('Error de conexión', 'No se pudieron guardar los cambios. Intenta de nuevo.', 'error');
    }
}

// Función para cambiar email
function setupMyEmailChange() {
    const btnCambiarEmail = document.getElementById('btnCambiarMyEmail');
    const modalCambioEmail = document.getElementById('modalMyCambioEmail');
    const formCambioEmail = document.getElementById('formMyCambioEmail');
    const nuevoEmailInput = document.getElementById('nuevoMyEmail');
    const mensajeCambioEmail = document.getElementById('mensajeMyCambioEmail');
    const emailActualInput = document.getElementById('editMyAdminEmail');

    if (!btnCambiarEmail || !modalCambioEmail) {
        console.warn('Elementos de cambio de email no encontrados');
        return;
    }

    // Función para cerrar el modal
    window.cerrarModalMyCambioEmail = function() {
        if (modalCambioEmail) {
            modalCambioEmail.style.display = 'none';
            if (nuevoEmailInput) nuevoEmailInput.value = '';
            if (mensajeCambioEmail) mensajeCambioEmail.textContent = '';
        }
    };

    // Abrir modal
    btnCambiarEmail.addEventListener('click', function() {
        modalCambioEmail.style.display = 'flex';
        if (nuevoEmailInput) nuevoEmailInput.value = '';
        if (mensajeCambioEmail) mensajeCambioEmail.textContent = '';
    });

    // Cerrar modal haciendo clic fuera del contenido
    modalCambioEmail.addEventListener('click', function(e) {
        if (e.target === modalCambioEmail) {
            cerrarModalMyCambioEmail();
        }
    });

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

            if (emailActualInput && nuevoEmail === emailActualInput.value) {
                showModalMessage(mensajeCambioEmail, 'El nuevo email no puede ser igual al actual', 'error');
                return;
            }

            try {
                const response = await fetch('../CONTROLLER/solicitar_cambio_email_admin.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ 
                        new_email: nuevoEmail,
                        id_admin: document.getElementById('editMyAdminId').value
                    })
                });
                
                const result = await response.json();

                if (result.status === 'success') {
                    showModalMessage(mensajeCambioEmail, result.message, 'success');
                    setTimeout(() => {
                        cerrarModalMyCambioEmail();
                    }, 3000);
                } else {
                    showModalMessage(mensajeCambioEmail, 'Error: ' + result.message, 'error');
                }
            } catch (error) {
                console.error("Error de conexión:", error);
                showModalMessage(mensajeCambioEmail, 'Error de conexión. Intenta de nuevo.', 'error');
            }
        });
    }
}

// Opciones de cuenta (misma lógica que Iyasu10.php)
function setupMyOpcionesCuenta() {
    // Cambiar contraseña
    const formCambiarContrasena = document.getElementById('formMyCambiarContrasena');
    if (formCambiarContrasena) {
        formCambiarContrasena.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const currentPassword = document.getElementById('currentMyPassword').value;
            const newPassword = document.getElementById('newMyPassword').value;
            const confirmPassword = document.getElementById('confirmNewMyPassword').value;
            const mensaje = document.getElementById('mensajeMyCambioContrasena');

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
                const response = await fetch('../CONTROLLER/cambiar_contrasena_admin.php', {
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

    // Recuperar contraseña
    const btnOlvideContrasena = document.getElementById('btnMyOlvideContrasena');
    const recuperarContrasenaForm = document.getElementById('recuperarMyContrasenaForm');
    const formRecuperacion = document.getElementById('formMyRecuperacion');
    const emailRecuperarInput = document.getElementById('emailMyRecuperar');
    const mensajeRecuperacion = document.getElementById('mensajeMyRecuperacion');

    if (btnOlvideContrasena && recuperarContrasenaForm) {
        btnOlvideContrasena.addEventListener("click", () => {
            const isVisible = recuperarContrasenaForm.style.display === 'block';
            recuperarContrasenaForm.style.display = isVisible ? 'none' : 'block';
            if (mensajeRecuperacion) mensajeRecuperacion.textContent = "";
            if (emailRecuperarInput) emailRecuperarInput.value = '';
        });
    }

    if (formRecuperacion) { 
        formRecuperacion.addEventListener("submit", async (e) => {
            e.preventDefault();

            if (mensajeRecuperacion) mensajeRecuperacion.textContent = ""; 
            const email = emailRecuperarInput.value.trim();
            
            if (!email) {
                if (mensajeRecuperacion) {
                    mensajeRecuperacion.textContent = "Por favor, ingrese su correo electrónico.";
                    mensajeRecuperacion.style.color = "var(--color-warning, orange)";
                }
                return;
            }

            try {
                const response = await fetch('../CONTROLLER/solicitar_restablecimiento.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ email: email })
                });
                const result = await response.json();

                if (result.status === 'success') {
                    if (mensajeRecuperacion) {
                        mensajeRecuperacion.textContent = "✅ Si tu correo electrónico está registrado, recibirás un enlace para restablecer tu contraseña en breve.";
                        mensajeRecuperacion.style.color = "var(--color-success, green)";
                    }
                    if (emailRecuperarInput) emailRecuperarInput.value = '';
                } else {
                    if (mensajeRecuperacion) {
                        mensajeRecuperacion.textContent = "❌ Error: Hubo un problema al procesar tu solicitud. Por favor, inténtalo de nuevo más tarde.";
                        mensajeRecuperacion.style.color = "var(--color-error, red)";
                    }
                }
            } catch (error) {
                console.error("Error al recuperar contraseña:", error);
                if (mensajeRecuperacion) {
                    mensajeRecuperacion.textContent = "❌ Error de conexión al intentar recuperar contraseña. Revisa tu conexión a internet.";
                    mensajeRecuperacion.style.color = "var(--color-error, red)";
                }
            }
        });
    }

    // Inhabilitar cuenta
    const btnInhabilitar = document.getElementById('inhabilitarMyCuenta');
    if (btnInhabilitar) {
        btnInhabilitar.addEventListener('click', function() {
            if (confirm('¿Estás seguro de que quieres inhabilitar tu cuenta? Podrás reactivarla contactando a otro administrador.')) {
                const adminId = document.getElementById('editMyAdminId').value;
                
                fetch('../CONTROLLER/toggle_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: adminId,
                        tipo: 'administrador'
                    })
                })
                .then(r => r.json())
                .then(res => {
                    alert(res.message);
                    if (res.status === 'success') {
                        window.location.href = '../CONTROLLER/logout.php';
                    }
                })
                .catch(() => alert('Error al inhabilitar la cuenta'));
            }
        });
    }
}

// Funciones auxiliares
function showAlert(title, text, icon) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: icon,
            title: title,
            text: text,
            confirmButtonColor: '#667eea'
        });
    } else {
        alert(title + ': ' + text);
    }
}

function showModalMessage(element, message, type = 'success') {
    if (!element) return;
    
    element.textContent = message;
    element.className = `message-area visible ${type}`;
    setTimeout(() => {
        element.textContent = '';
        element.className = 'message-area';
    }, 5000);
}

// Asegúrate de que estas funciones estén disponibles (copiadas de script10.js)
function validarFortalezaContrasena(password) {
    const regex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.])[A-Za-z\d@$!%*?&.]{8,}$/;
    return regex.test(password);
}

function mostrarRequisitosContrasena() {
    return `La contraseña debe contener:
• Mínimo 8 caracteres
• Al menos una letra mayúscula
• Al menos una letra minúscula  
• Al menos un número
• Al menos un carácter especial (@$!%*?&.)`;
}

// --- Lógica para mostrar/ocultar contraseña (Toggle Password) ---
function setupPasswordToggle() {
    // Selecciona todos los iconos de visibilidad en la página
    const togglePasswordIcons = document.querySelectorAll('.toggle-password');

    togglePasswordIcons.forEach(icon => {
        icon.addEventListener('click', function () {
            // Usa el data-target para encontrar el input de contraseña asociado
            const targetId = this.getAttribute('data-target');
            const passwordInput = document.getElementById(targetId);

            if (passwordInput) {
                // 1. Toggle del atributo 'type' (password <-> text)
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);

                // 2. Toggle del icono (fa-eye <-> fa-eye-slash)
                this.classList.toggle('fa-eye'); // ojo abierto
                this.classList.toggle('fa-eye-slash'); // ojo tachado
            }
        });
    });
}