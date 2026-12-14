<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 * 
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez 
 * v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct()
    {
        $this->server = "localhost";
        $this->username = "DBUSERSEW";
        $this->password = "DBPSWDSEW";
        $this->database = "lavuelta2026";
    }
    
    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->username, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }   

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        // $ruta = "scripts-SQL/" . $nombreScript;

        // Ruta de los scripts SQL con __DIR__ para que funcione tanto
        // desde php/admin.php como desde clasificaciones .php

        $ruta = __DIR__ . "/scripts-SQL/" . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    /* Requiere control de excepciones y finally */
    public function crearBaseDatos(): string {
        $sqli = null;
        try {
            $consultaCreacion = $this->leerScriptSQL("crearBD-Lavuelta2026.sql"); 
            $sqli = $this->conectarServidor();

            if ($sqli->multi_query($consultaCreacion)) {
                while ($sqli->more_results() && $sqli->next_result()) {;}
                return "Base de datos creada correctamente.";
            } else {
                return "Error en el script SQL: " . $sqli->error;
            }
        } catch (Exception $e) {
            return "Error durante la creación de la BD: " . $e->getMessage();
        } finally {
            if($sqli !== null) {
                $sqli->close();
            }
        }
    }

    /* Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    /* Requiere control de excepciones y finally */
    public function borrarBaseDatos(): string
    {
        $sqli = null;
        try {
            $consultaBorrado = $this->leerScriptSQL("borrarBD-Lavuelta2026.sql"); 
            $sqli = $this->conectarServidor();

            if ($sqli->multi_query($consultaBorrado)) {
                while ($sqli->more_results() && $sqli->next_result()) {;}
                return "Base de datos borrada correctamente.";
            } else {
                return "Error en el script SQL al borrar: " . $sqli->error;
            }
        } catch (Exception $e) {
            return "Error durante el borrado de la BD: " . $e->getMessage();
        } finally {
            if($sqli !== null) {
                $sqli->close();
            }
        }
    }
    
    /* Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    /* Es necesario rereactivar las claves foráneas antes de finalizar el método */ 
    /* Requiere control de excepciones y finally */
    public function inicializarBaseDatos(): string
    {
        $sqli = null;
        try {
            $consultaBorrado = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql"); 
            $sqli = $this->conectarServidor();

            if ($sqli->multi_query($consultaBorrado)) {
                while ($sqli->more_results() && $sqli->next_result()) {;}
                return "Base de datos reinicializada correctamente.";
            } else {
                return "Error en el script SQL al reinicializar: " . $sqli->error;
            }
        } catch (Exception $e) {
            return "Error durante el reinicializado de la BD: " . $e->getMessage();
        } finally {
            if($sqli !== null) {
                $sqli->close();
            }
        }
    }
    
    /* Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    /* Requiere control de excepciones y finally */
    public function cargarCSV(): string
    {
        $archivo = null;
        $conexion = null;
        $sentencia = null;

        try {
            $conexion = $this->conectarBaseDatos();
            $sql = rtrim(trim($this->leerScriptSQL("insertarEtapa.sql")), ";");
            $sentencia = $conexion->prepare($sql);

            $archivo = fopen(__DIR__ . "/etapas.csv", "r");
            if ($archivo === false) {
                throw new Exception("No se puede abrir etapas.csv");
            }

            fgetcsv($archivo, null, ";", "\"", "\\");

            $total = 0;
            while (($fila = fgetcsv($archivo, null, ";", "\"", "\\")) !== false) {
                $etapa = (int) $fila[0];
                $fecha = $fila[1];
                $salida = $fila[2];
                $llegada = $fila[3];
                $kilometros = (float) str_replace(" km", "", $fila[4]);

                $sentencia->bind_param("isssd", $etapa, $fecha, $salida, $llegada, $kilometros);
                $sentencia->execute();
                $total++;
            }

            return "Etapas cargadas correctamente: $total.";
        } catch (Exception $e) {
            return "Error al cargar etapas.csv: " . $e->getMessage();
        } finally {
            if ($archivo) {
                fclose($archivo);
            }
            if ($sentencia !== null) {
                $sentencia->close();
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    /* Requiere control de excepciones y finally */
    public function cargarJSON(): string
    {
        $conexion = null;
        $sentenciaEquipo = null;
        $sentenciaCorredor = null;

        try {
            $conexion = $this->conectarBaseDatos();

            $sqlEquipo = rtrim(trim($this->leerScriptSQL("insertarEquipo.sql")), ";");
            $sentenciaEquipo = $conexion->prepare($sqlEquipo);

            $sqlCorredor = rtrim(trim($this->leerScriptSQL("insertarCorredor.sql")), ";");
            $sentenciaCorredor = $conexion->prepare($sqlCorredor);

            $contenido = file_get_contents(__DIR__ . "/../js/lavuelta.json");

            if($contenido === false) {
                throw new Exception("No se puede leer lavuelta.json");
            }

            $datos = json_decode($contenido);

            if($datos === null) {
                throw new Exception("El formato de lavuelta.json no es válido");
            }

            $totalEquipos = 0;
            $totalCorredores = 0;

            foreach($datos->equipos as $indice => $equipo) {
                $idEquipo = $indice + 1;
                $codigoUci = $equipo->codigo_uci;
                $nombreEquipo = $equipo->nombre;

                $sentenciaEquipo->bind_param("iss", $idEquipo, $codigoUci, $nombreEquipo);
                $sentenciaEquipo->execute();
                $totalEquipos++;

                foreach($equipo->corredores as $corredor) {
                    $dorsal = $corredor->dorsal;
                    $nombreCorredor = $corredor->nombre . " " . $corredor->apellidos;
                    $nacionalidad = $corredor->nacionalidad_codigo;

                    $sentenciaCorredor->bind_param("issi", $dorsal, $nombreCorredor, $nacionalidad, $idEquipo);
                    $sentenciaCorredor->execute();
                    $totalCorredores++;
                }
            }

            return "Equipos cargados: " . $totalEquipos . ". " . "Corredores cargados: " . $totalCorredores . ".";

        }catch(Exception $e) {
            return "Error al cargar lavuelta.json: " . $e->getMessage();
        }finally {
            if($sentenciaCorredor !== null) {
                $sentenciaCorredor->close();
            }

            if($sentenciaEquipo !== null) {
                $sentenciaEquipo->close();
            }
            
            if($conexion !== null) {
                $conexion->close();
            }
        }

    }

    /* Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    /* Requiere control de excepciones y finally */
    public function cargarXML(): string
    {
        $conexion = null;
        $sentencia = null;

        try {
            $conexion = $this->conectarBaseDatos();
            $sql = rtrim(trim($this->leerScriptSQL("insertarAbandono.sql")), ";");
            $sentencia = $conexion->prepare($sql);

            $contenido = file_get_contents(__DIR__ . "/abandonos.xml");
            
            if($contenido === false) {
                throw new Exception("No se puede leer abandonos.xml");
            }

            $xml = new SimpleXMLElement($contenido);

            $total = 0;
            foreach($xml->etapa as $etapa) {
                $numEtapa = (int) $etapa['numero'];

                foreach($etapa->abandono as $abandono) {
                    $dorsal = (int)$abandono['dorsal'];
                    $motivo = trim((string) $abandono);
                    $sentencia->bind_param("iis", $dorsal, $numEtapa, $motivo);
                    $sentencia->execute();
                    $total++;
                } 
            }

            return "Abandonos cargados: " . $total . ".";

        } catch(Exception $e) {
            return "Error al cargar abandonos.xml: " . $e->getMessage();
        } finally {
            if($sentencia !== null) {
                $sentencia->close();
            }

            if($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    /* Requiere control de excepciones y finally en la lectura del fichero csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            $corredores = [];
            $archivo = null;
            
            try {
                $archivo = fopen(__DIR__. "/etapa21.csv", "r");

                if($archivo === false) {
                    throw new Exception("No se puede abrir etapa21.csv");
                }

                // Saltamos cabecera
                fgetcsv($archivo, null, ";", "\"", "\\");

                while(($fila = fgetcsv($archivo, null, ";", "\"", "\\")) !== false) {
                    $puesto = $fila[0];
                    $corredor = $fila[1];
                    $dorsal = $fila[2];
                    $equipo = $fila[3];
                    $tiempo = $fila[4];
                    $diferencia = $fila[5];
                    $bonificacion = $fila[6];
                    $penalizacion = $fila[7];

                    $c = new Corredor($puesto, $corredor, $dorsal, $equipo, $tiempo, $diferencia, $bonificacion, $penalizacion);
                    $corredores[] = $c;
                }

            }finally {
                if($archivo) {
                    fclose($archivo);
                }
            }

            return $corredores;
        }

        /* Procesa la información de la etapa desde ScraperVuelta y la devuelve */
        $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);
        return $scraper->procesar();
    }
    
    /* Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    /* Se debe configurar el tiempo limite con set_time_limit para evitar el limite de tiempo de PHP para operaciones largas */
    /* Requiere control de excepciones y finally */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        $conexion = null;        
        $sentencia = null;

        try {
            set_time_limit(600);

            $conexion = $this->conectarBaseDatos();

            $sqlVaciar = rtrim(trim($this->leerScriptSQL("vaciarClasificacionEtapa.sql")), ";");
            $conexion->query($sqlVaciar);
            
            $sqlInsertar = rtrim(trim($this->leerScriptSQL("insertarClasificacionEtapa.sql")), ";");
            $sentencia = $conexion->prepare($sqlInsertar);

            $total = 0;
            for($numEtapa = 1; $numEtapa <= $etapa; $numEtapa++) {
                $corredores = $this->descargarDatosEtapa($numEtapa);

                foreach($corredores as $corredor) {
                    if($corredor->dorsal === "0") {
                        continue;
                    }

                    $dorsal = (int) $corredor->dorsal;
                    $posicion = (int) $corredor->puesto;
                    $tiempo = $this->tiempoEnSegundos($corredor->tiempo);
                    $bonificacion = $this->tiempoEnSegundos($corredor->bonificacion);
                    $penalizacion = $this->tiempoEnSegundos($corredor->penalizacion);

                    $sentencia->bind_param("iiiiii", $numEtapa, $dorsal, $posicion, $tiempo, $bonificacion, $penalizacion);
                    $sentencia->execute();
                    $total++;
                }
            }

            return "Clasificaciones cargadas hasta la etapa " . $etapa . ": " . $total . " registros.";

        } catch(Exception $e) {
            return "Error al obtener las clasificaciones: " . $e->getMessage();
        } finally {
            if($sentencia !== null) {
                $sentencia->close();
            }

            if($conexion !== null) {
                $conexion->close();
            }
        }
    }
    
    /* Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    /* Requiere control de excepciones y finally */
    public function obtenerDatosClasificaciones(): array
    {
        $conexion = null;
        try {
            $conexion = $this->conectarBaseDatos();
            $sql = rtrim(trim($this->leerScriptSQL("consultarUltimaEtapa.sql")), ";");
            $fila = $conexion->query($sql)->fetch_assoc();
            $etapaActual = (int) $fila["ultima"];

            if($etapaActual === 0) {
                return [
                    "etapaActual" => 0,
                    "infoEtapa" => "",
                    "etapa" => [],
                    "general" => [],
                    "equipos" => []
                ];
            }

            return [
                "etapaActual" => $etapaActual,
                "infoEtapa" => $this->obtenerInfoEtapa($conexion, $etapaActual),
                "etapa" => $this->obtenerClasificacionEtapaIndividual($conexion,$etapaActual),
                "general" => $this->obtenerClasificacionGeneral($conexion, $etapaActual),
                "equipos" => $this->obtenerClasificacionEquipos($conexion, $etapaActual)
             ];

        } finally {
            if($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $sentencia = null; 
        try {
            $sql = rtrim(trim($this->leerScriptSQL("consultarInfoEtapa.sql")), ";");
            $sentencia = $conexion->prepare($sql);
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();

            $fila = $sentencia->get_result()->fetch_assoc();

            if($fila !== null) {
                $fecha = new DateTime($fila["fecha"]);
                return $fila["salida"] . " > " . $fila["llegada"] . " - " . $fecha->format("d/m/Y");
            }

            return "";
        } finally {
            if($sentencia !== null) {
                $sentencia->close();
            }
        }
        
    }

    /* Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $sentencia = null; 
        try {
            $sql = rtrim(trim($this->leerScriptSQL("consultarClasificacionEtapa.sql")), ";");
            $sentencia = $conexion->prepare($sql);
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();

            $resultado = $sentencia->get_result();
            $filas = [];

            while($fila = $resultado->fetch_assoc()) {
                $filas[] = $fila;
            }

            return $filas;
        } finally {
            if($sentencia !== null) {
                $sentencia->close();
            }
        }
    }

    /* Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = null; 
        try {
            $sql = rtrim(trim($this->leerScriptSQL("consultarClasificacionGeneral.sql")), ";");
            $sentencia = $conexion->prepare($sql);
            $sentencia->bind_param("ii", $hastaEtapa, $hastaEtapa);
            $sentencia->execute();

            $resultado = $sentencia->get_result();
            $filas = [];

            $posicion = 1;
            while($fila = $resultado->fetch_assoc()) {
                $filas[] = [
                    "posicion" => $posicion,
                    "dorsal" => $fila["dorsal"],
                    "ciclista" => $fila["ciclista"],
                    "nacionalidad" => $fila["nacionalidad"],
                    "equipo" => $fila["equipo"],
                    "tiempo" => $fila["tiempo_total"]
                ];
                $posicion++;
            }

            return $filas;
        } finally {
            if($sentencia !== null) {
                $sentencia->close();
            }
        }
    }

    /* Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = null; 
        try {
            $sql = rtrim(trim($this->leerScriptSQL("consultarClasificacionEquipos.sql")), ";");
            $sentencia = $conexion->prepare($sql);
            $sentencia->bind_param("i", $hastaEtapa);
            $sentencia->execute();

            $resultado = $sentencia->get_result();
            $equipos = [];

            $grupoAnterior = "";
            $contador = 0;

            while($fila = $resultado->fetch_assoc()) {
                $grupo = $fila["etapa"] . "-" . $fila["id_equipo"];

                if($grupo !== $grupoAnterior) {
                    $contador = 0;
                    $grupoAnterior = $grupo;
                }

                $contador++;

                if($contador > 3) {
                    continue;
                }

                $idEquipo = $fila["id_equipo"];

                if(!isset($equipos[$idEquipo])) {
                    $equipos[$idEquipo] = [
                        "codigo_uci" => $fila["codigo_uci"],
                        "equipo" => $fila["equipo"],
                        "segundos" => 0
                    ];
                }

                $equipos[$idEquipo]["segundos"] += $fila["tiempo_segundos"];
            }

            usort($equipos, fn($a, $b) => $a["segundos"] <=> $b["segundos"]);

            $filas = [];
            $posicion = 1;

            foreach ($equipos as $equipo) {
                $segundos = $equipo["segundos"];
                $tiempo = sprintf("%02d:%02d:%02d", intdiv($segundos, 3600), 
                intdiv($segundos % 3600, 60), $segundos % 60);

                $filas[] = [
                    "posicion" => $posicion,
                    "codigo_uci" => $equipo["codigo_uci"],
                    "equipo" => $equipo["equipo"],
                    "tiempo" => $tiempo
                ];

                $posicion++;
            }

            return $filas;
        } finally {
            if($sentencia !== null) {
                $sentencia->close();
            }
        }

    }


    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

} // Fin de la clase GestorBaseDatos
