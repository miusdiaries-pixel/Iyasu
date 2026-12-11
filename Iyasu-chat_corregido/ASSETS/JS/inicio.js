document.getElementById("login-form").addEventListener("submit", function(e) {
    const tipo = document.getElementById("tipoDocumento").value;
    const doc = document.getElementById("numeroDocumento").value.trim();
    const pass = document.getElementById("password").value;

    // A. Check for empty fields first.
    if (!tipo || !doc || !pass) {
        e.preventDefault();
        alert("Por favor, complete todos los campos.");
        return;
    }

    // B. Validate document number format and length.
    // The pattern now enforces a length between 5 and 15 digits.
    const docPattern = /^[0-9]{5,15}$/;
    if (!docPattern.test(doc)) {
        e.preventDefault();
        alert("El número de documento no es válido. Debe tener entre 5 y 15 dígitos numéricos.");
        return;
    }

    // C. Validate password length. A minimum of 8 characters is a standard for security.
    if (pass.length < 8) {
        e.preventDefault();
        alert("La contraseña debe tener al menos 8 caracteres.");
        return;
    }
});