"use strict";

class Etapa {

    constructor() {
        this.xml = null;
        $("#archivoXML").on("change", (evento) => this.cargarArchivo(evento.target.files));
    }

    cargarArchivo(files) {
        const archivo = files[0];
        if (!archivo) {
            return;
        }

        const lector = new FileReader();
        lector.onload = () => {
            this.xml = $.parseXML(lector.result);
            this.procesarXML();
        };
        lector.readAsText(archivo);
    }

    procesarXML() {
        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();

        const cargador = new CargadorKML("xml/etapa.kml");
        cargador.leerArchivoKML();

        this.limpiarSelector();
    }

    actualizarTitulo() {
        const numero = $("datos_basicos > numero", this.xml).text();
        const fecha = $("datos_basicos > fecha", this.xml).text().split("-").reverse().join("/");
        const salida = $("salida > poblacion", this.xml).text();
        const meta = $("meta > poblacion", this.xml).text();

        $("main h2").text("Etapa " + numero + ": " + salida + " a " + meta + " (" + fecha + ")");
    }

    generarInformacionGeneral() {
        const coordenadas = (punto) =>
            $(punto + " > coordenadas > latitud", this.xml).text() + ", " +
            $(punto + " > coordenadas > longitud", this.xml).text();

        const lista = $("<ul>");
        [
            "Longitud: " + $("datos_basicos > distancia", this.xml).text() + " km",
            "Desnivel: " + $("datos_basicos > desnivel", this.xml).text() + " m",
            "Coordenadas de la salida: " + coordenadas("salida"),
            "Coordenadas de la meta: " + coordenadas("meta"),
            "Tiempo del ganador: " + $("ganador > tiempo", this.xml).text()
        ].forEach(texto => $("<li>").text(texto).appendTo(lista));

        const referencias = $("<ul>");
        $("referencia", this.xml).each(function () {
            const url = $(this).text();
            $("<li>").append(
                $("<a>").attr({ href: url, target: "_blank" }).text(url)
            ).appendTo(referencias);
        });

        this.ultimaSeccion = $("<section>").append(
            $("<h3>").text("Datos"),
            lista,
            $("<h4>").text("Referencias"),
            referencias
        );
        $("main h2").after(this.ultimaSeccion);
    }

    generarClasificaciones() {
        const seccion = $("<section>").append($("<h3>").text("Clasificaciones"));

        const crearLista = (selector, nombre) => {
            const lista = $("<ol>");
            $(selector, this.xml).each(function () {
                let texto = $(this).find(nombre).text();
                if ($(this).find("equipo").length) {
                    texto += " (" + $(this).find("equipo").text() + ")";
                }
                if ($(this).find("diferencia_tiempo").length) {
                    texto += " " + $(this).find("diferencia_tiempo").text();
                }
                $("<li>").text(texto).appendTo(lista);
            });
            return lista;
        };

        seccion.append(
            $("<h4>").text("Clasificación de la etapa"),
            crearLista("ciclista_etapa", "nombre_ciclista"),
            $("<h4>").text("Clasificación general"),
            crearLista("ciclista_general", "nombre_ciclista"),
            $("<h4>").text("Clasificación general por equipos"),
            crearLista("equipo_clasificado", "nombre_equipo")
        );

        this.ultimaSeccion.after(seccion);
        this.ultimaSeccion = seccion;
    }

    generarMultimedia() {
        const seccion = $("<section>").append($("<h3>").text("Multimedia"));

        $("fotografia", this.xml).each(function () {
            const ruta = $(this).text();
            const nombre = ruta.split("/").pop().split(".")[0].replace(/_/g, " ");
            $("<img>").attr({ src: ruta, alt: "Fotografía de la etapa: " + nombre }).appendTo(seccion);
        });

        $("video", this.xml).each(function () {
            $("<video>").attr("controls", "controls").append(
                $("<source>").attr({ src: $(this).text(), type: "video/mp4" })
            ).appendTo(seccion);
        });

        $("podcast", this.xml).each(function () {
            $("<audio>").attr("controls", "controls").append(
                $("<source>").attr({ src: $(this).text(), type: "audio/mpeg" })
            ).appendTo(seccion);
        });

        this.ultimaSeccion.after(seccion);
        this.ultimaSeccion = seccion;
    }

    generarAltimetria() {
        $("<section>").append(
            $("<h3>").text("Altimetría"),
            $("<img>").attr({ src: "xml/altimetria.svg", alt: "Gráfico de altimetría de la etapa" })
        ).appendTo("main");
    }

    limpiarSelector() {
        $("label[for='archivoXML']").remove();
        $("#archivoXML").remove();
    }
}


class CargadorKML {

    constructor(ruta_kml) {
        this.ruta_kml = ruta_kml;
        this.xml = null;
        this.puntos_kml = [];
        this.salida = null;
    }

    leerArchivoKML() {
        fetch(this.ruta_kml)
            .then(respuesta => {
                if (!respuesta.ok) {
                    throw new Error("Error " + respuesta.status);
                }
                return respuesta.text();
            })
            .then(contenido => {
                this.xml = $.parseXML(contenido);
                this.procesarArchivoKML();
                this.insertarCapaKML();
            })
            .catch(error => console.error("No se ha podido leer el archivo KML:", error));
    }

    procesarArchivoKML() {
        const puntos = [];

        const coordenadas = $("Placemark LineString coordinates", this.xml).text().trim().split(/\s+/);
        coordenadas.forEach(punto => {
            const valores = punto.split(",");
            // KML guarda longitud,latitud,altitud; Leaflet usa [latitud, longitud]
            puntos.push([parseFloat(valores[1]), parseFloat(valores[0])]);
        });

        this.puntos_kml = puntos;
        this.salida = puntos[0];
    }

    insertarCapaKML() {
        const contenedor = $("<div>");
        $("<section>").append($("<h3>").text("Mapa dinámico"), contenedor).appendTo("main");

        const mapa = L.map(contenedor[0]).setView(this.salida, 9);

        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; <a href=\"https://www.openstreetmap.org/copyright\">OpenStreetMap</a>"
        }).addTo(mapa);

        L.marker(this.salida).addTo(mapa).bindPopup("Salida de la etapa");

        L.polyline(this.puntos_kml, { color: "red", weight: 5 }).addTo(mapa);
    }
}

new Etapa();
