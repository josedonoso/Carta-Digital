"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const categoriaSelect = document.getElementById("categoria_id");

    const padreSelect = document.getElementById("subcategoria_padre_id");

    if (!categoriaSelect || !padreSelect) {
        console.error(
            "No se encontraron los campos de categoría o subcategoría padre.",
        );

        return;
    }

    const padreInicial = padreSelect.dataset.seleccionada ?? "0";
    const opcionSinPadre = padreSelect.options[0].cloneNode(true);
    const opcionesPadre = Array.from(padreSelect.options)
        .slice(1)
        .map((option) => option.cloneNode(true));

    function filtrarPadres(mantenerSeleccion = false) {
        const categoriaId = categoriaSelect.value;
        const opcionesPermitidas = opcionesPadre
            .filter((option) => option.dataset.categoria === categoriaId)
            .map((option) => option.cloneNode(true));

        padreSelect.replaceChildren(
            opcionSinPadre.cloneNode(true),
            ...opcionesPermitidas,
        );

        if (mantenerSeleccion && padreInicial !== "0") {
            const opcionInicial = padreSelect.querySelector(
                `option[value="${padreInicial}"]`,
            );

            if (opcionInicial) {
                padreSelect.value = padreInicial;
                return;
            }
        }

        padreSelect.value = "";
    }

    categoriaSelect.addEventListener("change", () => {
        filtrarPadres(false);
    });

    filtrarPadres(true);
});
