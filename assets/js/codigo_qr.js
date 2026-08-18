"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const input = document.getElementById("url-carta");
    const canvas = document.getElementById("qr-canvas");
    const texto = document.getElementById("qr-url-texto");
    const generar = document.getElementById("generar-qr");
    const imprimir = document.getElementById("imprimir-qr");
    const descargar = document.getElementById("descargar-qr");

    function generarQr() {
        let url = input.value.trim();

        try {
            const direccion = new URL(url);
            direccion.pathname = direccion.pathname.replace(/\.php\/?$/i, "");
            url = direccion.toString();
            input.value = url;
        } catch {
            // reportValidity mostrara el error si la direccion no es valida.
        }

        if (!input.reportValidity() || typeof QRCode === "undefined") return;

        canvas.innerHTML = "";
        new QRCode(canvas, {
            text: url,
            width: 360,
            height: 360,
            margin: 2,
            colorDark: "#1d3027",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.H
        });
        const logoCentro = document.createElement("img");
        logoCentro.src = "../logo.png";
        logoCentro.alt = "";
        logoCentro.className = "qr-logo-centro";
        canvas.appendChild(logoCentro);
        texto.textContent = url;
    }

    generar.addEventListener("click", generarQr);
    input.addEventListener("keydown", (evento) => {
        if (evento.key === "Enter") {
            evento.preventDefault();
            generarQr();
        }
    });
    imprimir.addEventListener("click", () => window.print());
    descargar.addEventListener("click", async () => {
        const recurso = canvas.querySelector("canvas");
        const logoCentro = canvas.querySelector(".qr-logo-centro");

        if (!recurso) return;

        if (logoCentro && !logoCentro.complete) {
            await logoCentro.decode().catch(() => {});
        }

        const salida = document.createElement("canvas");
        salida.width = recurso.width;
        salida.height = recurso.height;
        const contexto = salida.getContext("2d");
        contexto.drawImage(recurso, 0, 0);

        if (logoCentro?.complete && logoCentro.naturalWidth > 0) {
            const caja = Math.round(salida.width * .22);
            const x = Math.round((salida.width - caja) / 2);
            const y = Math.round((salida.height - caja) / 2);

            contexto.save();
            contexto.beginPath();
            contexto.arc(
                salida.width / 2,
                salida.height / 2,
                caja / 2,
                0,
                Math.PI * 2,
            );
            contexto.fillStyle = "#fff";
            contexto.fill();
            contexto.lineWidth = Math.max(2, Math.round(caja * .035));
            contexto.strokeStyle = "#1d3027";
            contexto.stroke();
            contexto.clip();

            const margen = Math.round(caja * .16);
            const disponible = caja - margen * 2;
            const escala = Math.min(disponible / logoCentro.naturalWidth, disponible / logoCentro.naturalHeight);
            const ancho = logoCentro.naturalWidth * escala;
            const alto = logoCentro.naturalHeight * escala;
            contexto.drawImage(logoCentro, x + (caja - ancho) / 2, y + (caja - alto) / 2, ancho, alto);
            contexto.restore();
        }

        const enlace = document.createElement("a");
        enlace.download = "qr-carta-el-arriero.png";
        enlace.href = salida.toDataURL("image/png");
        enlace.click();
    });

    generarQr();
});
