"use strict";

class Carrusel {

    flickrAPI = "https://api.flickr.com/services/feeds/photos_public.gne?jsoncallback=?";
    fotografiasProcesadas = [];

    constructor(busqueda, actual = 0, maximo = 4) {
        this.busqueda = busqueda;
        this.actual = actual;
        this.maximo = maximo;
    }

    getFotografias() {
        $.getJSON(this.flickrAPI,
            {
                tags: this.busqueda,
                tagmode: "any",
                format: "json"
            })
            .done(this.procesarJSONFotografias.bind(this));
    }

    procesarJSONFotografias(datos) {
        this.fotografiasProcesadas = datos.items.slice(0, this.maximo + 1)
            .map(item => (
                {
                    url: item.media.m.replace("_m.", "_z."), titulo: item.title
                }
            ));
        this.mostrarFotografias();
    }

    mostrarFotografias() {
        const foto = this.fotografiasProcesadas[this.actual];
        const articulo = $("<article>").append($("<h2>").text("Instantáneas de LaVuelta"));
        this.imagen = $("<img>").attr({ src: foto.url, alt: foto.titulo }).appendTo(articulo);
        $("main > p").after(articulo);
        setInterval(this.cambiarFotografia.bind(this), 3000);
    }

    cambiarFotografia() {
        this.actual = this.actual === this.maximo ? 0 : this.actual + 1;
        const foto = this.fotografiasProcesadas[this.actual];
        this.imagen.attr({ src: foto.url, alt: foto.titulo });
    }
}

const carrusel = new Carrusel("lavuelta2026");
carrusel.getFotografias();
