document.addEventListener("DOMContentLoaded", function() {
    const messageInput = document.getElementById("message-input");
    const sendButton = document.getElementById("send-button");
    const messagesContainer = document.querySelector(".messages");
    const parejaLink = document.getElementById("pareja-link");
    const parejaImgContainer = document.getElementById("pareja-img-container");
    const parejaAvatar = document.getElementById("pareja-avatar");
    const modal = document.getElementById("myModal"); // Modal de Perfil
    const reportButton = document.getElementById("report-button");
    const blockButton = document.getElementById("block-button");
    const skipButton = document.getElementById("skip-button");
    
    // Elemento HTML que contiene los datos del usuario actual
    const myUserDataEl = document.getElementById("my-user-data");
    
    const myNickname = myUserDataEl.dataset.nickname; 
    const myPersonaje = myUserDataEl.dataset.personaje;
    const myId = myUserDataEl.dataset.id; 
    
    const modalParejaNickname = document.getElementById("modal-pareja-nickname");
    const modalParejaAvatar = document.getElementById("modal-pareja-avatar");
    const modalParejaDesde = document.getElementById("modal-pareja-desde");

    const reportModal = document.getElementById("reportModal"); // Modal de Reporte
    const reportForm = document.getElementById("reportForm");
    const otherReasonTextarea = document.getElementById("otherReason"); // Este se mantiene para la descripción
    
   // Botones de cerrar
// ⭐ CORRECCIÓN: Usar la clase correcta '.close-popup-btn'
const closeBtnProfile = document.querySelector("#myModal .close-popup-btn"); 
const closeReportButton = document.querySelector("#reportModal .close-button"); // Mantienes este si el modal de reporte usa '.close-button'

    let chatIntervalId = null;
    let busquedaIntervalId = null;
    let partnerData = null;
    let lastMessageCount = 0;
    
    // Ruta base a los archivos PHP del controlador
    const API_BASE_PATH = '../CONTROLLER/chat_api/';
    
    // FIX 404: CORRECCIÓN DE RUTA DE AVATAR Y ENCODING
    function getAvatarPath(personaje) {
        // Si el personaje es nulo, vacío o "NULL", usar la imagen predeterminada.
        if (!personaje || String(personaje).trim() === '' || String(personaje).toUpperCase() === 'NULL') {
            return '../ASSETS/IMG/Foto predeterminada.png'; 
        }
        
        // Asumiendo que el formato es "Perfil [Personaje].png"
        const basePath = '../ASSETS/IMG/Perfil';
        // EncodeURIComponent maneja espacios y caracteres especiales, clave para el 404.
        const encodedPersonaje = encodeURIComponent(String(personaje).trim());
        
        // Se añade el '%20' para el espacio explícito entre "Perfil" y el nombre.
        return `${basePath}%20${encodedPersonaje}.png`;
    }

// =========================================================================
    // Filtro de Contenido (NUEVO REQUERIMIENTO)
    // =========================================================================

    /**
     * Filtra el contenido del mensaje según reglas de ofensividad, info personal y spam.
     * @param {string} message - El texto del mensaje a validar.
     * @returns {string|null} - El tipo de error ('ofensivo', 'personal', 'spam') o null si es válido.
     */
    function filterMessageContent(message) {
        const lowerCaseMessage = message.toLowerCase();

        // 1. Filtro de Información Personal/Direcciones/Teléfonos/Cédulas (MUY RIGUROSO)
        const personalInfoPattern = new RegExp(
            // Nombres/Edades/Ubicación: "me llamo [word]", "tengo X años", "vivo en [word]"
            /(me llamo|mi nombre es|soy|mi edad es|tengo)\s+\w{3,}\s*(años)?|/ +
            /(vivo en|mi direccion es|ubicacion|residencia)\s+\w{3,}|/ +
            // Patrones de números: teléfono/cédula/documento (7 a 10 dígitos)
            /(\d{7,10}[\s-]?\d*)/.source + '|' + 
            // Palabras clave de contacto: "mi celu", "mi numero es", "dame tu", "contactame"
            /(mi celu|mi numero es|dame tu|contactame|mi cel|mi doc|mi cedula)/
        , 'i');
        
        if (personalInfoPattern.test(lowerCaseMessage)) {
            return 'personal';
        }

        // 2. Filtro de Spam/URLs y Redes Sociales (RIGUROSO)
        const socialMediaWords = ['instagram', 'facebook', 'twitter', 'tiktok', 'snapchat', 'whatsapp', 'telegram', 'discord', 'twich', 'ig', 'fb', 'yt'];
        const spamPattern = new RegExp(
            // URLs: http/https, www, o .com/.net/.org, etc.
            /(https?:\/\/|www\.|(?:\w+\.(?:com|net|org|es|io|co)))/i.source + '|' +
            // Nombres de usuario: @username, #hashtag (básico)
            /(@[a-z0-9_]{3,}|#[a-z0-9_]{3,})/i.source + '|' +
            // Palabras clave de Redes Sociales
            socialMediaWords.join('|')
        , 'i');

        if (spamPattern.test(lowerCaseMessage)) {
            return 'spam';
        }

        // 3. Filtro de Mensajes Ofensivos
        // **IMPORTANTE:** Esta lista debe ser extensa y gestionada por la app.
        const offensiveWords = ['puto', 'zorra', 'mierda', 'imbecil', 'idiota', 'estúpido', 'vete a la mierda', 'grosero', 'marica', 'coger', 'follar'];
        if (offensiveWords.some(word => lowerCaseMessage.includes(word))) {
            return 'ofensivo';
        }

        return null; // Mensaje válido
    }

    // =========================================================================
    // Inicialización y Comportamiento del Chat
    // =========================================================================

    // Carga los datos iniciales de la pareja si existen
    if (parejaLink && parejaLink.dataset.id) {
        partnerData = {
            id: parejaLink.dataset.id,
            nickname: parejaLink.dataset.nickname,
            personaje: parejaLink.dataset.personaje 
        };
        
        if (partnerData.id && partnerData.id === myId) {
            partnerData = null;
            startSearchingSession();
        } else {
            updateChatUI(partnerData);
            startChatSession();
        }
    } else {
        startSearchingSession();
    }

    async function buscarPareja() {
        if (partnerData) return; 

        try {
            const searchUrl = `${API_BASE_PATH}buscar_pareja.php`;
            const response = await fetch(searchUrl);

            if (response.status === 404) {
                 console.error("💥 ERROR CRÍTICO: El archivo buscar_pareja.php no se encontró (404).");
                 return;
            }
            
            const data = await response.json();
            
            if (data.status === 'success') {
                partnerData = {
                    id: data.pareja.id_invitado,
                    nickname: data.pareja.nickname,
                    personaje: data.pareja.personaje
                };
                if (partnerData.id === myId) {
                    partnerData = null; 
                    return;
                }

                clearInterval(busquedaIntervalId);
                busquedaIntervalId = null;
                updateChatUI(partnerData);
                startChatSession();
            } else if (data.status === 'waiting') {
                parejaLink.textContent = data.message;
            }
        } catch (error) {
            console.error("💥 ERROR CRÍTICO al buscar pareja (Revisar logs del servidor):", error);
        }
    }

    function resetChatState() {
        if (chatIntervalId) {
            clearInterval(chatIntervalId);
            chatIntervalId = null;
        }
        if (busquedaIntervalId) {
            clearInterval(busquedaIntervalId);
            busquedaIntervalId = null;
        }
        partnerData = null;
        lastMessageCount = 0;
        messagesContainer.innerHTML = '';
        parejaLink.textContent = "Buscando amigo...";
        parejaAvatar.src = getAvatarPath(null);
        parejaImgContainer.style.display = 'block';
        sendButton.disabled = true;
        messageInput.disabled = true;
        if (reportButton) reportButton.style.display = 'none';
        if (blockButton) blockButton.style.display = 'none';
        if (skipButton) skipButton.style.display = 'none';
    }

    function startSearchingSession() {
        if (busquedaIntervalId) return;
        resetChatState(); 
        buscarPareja(); 
        busquedaIntervalId = setInterval(buscarPareja, 5000); 
    }

    function startChatSession() {
        if (chatIntervalId) return;
        fetchMessages();
        chatIntervalId = setInterval(fetchMessages, 2000); 
    }

    function updateChatUI(pareja) {
        if (busquedaIntervalId) {
            clearInterval(busquedaIntervalId);
            busquedaIntervalId = null;
        }
        parejaLink.textContent = pareja.nickname;
        parejaLink.href = "#";
        parejaAvatar.src = getAvatarPath(pareja.personaje); 
        parejaAvatar.alt = pareja.personaje;
        parejaImgContainer.style.display = 'block';
        sendButton.disabled = false;
        messageInput.disabled = false;
        if (reportButton) reportButton.style.display = 'inline-block';
        if (blockButton) blockButton.style.display = 'inline-block';
        if (skipButton) skipButton.style.display = 'inline-block';
    }

    function addMessageToChat(message, isOutgoing) {
        const messageEl = document.createElement('div');
        messageEl.classList.add('message');
        messageEl.classList.add(isOutgoing ? 'outgoing' : 'incoming');
        
        const avatarPath = isOutgoing ? getAvatarPath(myPersonaje) : getAvatarPath(partnerData.personaje);
        const nicknameText = isOutgoing ? myNickname : (partnerData ? partnerData.nickname : 'Pareja');

        const contentEl = document.createElement('div');
        contentEl.classList.add('message-content');
        
        const nicknameEl = document.createElement('span');
        nicknameEl.classList.add('message-sender');
        nicknameEl.textContent = nicknameText;
        
        const textEl = document.createElement('p');
        textEl.textContent = message.text; 
        
        const avatarEl = document.createElement('img');
        avatarEl.classList.add('avatar');
        avatarEl.src = avatarPath;
        avatarEl.alt = nicknameText;

        contentEl.appendChild(nicknameEl);
        contentEl.appendChild(textEl);
        
        // El orden de los elementos asegura que el avatar y el mensaje se alineen correctamente
        if (isOutgoing) {
            messageEl.appendChild(contentEl);
            messageEl.appendChild(avatarEl);
        } else {
            messageEl.appendChild(avatarEl);
            messageEl.appendChild(contentEl);
        }

        messagesContainer.appendChild(messageEl);
        messagesContainer.scrollTop = messagesContainer.scrollHeight; 
    }
    
    async function fetchMessages() {
        // Asumiendo que partnerData se actualiza correctamente al emparejar
        // Esta línea es crucial: si no hay datos de pareja, no tiene sentido hacer polling.
        if (!partnerData || !partnerData.id) return; 
        
        try {
            // Asegúrate de que la variable API_BASE_PATH esté definida correctamente
            const response = await fetch(`${API_BASE_PATH}get_messages.php`);
            
            if (!response.ok) {
                 console.error("Error de red al obtener mensajes:", response.statusText);
                 // No hacer nada, pero dejar que se reintente en el siguiente intervalo
                 return;
            }
            
            const data = await response.json();

            // *** FIX CRÍTICO: Chequear el nuevo estado 'no_partner' ***
            if (data.status === 'no_partner') {
                 console.log("🚨 Desconexión automática detectada. Reiniciando búsqueda.");
                 
                 // Llama a las funciones que resetean la UI y comienzan a buscar
                 resetChatState(); 
                 startSearchingSession(); 
                 
                 // Es CRUCIAL detener la ejecución aquí para no procesar como mensaje
                 return; 
            }
            // *** FIN DEL FIX ***
            
            // El chequeo original 'error' con el mensaje de 'sin un companero' ya no debería ser necesario
            // si el nuevo status 'no_partner' funciona correctamente, pero lo eliminamos por limpieza.
            
            if (data.messages && data.messages.length > lastMessageCount) {
                const newMessages = data.messages.slice(lastMessageCount);
                newMessages.forEach(msg => {
                    if (partnerData) {
                        addMessageToChat(msg, msg.is_outgoing);
                    }
                });
                lastMessageCount = data.messages.length;
                // Opcional: Desplazar la ventana de chat hacia abajo
                // messagesContainer.scrollTop = messagesContainer.scrollHeight; 
            }
        } catch (error) {
            console.error("Error al obtener mensajes:", error);
        }
    }

    async function sendMessage() {
        const messageText = messageInput.value.trim();
        if (messageText === "" || !partnerData) return;

        // =====================================================================
        // ⭐ IMPLEMENTACIÓN DEL FILTRO DE MENSAJES (FRONTEND)
        // =====================================================================
        const filterError = filterMessageContent(messageText);

        if (filterError) {
            let errorMessage = '';
            switch (filterError) {
                case 'personal':
                    errorMessage = '⚠️ ¡Mensaje Bloqueado! No puedes enviar información personal (ej. tu nombre, edad, dirección o teléfono).';
                    break;
                case 'spam':
                    errorMessage = '🚫 ¡Mensaje Bloqueado! Detectamos contenido de spam o enlaces no permitidos.';
                    break;
                case 'ofensivo':
                    errorMessage = '❌ ¡Mensaje Bloqueado! El lenguaje ofensivo o las groserías están prohibidas.';
                    break;
            }
            alert(errorMessage);
            messageInput.value = ''; // Limpiar la caja de texto
            return; // Detener el envío
        }
        // =====================================================================

        sendButton.disabled = true;

        try {
            const response = await fetch(`${API_BASE_PATH}send_message.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ message: messageText })
            });

            const data = await response.json();

            // *** FIX CRÍTICO: Chequeo de desvinculación por intento de envío ***
            if (data.status === 'no_partner') {
                console.log("🚨 Envío fallido: El compañero ha roto la pareja.");
                alert("¡El chat ha terminado! Tu compañero ha roto la conexión.");
                
                // Forzar el reinicio de la UI y la búsqueda
                resetChatState(); 
                startSearchingSession(); 
                return; // Detener la ejecución
            }
            // *******************************************************************
            
            // Si el backend tiene un error de filtro (por seguridad)
            // ⭐ NUEVO MANEJO DE MENSAJES BLOQUEADOS POR EL SERVIDOR
            if (data.status === 'blocked') {
                alert(`⚠️ ¡Mensaje Bloqueado por el Servidor! Razón: ${data.reason}. El mensaje no se ha enviado. Escribiste: "${messageText}"`);
                messageInput.value = '';
                return;
            }
            // ⭐ FIN DE NUEVO MANEJO

            if (data.status === 'success') {
                messageInput.value = '';
                // Llama a fetchMessages() para actualizar la UI con el mensaje enviado
                fetchMessages(); 
            } else {
                // Muestra un error si no fue un caso de 'no_partner'
                alert('Error al enviar el mensaje: ' + data.message);
            }
        } catch (error) {
            console.error("Error al enviar mensaje:", error);
            alert('Error de red al intentar enviar el mensaje.');
        } finally {
            sendButton.disabled = false;
        }
    }

    async function fetchPartnerProfile(id) {
        try {
            const response = await fetch(`${API_BASE_PATH}obtener_perfil_pareja.php?id_pareja=${id}`);
            if (response.status === 404) {
                console.error("💥 ERROR CRÍTICO: El archivo obtener_perfil_pareja.php no se encontró (404).");
                return null;
            }
            const data = await response.json();
            if (data.status === 'success') {
                return data;
            }
        } catch (error) {
            console.error("Error al obtener perfil de pareja:", error);
        }
        return null;
    }

    async function showPartnerModal() {
        if (partnerData && partnerData.id && partnerData.id !== myId) {
            const profileData = await fetchPartnerProfile(partnerData.id);

            if (profileData && profileData.status === 'success') {
                const ingresoDate = new Date(profileData.fecha_ingreso);
                const formattedDate = ingresoDate.toLocaleDateString('es-ES', { 
                    year: 'numeric', month: 'long', day: 'numeric', 
                    hour: '2-digit', minute: '2-digit' 
                });
                
                modalParejaNickname.textContent = profileData.nickname;
                modalParejaAvatar.src = getAvatarPath(profileData.personaje);
                modalParejaDesde.textContent = `Desde: ${formattedDate}`;
                
                // Usar 'flex' para centrar el modal
                modal.style.display = "flex";
            } else {
                alert("No se pudo obtener el perfil de la pareja.");
            }
        } else {
            console.log("Clic ignorado: No hay pareja asignada.");
        }
    }

    // FIX 500: Lógica robusta para gestionar acciones (bloqueo/reporte/skip)
    async function gestionarAccion(tipoAccion, datosAdicionales = {}) {
        if (!partnerData || !partnerData.id || partnerData.id == myId) {
            alert("No hay un compañero válido. Reiniciando búsqueda.");
            resetChatState(); 
            startSearchingSession(); 
            return;
        }

        try {
            const response = await fetch(`${API_BASE_PATH}gestionar_bloqueo_reporte.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    tipo: tipoAccion, // Envía 'block', 'skip' o 'report'
                    id_pareja: partnerData.id,
                    ...datosAdicionales
                })
            });

            if (response.status === 404) {
                console.error("💥 ERROR CRÍTICO: El archivo gestionar_bloqueo_reporte.php no se encontró (404).");
                alert("Error de conexión con el servidor (404).");
                return;
            }
            
            // FIX 500: Leer la respuesta como texto para manejar el Internal Server Error
            const responseText = await response.text();
            
            try {
                const data = JSON.parse(responseText);

                if (data.status === 'success') {
                    alert(`¡Acción de ${tipoAccion} completada con éxito! Buscando nueva pareja...`);
                    resetChatState();
                    startSearchingSession();
                } else {
                    // Si la respuesta es JSON de error
                    alert(`Error al realizar la acción de ${tipoAccion}: ` + (data.message || responseText));
                    // NO reinicia la sesión si es un error controlable, pero se asume que la acción rompe la pareja.
                    resetChatState();
                    startSearchingSession();
                }
            } catch (jsonError) {
                // Si el JSON falla, es el error 500 que reportas (PHP fallando antes de enviar el JSON)
                console.error(`Error de JSON. Respuesta cruda del servidor (Posible 500/Advertencia PHP): ${responseText}`, jsonError);
                alert(`Error CRÍTICO: La respuesta del servidor no es JSON válido. Probablemente un error de PHP (500). Verifica el log del servidor.`);
                // Forzamos el reinicio porque el error es irrecuperable en el chat.
                resetChatState();
                startSearchingSession();
            }

        } catch (error) {
            console.error(`Error de red al gestionar la acción de ${tipoAccion}:`, error);
            alert(`Error de red: ${error.message}. Reiniciando...`);
            resetChatState();
            startSearchingSession();
        }
    }

    // =========================================================================
    // Manejo de Eventos
    // =========================================================================

    sendButton.addEventListener("click", sendMessage);

    messageInput.addEventListener("keypress", function(event) {
        if (event.key === "Enter") {
            event.preventDefault();
            sendMessage();
        }
    });

    // Abrir modal de perfil al hacer clic en imagen o nombre
    if (parejaImgContainer) {
        parejaImgContainer.addEventListener("click", showPartnerModal);
    }

    if (parejaLink) {
        parejaLink.addEventListener("click", (e) => {
            e.preventDefault();
            showPartnerModal();
        });
    }

