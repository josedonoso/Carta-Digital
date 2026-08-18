"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const formulario = document.querySelector('form[enctype="multipart/form-data"]');
    const categoriaSelect = document.getElementById("categoria_id");
    const subcategoriaSelect = document.getElementById("subcategoria_id");
    const imagenInput = document.getElementById("imagen");
    const imagenPreview = document.getElementById("imagen-preview");
    const imagenError = document.getElementById("imagen-error");
    const sinImagen = document.getElementById("sin-imagen");
    const maximoImagen = 5 * 1024 * 1024;
    const tiposPermitidos = ["image/jpeg", "image/png", "image/webp"];
    let formularioEnviado = false;
    let previewUrl = null;

    if (!categoriaSelect || !subcategoriaSelect) {
        console.error(
            "No se encontraron los campos de categoría y subcategoría.",
        );

        return;
    }

    const subcategoriaInicial = subcategoriaSelect.dataset.seleccionada ?? "";
    const opcionSinSubcategoria = subcategoriaSelect.options[0].cloneNode(true);
    const opcionesSubcategorias = Array.from(subcategoriaSelect.options)
        .slice(1)
        .map((option) => option.cloneNode(true));

    function filtrarSubcategorias(mantenerSeleccion = false) {
        const categoriaId = categoriaSelect.value;
        const opcionesPermitidas = opcionesSubcategorias
            .filter((option) => option.dataset.categoria === categoriaId)
            .map((option) => option.cloneNode(true));

        subcategoriaSelect.replaceChildren(
            opcionSinSubcategoria.cloneNode(true),
            ...opcionesPermitidas,
        );

        if (mantenerSeleccion && subcategoriaInicial !== "0") {
            const opcionInicial = subcategoriaSelect.querySelector(
                `option[value="${subcategoriaInicial}"]`,
            );

            if (opcionInicial) {
                subcategoriaSelect.value = subcategoriaInicial;
                return;
            }
        }

        subcategoriaSelect.value = "";
    }

    categoriaSelect.addEventListener("change", () => {
        filtrarSubcategorias(false);
    });

    filtrarSubcategorias(true);

    if (imagenInput && imagenPreview && imagenError) {
        imagenInput.addEventListener("change", () => {
            const archivo = imagenInput.files?.[0];

            imagenError.textContent = "";
            imagenInput.classList.remove("is-invalid");

            if (!archivo) {
                return;
            }

            if (!tiposPermitidos.includes(archivo.type)) {
                imagenError.textContent = "Selecciona una imagen JPG, PNG o WEBP.";
                imagenInput.classList.add("is-invalid");
                imagenInput.value = "";
                return;
            }

            if (archivo.size > maximoImagen) {
                imagenError.textContent = "La imagen no puede superar los 5 MB.";
                imagenInput.classList.add("is-invalid");
                imagenInput.value = "";
                return;
            }

            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
            }

            previewUrl = URL.createObjectURL(archivo);
            imagenPreview.src = previewUrl;
            imagenPreview.classList.remove("d-none");
            sinImagen?.classList.add("d-none");
        });
    }

    if (formulario) {
        formulario.addEventListener("submit", () => {
            formularioEnviado = true;
        });

        window.addEventListener("beforeunload", (event) => {
            if (formularioEnviado) {
                return;
            }

            const hayArchivo = imagenInput?.files?.length > 0;
            const modificado = hayArchivo || Array.from(formulario.elements).some((campo) => {
                if (!(campo instanceof HTMLInputElement || campo instanceof HTMLSelectElement || campo instanceof HTMLTextAreaElement)) {
                    return false;
                }

                if (campo.type === "checkbox" || campo.type === "radio") {
                    return campo.checked !== campo.defaultChecked;
                }

                if (campo instanceof HTMLSelectElement) {
                    return Array.from(campo.options).some((opcion) => opcion.selected !== opcion.defaultSelected);
                }

                return campo.value !== campo.defaultValue;
            });

            if (modificado) {
                event.preventDefault();
            }
        });
    }
});
