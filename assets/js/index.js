"use strict";

(() => {
    const indicador = document.querySelector("[data-estado-local]");

    if (!indicador) return;

    const clasesEstado = [
        "estado-abierto",
        "estado-cerrado",
        "estado-por-cerrar",
        "estado-por-abrir"
    ];

    function minutosHora(hora) {
        const partes = String(hora).split(":").map(Number);

        if (
            partes.length !== 2
            || partes.some((parte) => !Number.isInteger(parte))
            || partes[0] < 0
            || partes[0] > 23
            || partes[1] < 0
            || partes[1] > 59
        ) {
            return 0;
        }

        return (partes[0] * 60) + partes[1];
    }

    const horario = {
        porAbrir: minutosHora(indicador.dataset.horaPorAbrir || "08:50"),
        apertura: minutosHora(indicador.dataset.horaApertura || "09:00"),
        porCerrar: minutosHora(indicador.dataset.horaPorCerrar || "19:46"),
        cierre: minutosHora(indicador.dataset.horaCierre || "20:00")
    };

    function minutosEnSantiago() {
        const partes = new Intl.DateTimeFormat("es-CL", {
            timeZone: "America/Santiago",
            hour: "2-digit",
            minute: "2-digit",
            hourCycle: "h23"
        }).formatToParts(new Date());

        const hora = Number(partes.find((parte) => parte.type === "hour")?.value ?? 0);
        const minuto = Number(partes.find((parte) => parte.type === "minute")?.value ?? 0);

        return (hora * 60) + minuto;
    }

    function obtenerEstado(minutos) {
        if (minutos >= horario.porAbrir && minutos < horario.apertura) {
            return { clase: "estado-por-abrir", texto: "Por abrir" };
        }

        if (minutos >= horario.porCerrar && minutos < horario.cierre) {
            return { clase: "estado-por-cerrar", texto: "Por cerrar" };
        }

        if (minutos >= horario.apertura && minutos < horario.porCerrar) {
            return { clase: "estado-abierto", texto: "Abierto" };
        }

        return { clase: "estado-cerrado", texto: "Cerrado" };
    }

    function actualizarEstado() {
        const estado = obtenerEstado(minutosEnSantiago());

        indicador.classList.remove(...clasesEstado);
        indicador.classList.add(estado.clase);
        indicador.textContent = estado.texto;
    }

    actualizarEstado();
    window.setInterval(actualizarEstado, 60_000);
})();
