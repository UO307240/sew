"use strict";

class Formulario {
    constructor() {
        this.puntuacion = 0;
        this.dureza = "";
        this.descripcion = "";
        this.usuario = "";

        const boton = document.querySelector('form button[type="submit"]');
        boton.addEventListener("click", this.analizar.bind(this));
    }

    analizar(event) {
        const form = event.target.closest("form");

        if (!form.checkValidity()) {
            return;
        }

        event.preventDefault();

        this.puntuacion = 0;
        this.dureza = form.querySelector('input[name="dureza-etapa"]').value;
        this.descripcion = form.querySelector('textarea[name="descripcion-etapa"]').value;
        this.usuario = form.querySelector('input[name="nombre-participante"]').value;

        if (form.querySelector('input[name="num-etapa"]').value === "11") {
            this.puntuacion++;
        }

        if (form.querySelector('input[name="fecha-etapa"]').value === "2026-09-02") {
            this.puntuacion++;
        }

        if (form.querySelector('select[name="salida-etapa"]').value === "Cartagena") {
            this.puntuacion++;
        }

        if (form.querySelector('select[name="llegada-etapa"]').value === "Lorca") {
            this.puntuacion++;
        }

        const tipo = form.querySelector('input[name="tipo-etapa"]:checked');
        if (tipo !== null && tipo.value === "Llana") {
            this.puntuacion++;
        }

        const hito = form.querySelector('input[name="hito-etapa"]:checked');
        if (hito !== null && hito.value === "Puerto de montaña") {
            this.puntuacion++;
        }

        if (parseFloat(form.querySelector('input[name="longitud-etapa"]').value) === 153.8) {
            this.puntuacion++;
        }

        if (parseInt(form.querySelector('input[name="desnivel-etapa"]').value) === 1351) {
            this.puntuacion++;
        }

        this.calificar();
    }

    calificar() {
        const form = document.querySelector("form");

        const anterior = form.nextElementSibling;
        
        if (anterior !== null && anterior.tagName === "P") {
            anterior.remove();
        }

        const parrafo = document.createElement("p");
        parrafo.textContent = this.usuario + " has obtenido " + this.puntuacion +
            " puntos, la dureza que has asignado a la etapa es " + this.dureza +
            " y tu descripción " + this.descripcion;

        form.insertAdjacentElement("afterend", parrafo);
    }
}

const formulario = new Formulario();
