"use strict";

const botonGuardarPdf = document.getElementById("guardar-pdf");

if (botonGuardarPdf) {
    botonGuardarPdf.addEventListener("click", () => {
        window.print();
    });
}
