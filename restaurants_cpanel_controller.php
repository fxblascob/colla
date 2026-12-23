<?php
include_once __DIR__ . '/clases/Restaurante.php';
include_once __DIR__ . '/clases/Util.php';

$oR = new Restaurante();

function obtenerFiltrosDesdePeticion() {
    $rawProvincia = trim((string)($_REQUEST['id_provincia'] ?? ''));
    $rawMunicipio = trim((string)($_REQUEST['id_municipio'] ?? ''));
    return [
        'id_provincia'     => ($rawProvincia !== '' && $rawProvincia !== 'TODOS' && $rawProvincia !== 'TODAS') ? $rawProvincia : '',
        'id_municipio'     => ($rawMunicipio !== '' && $rawMunicipio !== 'TODOS' && $rawMunicipio !== 'TODAS') ? $rawMunicipio : '',
        'q'                => trim((string)($_REQUEST['nombre'] ?? '')),
        'calificacion_min' => trim((string)($_REQUEST['calificacion_min'] ?? '')),
        'estado'           => trim((string)($_REQUEST['estado'] ?? '')),
        'requiere_reserva' => !empty($_REQUEST['requiere_reserva']) && $_REQUEST['requiere_reserva'] !== '0',
        'orden'            => trim((string)($_REQUEST['orden'] ?? 'ubicacion')),
        'solo_papelera'    => !empty($_REQUEST['papelera']) && $_REQUEST['papelera'] !== '0',
    ];
}

