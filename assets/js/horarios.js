"use strict";

(() => {
    const formulario = document.querySelector("[data-formulario-horario]");

    if (!formulario) return;

    const campos = {
        porAbrir: formulario.querySelector("[name='hora_por_abrir']"),
        apertura: formulario.querySelector("[name='hora_apertura']"),
        porCerrar: formulario.querySelector("[name='hora_por_cerrar']"),
        cierre: formulario.querySelector("[name='hora_cierre']")
    };

    const salidas = {
        porAbrir: document.querySelector("[data-rango='por-abrir']"),
        abierto: document.querySelector("[data-rango='abierto']"),
        porCerrar: document.querySelector("[data-rango='por-cerrar']"),
        cerrado: document.querySelector("[data-rango='cerrado']")
    };

    function minutos(hora) {
        const [horas, minutosHora] = String(hora).split(":").map(Number);
        return (horas * 60) + minutosHora;
    }

    function horaAnterior(hora) {
        const total = (minutos(hora) - 1 + 1440) % 1440;
        return `${String(Math.floor(total / 60)).padStart(2, "0")}:${String(total % 60).padStart(2, "0")}`;
    }

    function actualizarResumen() {
        const valores = Object.fromEntries(
            Object.entries(campos).map(([clave, campo]) => [clave, campo?.value || "00:00"])
        );

        salidas.porAbrir.textContent = `${valores.porAbrir} a ${horaAnterior(valores.apertura)}`;
        salidas.abierto.textContent = `${valores.apertura} a ${horaAnterior(valores.porCerrar)}`;
        salidas.porCerrar.textContent = `${valores.porCerrar} a ${horaAnterior(valores.cierre)}`;
        salidas.cerrado.textContent = `${valores.cierre} a ${horaAnterior(valores.porAbrir)}`;
    }

    Object.values(campos).forEach((campo) => campo?.addEventListener("input", actualizarResumen));
    actualizarResumen();
})();
