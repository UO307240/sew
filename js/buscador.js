"use strict";

class Buscador {

    constructor() {
        const lupa = document.querySelector("search label img");
        const entrada = document.querySelector("search input");

        lupa.addEventListener("click", this.buscar.bind(this));

        entrada.addEventListener("keypress", (evento) => {
            if (evento.key === "Enter") {
                this.buscar();
            }
        });
    }

    buscar() {
        this.limpiar_busqueda();

        const resultados = [];
        const texto = document.querySelector("search input").value.trim();

        if (texto === "") {
            return;
        }

        const textoEscapado = texto.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
        const regexp = new RegExp(textoEscapado, "gi");

        const recorrido = document.createTreeWalker(document.querySelector("body"), NodeFilter.SHOW_TEXT);

        let node = recorrido.nextNode();

        while (node !== null) {
            regexp.lastIndex = 0;
            if (regexp.test(node.textContent)) {
                resultados.push(node);
            }
            node = recorrido.nextNode();
        }

        resultados.forEach((node) => {
            const new_text = node.textContent.replaceAll(regexp, "<mark>$&</mark>");

            const plantilla = document.createElement("template");
            plantilla.innerHTML = new_text;
            node.replaceWith(plantilla.content);
        });
    }

    limpiar_busqueda() {
        const marcas = document.querySelectorAll("mark");

        marcas.forEach((marca) => {
            marca.replaceWith(document.createTextNode(marca.textContent));
        });

        document.body.normalize();
    }
}

const buscador = new Buscador();
