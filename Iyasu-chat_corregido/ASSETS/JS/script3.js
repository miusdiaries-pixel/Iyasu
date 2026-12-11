// ======================================================================================
// 1) Función para Generar Nickname Aleatorio (se deja igual)
// ======================================================================================
function generarNickname() {
    const palabras = [
        "Ágil", "Astuto", "Aventurero", "Brillante", "Calmado", "Cauteloso", "Compasivo", "Creativo",
        "Curioso", "Decidido", "Despierto", "Diligente", "Discreto", "Divertido", "Elocuente",
        "Energético", "Entusiasta", "Feliz", "Firme", "Flexible", "Formal", "Fresco", "Generoso",
        "Gentil", "Gracioso", "Honesto", "Ingenioso", "Íntegro", "Intrépido", "Justo", "Leal",
        "Limpio", "Lógico", "Natural", "Paciente", "Pasional", "Persistente", "Práctico",
        "Radiante", "Rápido", "Realista", "Reflexivo", "Resuelto", "Respetuoso", "Sabio", "Seguro",
        "Sereno", "Sincero", "Sociable", "Solidario", "Tenaz", "Tierno", "Tolerante", "Valiente",
        "Versátil", "Vibrante", "Vivaz", "Voluntario", "Zeloso", "Adaptable", "Afectuoso", "Agradable",
        "Alegre", "Amable", "Ambicioso", "Analítico", "Apasionado", "Aplicado", "Armonioso",
        "Asertivo", "Atento", "Audaz", "Auténtico", "Bondadoso", "Carismático", "Colaborativo",
        "Confiado", "Consciente", "Constante", "Constructivo", "Contento", "Cooperativo", "Cordial",
        "Cortés", "Crítico", "Cuidadoso", "Culto", "Decente", "Delicado", "Determinado", "Devoto",
        "Dinámico", "Diplomático", "Distinguido", "Docto", "Educado", "Eficaz", "Eficiente", "Elegante",
        "Emocional", "Empático", "Encantador", "Encendido", "Enérgico", "Entregado", "Equilibrado",
        "Esforzado", "Espontáneo", "Estético", "Estudioso", "Exitoso", "Exquisito", "Famoso", "Fantástico",
        "Fascinante", "Ferviente", "Fiel", "Filosófico", "Fino", "Flexible", "Foco", "Formal", "Franco",
        "Fraternal", "Fuerte", "Genial", "Genuino", "Gentil", "Glorioso", "Grato", "Grande", "Hábil",
        "Harmonioso", "Heroico", "Hilarante", "Histórico", "Honrado", "Humilde", "Ilustre", "Imaginativo",
        "Imparcial", "Impecable", "Importante", "Impulsivo", "Inclusivo", "Independiente", "Íntegro",
        "Inspirado", "Instruido", "Inteligente", "Intenso", "Interesante", "Intuitivo", "Inventivo",
        "Justiciero", "Liberal", "Líder", "Limpio", "Listo", "Lógico", "Luminoso", "Maduro", "Magnánimo",
        "Magnífico", "Meticuloso", "Modesto", "Motivado", "Natural", "Noble", "Notable", "Objetivo",
        "Observador", "Optimista", "Ordenado", "Organizado", "Original", "Paciente", "Pacífico",
        "Perceptivo", "Perseverante", "Persuasivo", "Pleno", "Popular", "Positivo", "Potente",
        "Preciso", "Predispuesto", "Preparado", "Proactivo", "Productivo", "Profundo", "Prolijo",
        "Prominente", "Próspero", "Prudente", "Puntual", "Radiante", "Razonable", "Realista",
        "Refinado", "Respetado", "Responsable", "Reverente", "Rico", "Rítmico", "Sabio", "Sagaz",
        "Saludable", "Satisfecho", "Sensible", "Sensitivo", "Simpático", "Sincero", "Singular",
        "Sobrio", "Sociable", "Sofisticado", "Solidario", "Soñador", "Sonriente", "Sorprendente",
        "Sosegado", "Sutil", "Talentoso", "Temerario", "Temperamental", "Tierno", "Tolerante",
        "Trabajador", "Transparente", "Tranquilo", "Triunfador", "Triunfante", "Unico", "Valeroso",
        "Vasto", "Veloz", "Venerable", "Vibrante", "Victorioso", "Vigilante", "Virtuoso", "Visionario",
        "Vital", "Vivo", "Voluntarioso", "Zeloso", "Ínclito", "Hábil", "Activo", "Prudente", "Ánimo",
        "Exacto", "Genio", "Radiante", "Puro", "Lúcido", "Grácil", "Sabroso", "Artístico", "Campeón",
        "Sano", "Encantado", "Inspirador", "Rico", "Espiritual", "Fuerte", "Espléndido", "Eminente",
        "Ídolo", "Leal", "Filántropo", "Entregado", "Lúcido", "Limpio", "Constante", "Notorio",
        "Reflexivo", "Sublime", "Perspicaz", "Satisfecho", "Razonable", "Justo", "Emprendedor",
        "Atento", "Estable", "Apacible", "Cauto", "Humano", "Sensato", "Altruista", "Luminoso",
        "Resplandeciente", "Intuitivo", "Persuasivo", "Atrevido", "Fructífero", "Tenaz", "Digno",
        "Inquebrantable", "Persistente", "Innovador", "Armónico", "Visionario", "Confiable",
        "Inolvidable", "Fértil", "Radiante", "Carismático", "Enriquecedor", "Estimulante", "Aventajado",
        "Flexible", "Animado", "Celestial", "Moderado", "Paciente", "Benigno", "Activo", "Apto",
        "Concentrado", "Satisfecho", "Elevado", "Intacto", "Vivaz", "Sincero", "Invicto", "Establecido",
        "Sereno", "Cercano", "Benévolo", "Lúcido", "Paciente", "Seguro", "Compuesto", "Decidido",
        "Ordenado", "Atinado", "Acierto", "Eficiente", "Presto", "Animado", "Agradecido", "Idealista",
        "Enfocado", "Serio", "Íntegro", "Despierto", "Observador", "Sabio", "Optimista", "Espabilado",
        "Claro", "Encantador", "Brillante", "Cálido", "Abierto", "Perspicaz", "Afortunado", "Confiado",
        "Refinado", "Razonado", "Estudioso", "Soñador", "Justo", "Sano", "Talentoso", "Experto",
        "Valioso", "Inmenso", "Minucioso", "Objetivo", "Gentil", "Entusiasta", "Bondadoso", "Creativo",
        "Cuidadoso", "Vigoroso", "Eterno", "Dedicado", "Cálido", "Paciente", "Natural", "Amigable",
        "Venerado", "Sincero", "Activo", "Sociable", "Agradable", "Pacífico", "Respetado"
    ];

    const palabra = palabras[Math.floor(Math.random() * palabras.length)];
    document.getElementById("nickname").value = `#Pingüino${palabra}`;
}

