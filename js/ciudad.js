"use strict";

class Ciudad {
    constructor(nombre, pais, gentilicio) {
        this.nombre = nombre;
        this.pais = pais;
        this.gentilicio = gentilicio;
        this.poblacion = 0;
        this.latitud = 0;
        this.longitud = 0;
        this.altitud = 0;
        this.apiKey = "e0207257151e8e0f4437859d9fe825e8";
        this.tipo = "&mode=xml";
        this.unidades = "&units=metric";
        this.idioma = "&lang=es";
        this.url = "https://api.openweathermap.org/data/2.5/weather";
    }

    rellenarAtributos(poblacion, latitud, longitud, altitud) {
        this.poblacion = poblacion;
        this.latitud = latitud;
        this.longitud = longitud;
        this.altitud = altitud;
    }

    getCiudad() {
        return this.nombre;
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return "<ul>" +
            "<li>Gentilicio: " + this.gentilicio + "</li>" +
            "<li>Población: " + this.poblacion.toLocaleString("es-ES") + " habitantes</li>" +
            "</ul>";
    }

    escribeCoordenadas() {
        const parrafo = document.createElement("p");
        parrafo.textContent = "Coordenadas del punto de salida: latitud " + this.latitud +
            "°, longitud " + this.longitud + "°, altitud " + this.altitud + " m";
        document.querySelector("main section").appendChild(parrafo);
    }

    getMeteorologia() {
        const url = this.url + "?lat=" + this.latitud + "&lon=" + this.longitud +
            this.tipo + this.unidades + this.idioma + "&appid=" + this.apiKey;

        $.ajax({
            dataType: "xml",
            url: url,
            method: "GET",
            success: this.procesarXML.bind(this)
        });
    }

    procesarXML(datos) {
        const hora = t => new Date(t + "Z").toLocaleTimeString("es-ES", { timeZone: "Europe/Madrid" });
        const dato = (selector, attr = "value") => $(selector, datos).attr(attr);
        const icono = "https://openweathermap.org/img/wn/" + dato("weather", "icon") + "@2x.png";
        const fecha = new Date().toLocaleDateString("es-ES", { day: "2-digit", month: "2-digit", year: "numeric" });

        const lista = $("<ul>");
        [
            "Temperatura: " + dato("temperature") + " °C",
            "Sensación térmica: " + dato("feels_like") + " °C",
            "Humedad: " + dato("humidity") + " %",
            "Presión: " + dato("pressure") + " hPa",
            "Velocidad del viento: " + dato("wind speed") + " m/s",
            "Dirección del viento: " + dato("wind direction", "code") + " (" + dato("wind direction") + "°)",
            "Salida del sol: " + hora(dato("sun", "rise")),
            "Puesta del sol: " + hora(dato("sun", "set"))
        ].forEach(texto => $("<li>").text(texto).appendTo(lista));

        $("<section>").append(
            $("<h3>").text("El tiempo meteorológico hoy (" + fecha + ")"),
            $("<img>").attr({ src: icono, alt: dato("weather") }),
            lista
        ).appendTo("main");
    }
}

const ciudad = new Ciudad("Cartagena", "España", "Cartagenero/a");
ciudad.rellenarAtributos(218244, 37.59944, -0.97692, 39);

const seccionCiudad = document.createElement("section");

const encabezadoCiudad = document.createElement("h3");
encabezadoCiudad.textContent = ciudad.getCiudad() + " (" + ciudad.getPais() + ")";
seccionCiudad.appendChild(encabezadoCiudad);

seccionCiudad.insertAdjacentHTML("beforeend", ciudad.getInformacionSecundaria());

document.querySelector("main h2").insertAdjacentElement("afterend", seccionCiudad);

ciudad.escribeCoordenadas();

ciudad.getMeteorologia();
