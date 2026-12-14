"use strict";

class Ciclista {

    constructor(dorsal, nombre, apellidos, fechaNacimiento, nacionalidad, nacionalidadCodigo) {
        this.dorsal = dorsal;
        this.nombre = nombre;
        this.apellidos = apellidos;
        this.fechaNacimiento = fechaNacimiento;
        this.nacionalidad = nacionalidad;
        this.nacionalidadCodigo = nacionalidadCodigo;
    }

    getNombreCompleto() {
        return this.nombre + " - " + this.apellidos;
    }

    getDorsal() {
        return this.dorsal;
    }

    getInformacionAdicional() {
        return this.fechaNacimiento + ", " + this.nacionalidad;
    }
}

class Equipo {

    constructor(nombre, codigoUCI, pais) {
        this.nombre = nombre;
        this.codigoUCI = codigoUCI;
        this.pais = pais;
        this.director = "";
        this.categoria = "";
        this.paginaWeb = "";
        this.alineacion = [];
    }

    rellenarAtributos(director, categoria, paginaWeb) {
        this.director = director;
        this.categoria = categoria;
        this.paginaWeb = paginaWeb;
    }

    datosBasicos() {
        return this.nombre + " (" + this.codigoUCI + ")";
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return "<ul>" +
            "<li>Director: " + this.director + "</li>" +
            "<li>Categoría: " + this.categoria + "</li>" +
            "</ul>";
    }

    getPaginaWeb() {
        const parrafo = document.createElement("p");
        const enlace = document.createElement("a");
        enlace.href = this.paginaWeb;
        enlace.title = "Ficha de " + this.nombre + " en la web oficial de La Vuelta";
        enlace.textContent = "Ficha del equipo en la web oficial de La Vuelta";
        parrafo.appendChild(enlace);
        document.querySelector("main section").appendChild(parrafo);
    }

    leerEquipo() {
        return fetch("js/lavuelta.json")
            .then(r => r.json())
            .then(datos => {
                this.alinearCiclistas(datos.equipos.find(e => e.codigo_uci === this.codigoUCI).corredores);
                this.mostrarAlineacion();
            })
            .catch(error => console.error("Error al cargar el equipo:", error));

    }

    alinearCiclistas(corredores) {
        corredores.forEach(c => {
            const ciclista = new Ciclista(c.dorsal, c.nombre, c.apellidos,
                c.fecha_nacimiento, c.nacionalidad, c.nacionalidad_codigo);
            this.alineacion.push(ciclista);
        });
    }

    mostrarAlineacion() {
        const seccion = Array.from(document.querySelectorAll("main section"))
            .find(s => s.querySelector("h3").textContent === "Alineación de corredores");

        const ordenados = this.alineacion.slice().sort((a, b) => a.getDorsal() - b.getDorsal());

        ordenados.forEach(ciclista => {
            const articulo =
                "<article>" +
                "<h4>" + ciclista.getNombreCompleto() + "</h4>" +
                "<img src=\"multimedia/icono_ciclista.png\" alt=\"Icono de ciclista genérico\" width=\"128\" height=\"128\" />" +
                "<p>Dorsal " + ciclista.getDorsal() + "</p>" +
                "<p>" + ciclista.getInformacionAdicional() + "</p>" +
                "</article>";
            seccion.insertAdjacentHTML("beforeend", articulo);
        });
    }
}

const equipo = new Equipo("XDS Astana Team", "XAT", "Kazajistán");
equipo.rellenarAtributos("Alexandr Shefer", "UCI WorldTeam",
    "https://www.lavuelta.es/es/equipo/XAT/xds-astana-team");

const seccionEquipo = document.createElement("section");

const encabezadoEquipo = document.createElement("h3");
encabezadoEquipo.textContent = equipo.datosBasicos() + " - " + equipo.getPais();
seccionEquipo.appendChild(encabezadoEquipo);

seccionEquipo.insertAdjacentHTML("beforeend", equipo.getInformacionSecundaria());

document.querySelector("main h2").insertAdjacentElement("afterend", seccionEquipo);

equipo.getPaginaWeb();
equipo.leerEquipo();