function responderJson($payload, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function renderizarAlerta($tipo, $mensaje, $descartable = true, $icono = '', $extraHtml = '') {
    $tipoSafe = htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8');
    $msgSafe = htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
    $iconHtml = $icono !== '' ? '<i class="bi ' . htmlspecialchars($icono, ENT_QUOTES, 'UTF-8') . '"></i> ' : '';

    if ($descartable && $extraHtml !== '') {
        echo '<div class="alert alert-' . $tipoSafe . ' alert-dismissible fade show d-flex flex-wrap align-items-center justify-content-between gap-2" role="alert">'
            . '<span>' . $iconHtml . $msgSafe . '</span>'
            . '<div class="d-flex align-items-center gap-2">'
            . $extraHtml
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>'
            . '</div></div>';
        return;
    }

    $dismissClass = $descartable ? ' alert-dismissible fade show' : '';
    $closeBtn = $descartable ? '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>' : '';
    echo '<div class="alert alert-' . $tipoSafe . $dismissClass . '" role="alert">'
        . $iconHtml . $msgSafe . $closeBtn
        . '</div>';
}

function renderizarTabla(Restaurante $oR, array $filtros, $soloPapelera) {
    $filtros['solo_papelera'] = (bool)$soloPapelera;
    $resultados = $oR->buscarRestaurantes($filtros);
    $oR->mostrar_datos_tabla($resultados, (bool)$soloPapelera);
}

$filtros = obtenerFiltrosDesdePeticion();
$esPost = ($_SERVER['REQUEST_METHOD'] === 'POST');

// --- AJAX: Recargar Municipios ---
if (isset($_REQUEST['rellenarMunicipios'])) {
    $ponerTodosParam = $_REQUEST['poner_todos'] ?? '1';
    $incluirTodos = ($ponerTodosParam === '1' || $ponerTodosParam === 'true' || $ponerTodosParam === true);
    echo $oR->recargarSelectMunicipios($filtros['id_provincia'], $filtros['id_municipio'], $incluirTodos);
}

// --- AJAX: Buscar Restaurantes o Ver Papelera ---
elseif (isset($_REQUEST['buscar'])) {
    renderizarTabla($oR, $filtros, $filtros['solo_papelera']);
}

// --- AJAX JSON: Datos para el Mapa Interactivo ---
elseif (isset($_REQUEST['buscar_mapa'])) {
    $filtros['solo_papelera'] = false;
    $resultados = $oR->buscarRestaurantes($filtros);
    if ($resultados === null) {
        responderJson(['ok' => false, 'error' => 'Error al consultar la base de datos.'], 500);
    }

    $items = [];
    foreach ($resultados as $fila) {
        $items[] = [
            'id'               => (int)$fila['id'],
            'nombre'           => (string)$fila['nombre'],
            'municipi'         => (string)$fila['municipi'],
            'prov'             => (string)$fila['prov'],
            'calificacion'     => (int)$fila['calificacion'],
            'estado'           => (string)($fila['estado'] ?? 'visitado'),
            'precio'           => (string)($fila['precio'] ?? ''),
            'telefono'         => (string)($fila['telefono'] ?? ''),
            'requiere_reserva' => !empty($fila['requiere_reserva']),
            'comentarios'      => (string)($fila['comentarios'] ?? ''),
            'latitud'          => ($fila['latitud'] !== null && $fila['latitud'] !== '') ? (float)$fila['latitud'] : null,
            'longitud'         => ($fila['longitud'] !== null && $fila['longitud'] !== '') ? (float)$fila['longitud'] : null,
            'maps_url'         => Restaurante::urlGoogleMaps($fila),
            'whatsapp_url'     => Restaurante::urlWhatsApp($fila),
        ];
    }

    responderJson([
        'ok'             => true,
        'restaurantes'   => $items,
        'papelera_count' => $oR->contarPapelera(),
    ]);
}

// --- AJAX JSON: Guardar coordenadas auto-geocodificadas (solo POST) ---
elseif ($esPost && isset($_POST['guardar_coordenadas'])) {
    $id = (int)($_POST['id'] ?? 0);
    $lat = $_POST['latitud'] ?? '';
    $lng = $_POST['longitud'] ?? '';
    $ok = $oR->guardarCoordenadas($id, $lat, $lng);
    responderJson([
        'ok'    => $ok,
        'error' => $ok ? null : ($oR->ultimoError ?: 'No se pudieron guardar las coordenadas.'),
    ]);
}

// --- EXPORTACIÓN: Descargar listado actual en CSV ---
elseif (isset($_REQUEST['exportar_csv'])) {
    $filtros['solo_papelera'] = false;
    $resultados = $oR->buscarRestaurantes($filtros);
    $oR->exportarCSV($resultados);
}

// --- ACCIÓN: Alternar estado Visitado <-> Pendiente en 1 clic (solo POST) ---
elseif ($esPost && isset($_POST['alternar_estado'])) {
    $id = (int)($_POST['id'] ?? 0);
    $nuevo = $oR->alternarEstado($id);
    if ($nuevo !== false) {
        $msgToast = ($nuevo === 'visitado')
            ? 'Marcado como visitado.'
            : 'Marcado como pendiente de ir.';
        echo '<div class="d-none" data-toast="' . htmlspecialchars($msgToast, ENT_QUOTES, 'UTF-8') . '" data-toast-type="success"></div>';
    } else {
        $errToast = $oR->ultimoError ?: 'No se pudo actualizar el estado.';
        echo '<div class="d-none" data-toast="' . htmlspecialchars($errToast, ENT_QUOTES, 'UTF-8') . '" data-toast-type="danger"></div>';
    }
    renderizarTabla($oR, $filtros, false);
}

// --- ACCIÓN: Mover a Papelera (solo POST, con opción Deshacer) ---
elseif ($esPost && isset($_POST['borrar'])) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        renderizarAlerta('danger', 'ID no especificado para borrar.', false);
    } elseif ($oR->borrar($id)) {
        $btnDeshacer = '<button type="button" class="btn btn-sm btn-outline-success" onclick="restaurarRestaurante(' . $id . ', false)">'
            . '<i class="bi bi-arrow-counterclockwise"></i> Deshacer'
            . '</button>';
        renderizarAlerta('success', 'Restaurante movido a la papelera.', true, 'bi-trash3', $btnDeshacer);
    } else {
        renderizarAlerta('danger', $oR->ultimoError ?: 'No se pudo mover a la papelera.', true);
    }
    renderizarTabla($oR, $filtros, false);
}

