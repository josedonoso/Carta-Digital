"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const nueva = document.getElementById("password_nueva");
    const confirmacion = document.getElementById("password_confirmacion");
    const mensaje = document.getElementById("password-coincidencia");

    if (!nueva || !confirmacion || !mensaje) {
        return;
    }

    function comprobarCoincidencia() {
        mensaje.classList.remove("coincide", "no-coincide");

        if (confirmacion.value === "") {
            mensaje.textContent = "";
            confirmacion.setCustomValidity("");
            return;
        }

        const coincide = nueva.value === confirmacion.value;
        mensaje.textContent = coincide ? "Las contraseñas coinciden." : "Las contraseñas no coinciden.";
        mensaje.classList.add(coincide ? "coincide" : "no-coincide");
        confirmacion.setCustomValidity(coincide ? "" : "Las contraseñas no coinciden.");
    }

    nueva.addEventListener("input", comprobarCoincidencia);
    confirmacion.addEventListener("input", comprobarCoincidencia);

    document.querySelectorAll(".password-toggle").forEach((toggle) => {
        const campo = document.getElementById(toggle.dataset.passwordTarget ?? "");

        if (!campo) {
            return;
        }

        toggle.addEventListener("click", () => {
            const mostrar = campo.type === "password";

            campo.type = mostrar ? "text" : "password";
            toggle.setAttribute("aria-pressed", String(mostrar));
            toggle.setAttribute("aria-label", mostrar ? "Ocultar contraseña" : "Mostrar contraseña");
            campo.focus({ preventScroll: true });
        });
    });
});
