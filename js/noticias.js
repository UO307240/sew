"use strict";

class Noticias {

    constructor(busqueda) {
        this.busqueda = busqueda;
        this.url = "https://api.thenewsapi.com/v1/news/all";
        this.apiKey = "k9zpgOLg5AWkCkNozDq7ekedGpYUXxghm1YRtI1f";
    }

    buscar() {
        const url = this.url + "?api_token=" + this.apiKey + "&language=es&limit=3" +
            "&search_fields=title,description" +
            "&published_after=2026-08-20&published_before=2026-09-14" +
            "&search=" + encodeURIComponent(this.busqueda);

        return fetch(url)
            .then(respuesta => {
                if (!respuesta.ok) {
                    throw new Error("Error " + respuesta.status);
                }
                return respuesta.json();
            });
    }

    procesarInformacion(json) {
        const seccion = $("<section>").append($("<h3>").text("Noticias"));

        json.data.forEach(noticia => {
            seccion.append(
                $("<h4>").text(noticia.title),
                $("<p>").text(noticia.description || noticia.snippet),
                $("<p>").append(
                    $("<a>").attr({ href: noticia.url, target: "_blank" })
                        .text("Fuente: " + noticia.source)
                )
            );
        });

        $("main").append(seccion);
    }
}

const noticias = new Noticias("Vuelta + (Astana | XDS)");
noticias.buscar()
    .then(json => noticias.procesarInformacion(json))
    .catch(error => console.error("No se han podido obtener las noticias:", error));