// Botón de reportar (muestra el modal)
    if (reportButton) { 
        reportButton.addEventListener("click", () => {
            if (!partnerData || !partnerData.id || partnerData.id == myId) {
                alert("No hay un compañero válido para reportar. Reiniciando búsqueda.");
                return;
            }
            reportModal.style.display = "flex";
            // ⭐ CAMBIO: El textarea se mantiene VISIBLE (si el CSS lo permite)
            // otherReasonTextarea.style.display = 'block'; // NO necesario si es visible por defecto
            otherReasonTextarea.required = false; 
            otherReasonTextarea.value = ''; 
            otherReasonTextarea.placeholder = 'Describe el motivo (Opcional)...'; // Nuevo placeholder
            document.querySelectorAll('input[name="reason"]').forEach(radio => radio.checked = false);
        });
    }

    // FIX BLOQUEAR: Llama a gestionarAccion con 'block'
    if (blockButton) {
        blockButton.addEventListener("click", async () => {
            if (partnerData && confirm(`¿Estás seguro de que quieres BLOQUEAR a ${partnerData.nickname}? Esto terminará el chat y no podrán volver a emparejarse.`)) {
                 await gestionarAccion('block'); 
            }
        });
    }

    // Botón de saltar/romper pareja
    if (skipButton) {
        skipButton.addEventListener("click", async () => {
            if (!partnerData || !confirm("¿Quieres saltar a este compañero? Se buscará una nueva pareja.")) {
                return;
            }
            await gestionarAccion('skip');
        });
    }
    
    // ⭐ INICIO DEL CAMBIO: Toggle de la caja de texto "Otro" en el modal de reporte
