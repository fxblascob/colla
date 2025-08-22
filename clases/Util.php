<link rel="stylesheet" href="./css/sidebarmenu.css">
<script src="./js/sidebarmenu.js"></script>

<?php

class Util {
    /**
     * Crea un menú con estructura de carpetas.
     * @param string $dir Directorio base.
     * @param int $nivel Nivel de profundidad.
     */
    public static function crea_enlaces_dir($dir, $nivel = 5) {
        if (is_dir($dir)) {
            echo '<div class="sidebarmenu"><br><ul id="sidebarmenu1">';
            $archivos = self::leerFicherosCarpeta($dir);
            ksort($archivos);
            foreach ($archivos as $fil) {
                $url = $dir . "/" . $fil;
                if ($fil !== "imagenes_fondo_web" && $fil !== "novedades_fondo_web") {
                    self::crea_enlace_lista($url, $fil);
                    if (is_dir($url) && $nivel > 1) {
                        self::crea_enlaces_subdir($url, $nivel - 1);
                    }
                }
            }
            echo "</ul><br></div>";
        } else {
            echo "La carpeta " . htmlspecialchars($dir) . " no existe";
        }
    }

    /**
     * Función recursiva para crear subniveles del menú.
     */
    public static function crea_enlaces_subdir($url, $nivel) {
        if ($nivel < 1) return;
        $archivos = self::leerFicherosCarpeta($url);
        if ($archivos && count($archivos) > 0) {
            echo "<ul class='sidebarmenu2'>";
            foreach ($archivos as $fil) {
                $url2 = $url . "/" . $fil;
                self::crea_enlace_lista($url2, $fil);
                if (is_dir($url2) && $nivel > 1) {
                    self::crea_enlaces_subdir($url2, $nivel - 1);
                }
            }
            echo "</ul>";
        }
    }

    /**
     * Crea un <li> con enlace para el menú.
     */
    public static function crea_enlace_lista($url, $fil) {
        $extension = pathinfo($fil, PATHINFO_EXTENSION);
        $nombre = (strpos($fil, "_") === 2) ? substr($fil, 3) : $fil;
        if ($extension === "txt") {
            $href = @file_get_contents($url);
            $href = $href ? trim($href) : "#";
            echo "<li><a href='" . htmlspecialchars($href) . "'>" . htmlspecialchars($nombre) . "</a></li>";
        } else {
            $href = is_dir($url) ? '#' : $url;
            echo "<li><a href='" . htmlspecialchars($href) . "'>" . htmlspecialchars($nombre) . "</a></li>";
        }
    }

    /**
     * Crea un menú horizontal automatizado a partir del contenido de $url.
     */
    public static function crea_enlaces_menu($url) {
        $archivos = self::leerFicherosCarpeta($url);
        if (count($archivos) > 0) {
            echo '<div class="sidebarmenu"><br><ul id="sidebarmenu1">';
            foreach ($archivos as $fil) {
                $extension = pathinfo($fil, PATHINFO_EXTENSION);
                $url2 = $url . "/" . $fil;
                if ($fil != "novedades_fondo_web" && $fil != "imagenes_fondo_web") {
                    $fil_ver = $extension == "php" ? substr($fil, 0, -4) : $fil;
                    $fil_ver = strpos($fil_ver, "_") === 2 ? substr($fil_ver, 3) : $fil_ver;
                    if (is_dir($url2)) {
                        echo "<li><a href='" . htmlspecialchars($fil) . "'>$fil_ver</a></li>";
                    } else {
                        echo "<li><a href='" . htmlspecialchars($url2) . "'>$fil_ver</a></li>";
                    }
                }
            }
            echo "</ul><br></div>";
        }
    }

    /**
     * Carga novedades desde un directorio.
     */
    public static function carga_novedades($dir) {
        $cadena = "";
        if (is_dir($dir)) {
            $archivos = self::leerFicherosCarpeta($dir);
            if (count($archivos) > 0) {
                ksort($archivos);
                $cadena .= "<ul class='novedades'>";
                foreach ($archivos as $fil) {
                    $url = $dir . "/" . $fil;
                    if (!is_dir($url)) {
                        $extension = pathinfo($fil, PATHINFO_EXTENSION);
                        $fil_sin_ext = basename($fil, '.' . $extension);
                    } else {
                        $extension = "";
                        $fil_sin_ext = $fil;
                    }
                    $href = is_dir($url) ? '#' : $url;
                    if ($extension === "txt") {
                        $href = @file_get_contents($url);
                        $href = $href ? trim($href) : "#";
                    }
                    $nombre = (strpos($fil_sin_ext, "_") === 2) ? substr($fil_sin_ext, 3) : $fil_sin_ext;
                    $imagen = "";
                    if (strpos($nombre, "_") > 0) {
                        $bandera = "./img/banderas/" . substr($nombre, 0, strpos($nombre, "_"));
                        $nombre = substr($nombre, strpos($nombre, "_") + 1);
                        $imagen = "<img class='banderas img-responsive' src='" . htmlspecialchars($bandera) . "' alt='bandera'>";
                    }
                    $cadena .= "<li><a href='" . htmlspecialchars($href) . "'>$imagen $nombre</a>";
                    if (is_dir($url)) {
                        $cadena .= self::carga_novedades($url);
                    }
                }
                $cadena .= "</ul>";
            }
        }
        return $cadena;
    }

    /**
     * Carga todas las imágenes de un directorio y las muestra.
     */
    public static function carga_todas_imagenes($dir) {
        $archivos = self::leerFicherosCarpeta($dir);
        foreach ($archivos as $fil) {
            $url = $dir . "/" . $fil;
            $extension = pathinfo($fil, PATHINFO_EXTENSION);
            if (in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $alt = htmlspecialchars(basename($fil, '.' . $extension));
                echo "<img src='" . htmlspecialchars($url) . "' width='300' alt='$alt'>";
            }
        }
    }

    /**
     * Devuelve un array con los ficheros de un directorio.
     */
    public static function leerFicherosCarpeta($dir) {
        $archivos = [];
        if ($gd = @opendir($dir)) {
            while (false !== ($fil = readdir($gd))) {
                if ($fil != "." && $fil != ".." && substr($fil, 0, 1) != '_' && substr($fil, 0, 1) != '.') {
                    $archivos[$fil] = $fil;
                }
            }
            closedir($gd);
        }
        asort($archivos);
        return $archivos;
    }
}
?>