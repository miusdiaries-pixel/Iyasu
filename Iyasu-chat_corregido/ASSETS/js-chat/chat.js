const form = document.querySelector(".typing-area"),
inputField = form.querySelector(".input-field"),
sendBtn = form.querySelector("button"),
chatBox = document.querySelector(".chat-box");

form.onsubmit = (e) => {
    e.preventDefault();
}

inputField.focus();
inputField.onkeyup = () => {
    if(inputField.value != ""){
        sendBtn.classList.add("active");
    }else{
        sendBtn.classList.remove("active");
    }
}

sendBtn.onclick = () => {
    let message = inputField.value.trim();
    let incoming_id = document.querySelector(".incoming_id").value;
    
    // Validar que el mensaje no esté vacío
    if(message === "") {
        return;
    }
    
    let xhr = new XMLHttpRequest();
    // ✅ CORRECCIÓN DE RUTA: Ruta relativa desde /VIEW/vistas-chat/
    xhr.open("POST", "../../CONTROLLER/controlador-chat/agregar-chat.php", true); 
    
    xhr.onload = () => {
        if (xhr.readyState === XMLHttpRequest.DONE) {
            if (xhr.status === 200) {
                inputField.value = "";
                scrollToBottom();
                // console.log("Respuesta del servidor:", xhr.responseText); // Deja esto para debugging si quieres ver la respuesta de PHP
            } else {
                console.error("Error al enviar mensaje:", xhr.status);
            }
        }
    }
    
    xhr.onerror = function() {
        console.error("Error de conexión");
    }
    
    let params = "incoming_id=" + encodeURIComponent(incoming_id) + 
                 "&message=" + encodeURIComponent(message);
    
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xhr.send(params);
}

chatBox.onmouseenter = () => {
    chatBox.classList.add("active");
}

chatBox.onmouseleave = () => {
    chatBox.classList.remove("active");
}

setInterval(() => {
    let incoming_id = document.querySelector(".incoming_id").value;
    let xhr = new XMLHttpRequest();
    // ✅ CORRECCIÓN DE RUTA: Ruta relativa desde /VIEW/vistas-chat/
    xhr.open("POST", "../../CONTROLLER/controlador-chat/get-chat.php", true); 
    xhr.onload = () => {
      if(xhr.readyState === XMLHttpRequest.DONE){
          if(xhr.status === 200){
            let data = xhr.response;
            chatBox.innerHTML = data;
            if(!chatBox.classList.contains("active")){
                scrollToBottom();
              }
          }
      }
    }
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xhr.send("incoming_id=" + incoming_id);
}, 500);

function scrollToBottom() {
    chatBox.scrollTop = chatBox.scrollHeight;
}