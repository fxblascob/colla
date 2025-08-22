<?php
include_once "./clases/Restaurante.php";
include_once "./clases/Util.php";

$oR = new Restaurante();

//------------------- CONTROLADOR PRINCIPAL -------------------//

// Sanitización de parámetros
$id_provincia = (isset($_REQUEST['id_provincia']) && strlen($_REQUEST['id_provincia']) > 0 && $_REQUEST['id_provincia'] != "TODOS") ? $_REQUEST['id_provincia'] : "";
$id_municipio = (isset($_REQUEST['id_municipio']) && strlen($_REQUEST['id_municipio']) > 0 && $_REQUEST['id_municipio'] != "TODOS") ? $_REQUEST['id_municipio'] : "";
$nombre       = (isset($_REQUEST["nombre"]) && strlen($_REQUEST["nombre"]) > 0) ? htmlspecialchars($_REQUEST["nombre"]) : "";

// Recargar municipios (AJAX)
if (isset($_REQUEST['rellenarMunicipios'])) {
    echo $oR->recargarSelectMunicipios($id_provincia);
}
// Buscar restaurantes (AJAX)
elseif (isset($_REQUEST['buscar'])) {
    $resultados = $oR->buscarRestaurantes($id_provincia, $id_municipio, $nombre);
    echo $oR->mostrar_datos_tabla($resultados);
}
// Borrar restaurante
elseif (isset($_POST['borrar']) || isset($_GET['borrar_alumno'])) {
    if (isset($_REQUEST['id'])) {
        $oR->borrar($_REQUEST['id']);
        echo "Restaurante borrado correctamente.";
    } else {
        echo "ID no especificado para borrar.";
    }
}
// Insertar o modificar restaurante
elseif (isset($_REQUEST['action'])) {
    $oR->mapear($_REQUEST);
    if ($_REQUEST['action'] == "insertar") {
        if ($oR->insertar()) 
            echo "Insertado correctamente";
        else 
            echo "No se ha insertado";
    } else {
        if ($oR->modificar()) 
            echo "Modificado correctamente";
        else    
            echo "No se ha modificado";
    }
    echo '<p>En breve le redirigiremos a la página principal.</p>';
}
// Editar restaurante (carga de formulario)
elseif (isset($_REQUEST['editar_alumno'])) {
    if (isset($_REQUEST['id'])) {
        $oR->leer($_REQUEST['id']);
        include_once("./restaurants_alta.php");
    } else {
        echo "ID no especificado para editar.";
    }
}
// Crear enlaces de directorio
elseif (isset($_REQUEST['crea_enlaces_dir'])) {
    $Util = new Util();
    $url = htmlspecialchars($_REQUEST['crea_enlaces_dir']);
    Util::crea_enlaces_dir($url);
}
?>