// ⭐ Toggle de la caja de texto "Otro" en el modal de reporte (SIEMPRE VISIBLE, REQUERIDO SOLO PARA 'OTRO')
    document.querySelectorAll('input[name="reason"]').forEach(radio => {
        radio.addEventListener('change', (e) => {
            if (e.target.value === 'otro') {
                // otherReasonTextarea.style.display = 'block'; // Ya no es necesario
                otherReasonTextarea.required = true;
                otherReasonTextarea.placeholder = 'Describe OBLIGATORIAMENTE el motivo...';
            } else {
                // otherReasonTextarea.style.display = 'block'; // Ya no es necesario
                otherReasonTextarea.required = false;
                otherReasonTextarea.placeholder = 'Describe el motivo (Opcional)...';
            }
        });
    });

    // Enviar formulario de reporte
    if (reportForm) {
        reportForm.addEventListener("submit", (e) => {
            e.preventDefault();
            const reason = document.querySelector('input[name="reason"]:checked');
            // Renombrado a 'otherReason' como se llama en el textarea
            const otherReason = otherReasonTextarea.value.trim(); 

            if (!reason) {
                alert("Por favor, selecciona un motivo para el reporte.");
                return;
            }

            const reasonValue = reason.value;

            // ⭐ VALIDACIÓN CRÍTICA: La descripción es OBLIGATORIA SOLO si se elige 'otro'
            if (reasonValue === 'otro' && otherReason === '') {
                alert("Por favor, describe el motivo del reporte, es obligatorio para la opción 'Otro'.");
                return;
            }
            // FIN DE VALIDACIÓN CRÍTICA ⭐

            const datosAdicionales = {
                reason: reasonValue, // motivo (inapropiado, ofensivo, otro, etc.)
                otherReason: otherReason // contenido del textarea (opcional/obligatorio)
            };
            
            gestionarAccion('report', datosAdicionales);
            
            reportModal.style.display = "none";
            reportForm.reset();
            // Restablecer el estado inicial del textarea al cerrar
            otherReasonTextarea.required = false;
            otherReasonTextarea.placeholder = 'Describe el motivo...'; 
            otherReasonTextarea.value = '';
        });
    }
    // FIN DEL CAMBIO ⭐

    // Cierre de Modales
    if (closeBtnProfile) {
        closeBtnProfile.addEventListener("click", () => {
            modal.style.display = "none";
        });
    }

    if (closeReportButton) {
        closeReportButton.addEventListener("click", () => {
            reportModal.style.display = "none";
             // Restablecer el estado inicial del textarea al cerrar
            if (reportForm) reportForm.reset(); 
            if (otherReasonTextarea) {
                otherReasonTextarea.required = false;
                otherReasonTextarea.placeholder = 'Describe el motivo...';
                otherReasonTextarea.value = '';
            }
        });
    }

