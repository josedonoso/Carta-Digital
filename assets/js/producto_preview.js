"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const boton = document.getElementById("vista-previa-producto");
    const formulario = boton?.closest("form");

    if (!boton || !formulario) return;

    const dialogo = document.createElement("dialog");
    dialogo.className = "preview-dialogo";
    dialogo.innerHTML = `
        <div class="preview-cabecera">
            <div><strong>Vista previa del producto</strong><small>Así se mostrará en la carta</small></div>
            <button type="button" aria-label="Cerrar">×</button>
        </div>
        <article class="preview-producto">
            <div class="preview-media">
                <img class="preview-imagen" alt="Vista previa del producto">
                <span class="preview-sin-imagen">Sin foto</span>
            </div>
            <div class="preview-contenido">
                <div class="preview-estados"></div>
                <h3></h3>
                <p class="preview-descripcion"></p>
                <div class="preview-etiquetas"></div>
                <p class="preview-alergenos" hidden><strong>Alérgenos:</strong> <span></span></p>
                <strong class="preview-precio"></strong>
            </div>
        </article>`;
    document.body.appendChild(dialogo);

    const imagen = dialogo.querySelector(".preview-imagen");
    const sinImagen = dialogo.querySelector(".preview-sin-imagen");
    let imagenTemporalUrl = null;
    dialogo.querySelector(".preview-cabecera button").addEventListener("click", () => dialogo.close());
    dialogo.addEventListener("click", (evento) => {
        if (evento.target === dialogo) dialogo.close();
    });

    boton.addEventListener("click", () => {
        const nombre = formulario.querySelector('[name="nombre"]')?.value.trim() || "Nombre del producto";
        const descripcion = formulario.querySelector('[name="descripcion"]')?.value.trim() || "Sin descripción.";
        const precio = Number(formulario.querySelector('[name="precio"]')?.value || 0);
        const archivo = formulario.querySelector('[name="imagen"]')?.files?.[0];
        const imagenActual = document.getElementById("imagen-preview");
        const eliminarImagen = formulario.querySelector('[name="eliminar_imagen"]')?.checked;
        const etiquetas = Array.from(formulario.querySelectorAll('[name="etiquetas[]"]:checked'));
        const caracteristicas = etiquetas.filter((item) => !item.value.startsWith("alergeno-"));
        const alergenos = etiquetas.filter((item) => item.value.startsWith("alergeno-"));
        const destacado = formulario.querySelector('[name="destacado"]')?.checked;
        const agotado = formulario.querySelector('[name="agotado"]')?.checked;

        dialogo.querySelector("h3").textContent = nombre;
        dialogo.querySelector(".preview-descripcion").textContent = descripcion;
        dialogo.querySelector(".preview-precio").textContent = precio > 0
            ? new Intl.NumberFormat("es-CL", { style: "currency", currency: "CLP", maximumFractionDigits: 0 }).format(precio)
            : "Consultar precio";
        dialogo.querySelector(".preview-etiquetas").innerHTML = caracteristicas
            .map((item) => `<span>${item.parentElement.textContent.trim()}</span>`).join("");
        dialogo.querySelector(".preview-estados").innerHTML = [
            destacado ? '<span class="preview-destacado">Destacado</span>' : "",
            agotado ? '<span class="preview-agotado">Agotado</span>' : "",
        ].join("");

        const bloqueAlergenos = dialogo.querySelector(".preview-alergenos");
        bloqueAlergenos.hidden = alergenos.length === 0;
        bloqueAlergenos.querySelector("span").textContent = alergenos
            .map((item) => item.parentElement.textContent.trim())
            .join(", ");

        if (imagenTemporalUrl) {
            URL.revokeObjectURL(imagenTemporalUrl);
            imagenTemporalUrl = null;
        }

        if (archivo) {
            imagenTemporalUrl = URL.createObjectURL(archivo);
            imagen.src = imagenTemporalUrl;
            imagen.hidden = false;
            sinImagen.hidden = true;
        } else if (!eliminarImagen && imagenActual?.getAttribute("src")) {
            imagen.src = imagenActual.src;
            imagen.hidden = false;
            sinImagen.hidden = true;
        } else {
            imagen.removeAttribute("src");
            imagen.hidden = true;
            sinImagen.hidden = false;
        }

        dialogo.showModal();
    });
});
