"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const mensajeProductos = document.getElementById("mensaje-productos");

    if (mensajeProductos) {
        window.setTimeout(() => {
            mensajeProductos.remove();
        }, 10000);
    }

    const categoriaSelect = document.querySelector(
        'select[name="categoria_id"]',
    );

    const subcategoriaSelect = document.getElementById("subcategoria_id");

    if (!categoriaSelect || !subcategoriaSelect) {
        console.error(
            "No se encontraron los campos categoria_id o subcategoria_id.",
        );

        return;
    }

    const opcionSinSubcategoria = subcategoriaSelect.options[0].cloneNode(true);
    const opcionesSubcategorias = Array.from(subcategoriaSelect.options)
        .slice(1)
        .map((option) => option.cloneNode(true));

    function filtrarSubcategorias() {
        const categoriaId = categoriaSelect.value;
        const opcionesPermitidas = opcionesSubcategorias
            .filter((option) => option.dataset.categoria === categoriaId)
            .map((option) => option.cloneNode(true));

        subcategoriaSelect.replaceChildren(
            opcionSinSubcategoria.cloneNode(true),
            ...opcionesPermitidas,
        );
    }

    categoriaSelect.addEventListener("change", filtrarSubcategorias);

    filtrarSubcategorias();

    const buscador = document.getElementById("buscar-producto");
    const filtroCategoria = document.getElementById("filtrar-categoria");
    const filtroSubcategoria = document.getElementById("filtrar-subcategoria");
    const filtroVisibilidad = document.getElementById("filtrar-visibilidad");
    const filtroDisponibilidad = document.getElementById("filtrar-disponibilidad");
    const botonLimpiarFiltros = document.getElementById("limpiar-filtros");
    const filasProductos = Array.from(document.querySelectorAll(".producto-fila"));
    const sinResultados = document.getElementById("sin-resultados-filtros");
    const resultadoFiltros = document.getElementById("resultado-filtros");
    const claveFiltros = "admin-productos-filtros";
    const opcionTodasSubcategorias = filtroSubcategoria?.options[0]?.cloneNode(true);
    const opcionesFiltroSubcategorias = filtroSubcategoria
        ? Array.from(filtroSubcategoria.options)
            .slice(1)
            .map((opcion) => opcion.cloneNode(true))
        : [];

    try {
        const filtrosGuardados = JSON.parse(localStorage.getItem(claveFiltros) || "{}");
        if (buscador) buscador.value = filtrosGuardados.texto || "";
        if (filtroCategoria) filtroCategoria.value = filtrosGuardados.categoria || "";
        if (filtroSubcategoria) filtroSubcategoria.value = filtrosGuardados.subcategoria || "";
        if (filtroVisibilidad) filtroVisibilidad.value = filtrosGuardados.visibilidad || "";
        if (filtroDisponibilidad) filtroDisponibilidad.value = filtrosGuardados.disponibilidad || "";
    } catch (error) {
        localStorage.removeItem(claveFiltros);
    }

    function guardarFiltros() {
        localStorage.setItem(claveFiltros, JSON.stringify({
            texto: buscador?.value ?? "",
            categoria: filtroCategoria?.value ?? "",
            subcategoria: filtroSubcategoria?.value ?? "",
            visibilidad: filtroVisibilidad?.value ?? "",
            disponibilidad: filtroDisponibilidad?.value ?? "",
        }));
    }

    function actualizarFiltroSubcategorias() {
        if (!filtroSubcategoria || !opcionTodasSubcategorias) return;

        const categoria = filtroCategoria?.value ?? "";
        const valorAnterior = filtroSubcategoria.value;
        const opcionesPermitidas = categoria === ""
            ? []
            : opcionesFiltroSubcategorias
                .filter((opcion) => opcion.dataset.categoria === categoria)
                .map((opcion) => opcion.cloneNode(true));
        const subcategoriasDisponibles = opcionesPermitidas.length;
        const opcionInicial = opcionTodasSubcategorias.cloneNode(true);

        opcionInicial.textContent = categoria === ""
            ? "Seleccione una categoría"
            : subcategoriasDisponibles === 0
                ? "Sin subcategorías"
                : "Todas";

        filtroSubcategoria.replaceChildren(opcionInicial, ...opcionesPermitidas);

        filtroSubcategoria.disabled = categoria === "" || subcategoriasDisponibles === 0;

        if (
            !filtroSubcategoria.disabled
            && opcionesPermitidas.some((opcion) => opcion.value === valorAnterior)
        ) {
            filtroSubcategoria.value = valorAnterior;
        }
    }

    const normalizar = (texto) => texto
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .toLowerCase()
        .trim();

    function filtrarProductos() {
        const texto = normalizar(buscador?.value ?? "");
        const categoria = filtroCategoria?.value ?? "";
        const subcategoria = filtroSubcategoria?.value ?? "";
        const visibilidad = filtroVisibilidad?.value ?? "";
        const disponibilidad = filtroDisponibilidad?.value ?? "";
        let visibles = 0;

        filasProductos.forEach((fila) => {
            const coincideTexto = normalizar(fila.dataset.busqueda ?? "").includes(texto);
            const coincideCategoria = categoria === "" || fila.dataset.categoria === categoria;
            const subcategoriasFila = (fila.dataset.subcategorias ?? "").split(" ");
            const coincideSubcategoria = subcategoria === "" || subcategoriasFila.includes(subcategoria);
            const coincideVisibilidad = visibilidad === "" || fila.dataset.visible === visibilidad;
            const coincideDisponibilidad = disponibilidad === "" || fila.dataset.agotado === disponibilidad;
            const mostrar = coincideTexto && coincideCategoria && coincideSubcategoria
                && coincideVisibilidad && coincideDisponibilidad;

            fila.classList.toggle("d-none", !mostrar);
            visibles += mostrar ? 1 : 0;
        });

        sinResultados?.classList.toggle("d-none", visibles !== 0);

        if (resultadoFiltros) {
            resultadoFiltros.textContent = filasProductos.length
                ? `${visibles} de ${filasProductos.length} productos`
                : "";
        }
    }

    [buscador, filtroCategoria, filtroSubcategoria, filtroVisibilidad, filtroDisponibilidad].forEach((control) => {
        control?.addEventListener(control === buscador ? "input" : "change", () => {
            if (control === filtroCategoria) actualizarFiltroSubcategorias();
            guardarFiltros();
            filtrarProductos();
        });
    });

    botonLimpiarFiltros?.addEventListener("click", () => {
        if (buscador) buscador.value = "";
        if (filtroCategoria) filtroCategoria.value = "";
        if (filtroSubcategoria) filtroSubcategoria.value = "";
        if (filtroVisibilidad) filtroVisibilidad.value = "";
        if (filtroDisponibilidad) filtroDisponibilidad.value = "";

        actualizarFiltroSubcategorias();
        localStorage.removeItem(claveFiltros);
        filtrarProductos();
        buscador?.focus({ preventScroll: true });
    });

    actualizarFiltroSubcategorias();
    filtrarProductos();

    document.querySelectorAll(".formulario-visibilidad").forEach((formulario) => {
        formulario.addEventListener("submit", async (evento) => {
            evento.preventDefault();

            const fila = formulario.closest(".producto-fila");
            const boton = formulario.querySelector(".boton-visibilidad");
            const etiquetaEstado = fila?.querySelector(".etiqueta-visibilidad");

            if (!fila || !boton || !etiquetaEstado) return;

            boton.disabled = true;

            try {
                const respuesta = await fetch(formulario.action || window.location.href, {
                    method: "POST",
                    body: new FormData(formulario),
                    headers: { "X-Requested-With": "XMLHttpRequest" },
                });
                const resultado = await respuesta.json();

                if (!respuesta.ok || !resultado.ok) {
                    throw new Error("No se pudo cambiar la visibilidad.");
                }

                const activo = Number(resultado.activo) === 1;
                fila.dataset.visible = activo ? "1" : "0";
                etiquetaEstado.textContent = activo ? "Visible" : "Oculto";
                etiquetaEstado.classList.toggle("bg-success", activo);
                etiquetaEstado.classList.toggle("bg-danger", !activo);
                boton.textContent = activo ? "Ocultar" : "Mostrar";
            } catch (error) {
                window.alert(error.message || "No se pudo cambiar la visibilidad.");
            } finally {
                boton.disabled = false;
            }
        });
    });

    const imagenInput = document.getElementById("imagen-producto");
    const imagenPreview = document.getElementById("imagen-producto-preview");
    const imagenError = document.getElementById("imagen-producto-error");
    let imagenPreviewUrl = null;

    imagenInput?.addEventListener("change", () => {
        const archivo = imagenInput.files?.[0];

        imagenError.textContent = "";
        imagenInput.classList.remove("is-invalid");
        imagenPreview.classList.add("d-none");

        if (!archivo) return;

        if (!["image/jpeg", "image/png", "image/webp"].includes(archivo.type)) {
            imagenError.textContent = "Selecciona una imagen JPG, PNG o WEBP.";
            imagenInput.classList.add("is-invalid");
            imagenInput.value = "";
            return;
        }

        if (archivo.size > 5 * 1024 * 1024) {
            imagenError.textContent = "La imagen no puede superar los 5 MB.";
            imagenInput.classList.add("is-invalid");
            imagenInput.value = "";
            return;
        }

        if (imagenPreviewUrl) URL.revokeObjectURL(imagenPreviewUrl);
        imagenPreviewUrl = URL.createObjectURL(archivo);
        imagenPreview.src = imagenPreviewUrl;
        imagenPreview.classList.remove("d-none");
    });
});