// Cerrar modales al hacer clic fuera
    window.addEventListener("click", (event) => {
        if (event.target === modal) {
            modal.style.display = "none";
        }
        if (event.target === reportModal) {
            reportModal.style.display = "none";
            if (reportForm) reportForm.reset(); 
            if (otherReasonTextarea) {
                // Restablecer el estado inicial del textarea al cerrar
                otherReasonTextarea.required = false;
                otherReasonTextarea.placeholder = 'Describe el motivo...';
                otherReasonTextarea.value = '';
            }
        }
    });

    // =========================================================================
    // ⭐ Solución "Poor Man's Cron": Ejecutar la limpieza automáticamente ⭐
    // =========================================================================

    /**
     * Llama al script de limpieza de invitados en el servidor cada 5 minutos (300s).
     * Esto asegura que la tarea de fondo se ejecute siempre que un cliente esté activo.
     */
    async function runCleanupScript() {
        // La ruta asume que limpiar_invitados.php está en la misma carpeta que las APIs de chat.
        const cleanupUrl = `${API_BASE_PATH}limpiar_invitados.php`; 
        
        try {
            // Usamos POST para evitar problemas de caché del navegador
            const response = await fetch(cleanupUrl, {
                method: 'POST' 
            });

            if (response.ok) {
                console.log("✅ Limpieza de invitados ejecutada con éxito.");
            } else {
                console.error(`❌ Error HTTP al ejecutar limpieza: ${response.status} ${response.statusText}`);
            }
        } catch (error) {
            console.error("❌ Error de red al intentar ejecutar el script de limpieza:", error);
        }
    }

    // Intervalo de 5 minutos (300000 ms) para ejecutar la limpieza.
    const cleanupIntervalId = setInterval(runCleanupScript, 300000); 
    
    // Ejecutar inmediatamente al cargar la página.
    runCleanupScript(); 

    console.log("🚀 Poor Man's Cron iniciado para limpiar_invitados.php (cada 5 minutos).");
}); // <--- ¡AQUÍ ES DONDE DEBE CERRAR!