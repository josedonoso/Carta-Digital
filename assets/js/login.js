"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const password = document.getElementById("password");
    const toggle = document.querySelector(".password-toggle");

    if (!password || !toggle) {
        return;
    }

    toggle.addEventListener("click", () => {
        const mostrar = password.type === "password";

        password.type = mostrar ? "text" : "password";
        toggle.setAttribute("aria-pressed", String(mostrar));
        toggle.setAttribute("aria-label", mostrar ? "Ocultar contraseña" : "Mostrar contraseña");
        password.focus({ preventScroll: true });
    });
});
