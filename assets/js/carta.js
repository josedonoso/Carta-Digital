const botones = document.querySelectorAll(".filtro-categoria");
const bloques = document.querySelectorAll(".bloque-categoria");
const temaSwitch = document.querySelector(".tema-switch");

if ("serviceWorker" in navigator) {
    navigator.serviceWorker.getRegistrations()
        .then((registros) => Promise.all(registros.map((registro) => registro.unregister())))
        .catch(() => {});
}

if ("caches" in window) {
    caches.keys()
        .then((nombres) => Promise.all(nombres.map((nombre) => caches.delete(nombre))))
        .catch(() => {});
}

function aplicarTema(tema) {
    const oscuro = tema === "dark";

    document.documentElement.dataset.theme = tema;
    temaSwitch.setAttribute("aria-pressed", String(oscuro));
    temaSwitch.setAttribute("aria-label", oscuro ? "Cambiar a modo claro" : "Cambiar a modo oscuro");
    temaSwitch.querySelector(".tema-switch-icono").textContent = oscuro ? "☀" : "☾";
    temaSwitch.querySelector(".tema-switch-texto").textContent = oscuro ? "Claro" : "Oscuro";
}

const temaGuardado = localStorage.getItem("tema-carta");
const temaInicial = temaGuardado || (window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light");

aplicarTema(temaInicial);

temaSwitch.addEventListener("click", () => {
    const nuevoTema = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
    localStorage.setItem("tema-carta", nuevoTema);
    aplicarTema(nuevoTema);
});

botones.forEach((boton) => {
    boton.addEventListener("click", function () {
        const categoriaSeleccionada = this.dataset.categoria;

        botones.forEach((b) => {
            b.classList.remove("btn-warning");
            b.classList.add("btn-outline-warning");
        });

        this.classList.remove("btn-outline-warning");
        this.classList.add("btn-warning");

        bloques.forEach((bloque) => {
            if (
                categoriaSeleccionada === "todas" ||
                bloque.dataset.categoria === categoriaSeleccionada
            ) {
                bloque.style.display = "block";
            } else {
                bloque.style.display = "none";
            }
        });
    });
});