// ======================================================================================
// 2) Al cargar la página: Configuramos selección de pingüino y validación
// ======================================================================================
document.addEventListener('DOMContentLoaded', () => {
    // ——— 2.1 — Referencias a elementos del DOM ———
    const cards            = document.querySelectorAll(".card");
    const inputPersonaje   = document.getElementById("personajeSeleccionado");
    const registerButton   = document.querySelector('.register');
    const nicknameInput    = document.getElementById('nickname');
    const edadInput        = document.getElementById('edad');
    const termsCheckbox    = document.getElementById('terms-checkbox');

    // ——— 2.2 — Selección de pingüino con clic ———
    cards.forEach(card => {
        card.addEventListener("click", () => {
            // Quitamos la clase “seleccionado” de todas
            cards.forEach(c => c.classList.remove("seleccionado"));

            // Añadimos “seleccionado” a la que clicamos
            card.classList.add("seleccionado");

            // Guardamos el nombre del personaje en el input hidden
            inputPersonaje.value = card.dataset.personaje;
        });
    });

    // ——— 2.3 — Validación de formulario al hacer clic en “Ingresar” ———
    registerButton.addEventListener('click', (event) => {
    const errores = [];

        // 1) Nickname
            if (!nicknameInput.value.trim()) {
            errores.push("Por favor, genera un nickname.");
        }

        // 2) Edad
        if (!edadInput.value || edadInput.value < 13 || edadInput.value > 99) {
            errores.push("Por favor, ingresa una edad válida (entre 13 y 99 años).");
        }

        // 3) Personaje
        if (!inputPersonaje.value) {
            errores.push("Por favor, selecciona un personaje.");
        }

        // 4) Términos y condiciones
        if (!termsCheckbox.checked) {
            errores.push("Debes aceptar los términos y condiciones.");
        }

        if (errores.length > 0) {
        event.preventDefault(); // ⚠️ Solo si hay errores se evita el envío
        alert(errores.join("\n"));

    }});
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