"use strict";

(() => {
    const measurementId = "G-KQQL1FWJ0Y";

    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function () {
        window.dataLayer.push(arguments);
    };

    // Medición analítica habilitada, sin publicidad ni personalización.
    window.gtag("consent", "default", {
        ad_storage: "denied",
        ad_user_data: "denied",
        ad_personalization: "denied",
        analytics_storage: "granted"
    });

    window.gtag("js", new Date());
    window.gtag("config", measurementId, {
        anonymize_ip: true,
        allow_google_signals: false,
        allow_ad_personalization_signals: false
    });

    let etiquetaCargada = false;

    function cargarEtiqueta() {
        if (etiquetaCargada) return;
        etiquetaCargada = true;

        const etiqueta = document.createElement("script");
        etiqueta.async = true;
        etiqueta.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(measurementId)}`;
        document.head.appendChild(etiqueta);
    }

    function programarCarga() {
        if ("requestIdleCallback" in window) {
            window.requestIdleCallback(cargarEtiqueta, { timeout: 1500 });
            return;
        }

        window.setTimeout(cargarEtiqueta, 750);
    }

    if (document.readyState === "complete") {
        programarCarga();
    } else {
        window.addEventListener("load", programarCarga, { once: true });
    }

    function registrarEvento(nombre, parametros = {}) {
        window.gtag("event", nombre, parametros);
    }

    document.addEventListener("DOMContentLoaded", () => {
        document.querySelector(".btn-ver-carta")?.addEventListener("click", () => {
            registrarEvento("abrir_carta", { origen: "portada" });
        });

        document.querySelectorAll(".btn-mapa").forEach((enlace) => {
            enlace.addEventListener("click", () => {
                registrarEvento("abrir_ubicacion", {
                    proveedor: enlace.dataset.mapa || "desconocido",
                    origen: "portada"
                });
            });
        });

        document.querySelector('a[href^="tel:"]')?.addEventListener("click", () => {
            registrarEvento("contactar_telefono", { origen: "portada" });
        });

        document.querySelectorAll(".red-social").forEach((enlace) => {
            enlace.addEventListener("click", () => {
                const red = enlace.dataset.red || "desconocida";

                if (red === "whatsapp") {
                    registrarEvento("contactar_whatsapp", {
                        origen: "portada"
                    });
                    return;
                }

                registrarEvento("abrir_red_social", {
                    red,
                    origen: "portada"
                });
            });
        });

        document.querySelectorAll(".filtro-categoria").forEach((boton) => {
            boton.addEventListener("click", () => {
                registrarEvento("seleccionar_categoria", {
                    categoria: boton.dataset.categoria || "desconocida"
                });
            });
        });
    });
})();