// --- ACCIÓN: Restaurar desde Papelera (solo POST) ---
elseif ($esPost && isset($_POST['restaurar'])) {
    $id = (int)($_POST['id'] ?? 0);
    $desdePapelera = !empty($_POST['desde_papelera']) && $_POST['desde_papelera'] !== '0';
    if ($id > 0 && $oR->restaurar($id)) {
        renderizarAlerta('success', 'Restaurante restaurado correctamente.', true, 'bi-check-circle');
    } else {
        renderizarAlerta('danger', $oR->ultimoError ?: 'No se pudo restaurar el restaurante.', true);
    }
    renderizarTabla($oR, $filtros, $desdePapelera);
}

// --- ACCIÓN: Borrado definitivo desde Papelera (solo POST) ---
elseif ($esPost && isset($_POST['borrar_definitivo'])) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0 && $oR->borrarDefinitivo($id)) {
        renderizarAlerta('warning', 'Restaurante eliminado definitivamente.', true, 'bi-x-circle');
    } else {
        renderizarAlerta('danger', $oR->ultimoError ?: 'No se pudo eliminar definitivamente.', true);
    }
    renderizarTabla($oR, $filtros, true);
}

// Rechazar intentos de borrado por GET
elseif (isset($_GET['borrar']) || isset($_GET['borrar_restaurante'])) {
    http_response_code(405);
    renderizarAlerta('warning', 'La operación de borrado solo está permitida mediante POST.', false);
}

// --- ACCIÓN: Insertar o Modificar (Formulario Alta, solo POST) ---
elseif ($esPost && isset($_POST['action'])) {
    $accion = trim((string)$_POST['action']);
    if ($accion !== 'insertar' && $accion !== 'modificar') {
        http_response_code(400);
        renderizarAlerta('danger', 'Acción no válida.', false);
        exit;
    }

    $oR->mapear($_POST);
    if ($accion === 'insertar') {
        $resultado = $oR->insertar();
        $mensaje = $resultado
            ? 'Insertado correctamente.'
            : ($oR->ultimoError ?: 'No se ha podido insertar el restaurante.');
    } else {
        $resultado = $oR->modificar();
        $mensaje = $resultado
            ? 'Modificado correctamente.'
            : ($oR->ultimoError ?: 'No se ha podido modificar el restaurante.');
    }

    renderizarAlerta($resultado ? 'success' : 'danger', $mensaje, false);

    if ($resultado) {
        echo '<p class="text-center text-muted"><small>Redirigiendo al listado...</small></p>';
        echo '<div id="redirect_flag" style="display:none;">1</div>';
    }
}

// --- VISTA: Editar Restaurante (Cargar formulario) ---
elseif (isset($_REQUEST['editar']) || isset($_REQUEST['editar_restaurante'])) {
    $id = (int)($_REQUEST['id'] ?? 0);
    if ($id > 0 && $oR->leer($id)) {
        include_once __DIR__ . '/restaurants_alta.php';
    } else {
        include_once __DIR__ . '/include/cabecera.php';
        echo '<div class="container m-4 mx-auto" style="max-width: 800px;">';
        renderizarAlerta('danger', 'No se encontró el restaurante especificado.', false);
        echo '<a class="btn btn-secondary" href="./index.php"><i class="bi bi-arrow-left"></i> Volver al listado</a>'
            . '</div></body></html>';
    }
}

// --- UTILIDAD: Mostrar Menjars de la terra ---
elseif (isset($_REQUEST['crea_enlaces_dir'])) {
    Util::crea_enlaces_dir((string)$_REQUEST['crea_enlaces_dir']);
}

// --- Petición no reconocida ---
else {
    http_response_code(400);
    renderizarAlerta('warning', 'Petición no válida o parámetros insuficientes.', false);
}
