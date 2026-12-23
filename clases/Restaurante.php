<?php
include_once __DIR__ . '/BaseDatos.php';
include_once __DIR__ . '/ApiClient.php';

class Restaurante {
    public $id = 0;
    public $id_municipio = 0;
    public $municipio = "";
    public $id_provincia = 0;
    public $provincia = "";
    public $nombre = "";
    public $comentarios = "";
    public $calificacion = "";
    public $estado = "visitado";
    public $precio = "";
    public $telefono = "";
    public $requiere_reserva = 0;
    public $maps_url = "";
    public $latitud = null;
    public $longitud = null;
    public $eliminado = 0;
    public $eliminado_en = null;
    public $ultimoError = "";
    private $bd = null;
    private $api = null;
    private static $esquemaVerificado = false;

    public function __construct($id = 0, $id_municipio = 0, $municipio = "", $id_provincia = 0, $provincia = "", $nombre = "", $comentarios = "", $calificacion = "") {
        if ((int)$id > 0) {
            $this->id = (int)$id;
            $this->id_municipio = (int)$id_municipio;
            $this->municipio = (string)$municipio;
            $this->id_provincia = (int)$id_provincia;
            $this->provincia = (string)$provincia;
            $this->nombre = (string)$nombre;
            $this->comentarios = (string)$comentarios;
            $this->calificacion = (string)$calificacion;
        }
        $this->api = new ApiClient();
        if (!$this->api->isEnabled()) {
            $this->bd = new BaseDatos();
            $this->asegurarEsquema();
        }
    }

    private function usarApi() {
        return $this->api !== null && $this->api->isEnabled();
    }

    private function normalizarFilaApi(array $row) {
        if (!isset($row['prov']) && isset($row['provincia'])) {
            $row['prov'] = $row['provincia'];
        }
        if (!isset($row['municipi']) && isset($row['municipio'])) {
            $row['municipi'] = $row['municipio'];
        }
        return $row;
    }

    private function payloadApi() {
        return [
            'id_municipio'     => (int)$this->id_municipio,
            'nombre'           => $this->nombre,
            'comentarios'      => $this->comentarios,
            'calificacion'     => (string)$this->calificacion,
            'estado'           => $this->estado,
            'precio'           => $this->precio,
            'telefono'         => $this->telefono,
            'requiere_reserva' => (int)$this->requiere_reserva ? 1 : 0,
            'maps_url'         => $this->maps_url,
            'latitud'          => $this->latitud,
            'longitud'         => $this->longitud,
        ];
    }

    private function existeDuplicadoApi($nombre, $idMunicipio, $excluirId = 0) {
        $res = $this->api->request('GET', '/api/restaurantes', null, [
            'nombre'    => $nombre,
            'municipio' => (int)$idMunicipio,
            'papelera'  => '0',
        ]);
        if (!$res['ok'] || !is_array($res['data'])) {
            $this->ultimoError = $res['error'] ?: "Error al comprobar duplicados.";
            return null;
        }
        $objetivo = function_exists('mb_strtolower') ? mb_strtolower($nombre, 'UTF-8') : strtolower($nombre);
        foreach ($res['data'] as $row) {
            if ((int)($row['id'] ?? 0) === (int)$excluirId) {
                continue;
            }
            if ((int)($row['id_municipio'] ?? 0) !== (int)$idMunicipio) {
                continue;
            }
            $actual = trim((string)($row['nombre'] ?? ''));
            $actualLower = function_exists('mb_strtolower') ? mb_strtolower($actual, 'UTF-8') : strtolower($actual);
            if ($actualLower === $objetivo) {
                return true;
            }
        }
        return false;
    }

    /**
     * Comprueba si la tabla `restaurantes` tiene las columnas nuevas y, si faltan
     * (p. ej. al subir la app a un hosting sin phpMyAdmin), las añade automáticamente sin perder datos.
     */
    public function asegurarEsquema($tabla = 'restaurantes') {
        if ($this->usarApi()) {
            return true;
        }
        if ($tabla === 'restaurantes' && self::$esquemaVerificado) {
            return true;
        }
        // Solo permitimos nombres de tabla seguros
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabla)) {
            return false;
        }
        $pdo = $this->bd->conectar();
        if (!$pdo) {
            return false;
        }

        try {
            $cols = array_column($pdo->query("SHOW COLUMNS FROM `{$tabla}`")->fetchAll(), 'Field');
            $faltan = [];

            if (!in_array('estado', $cols, true)) {
                $faltan['estado'] = "ADD COLUMN `estado` enum('visitado','pendiente') NOT NULL DEFAULT 'visitado' AFTER `calificacion`";
            }
            if (!in_array('precio', $cols, true)) {
                $faltan['precio'] = "ADD COLUMN `precio` enum('','€','€€','€€€') NOT NULL DEFAULT '' AFTER `estado`";
            }
            if (!in_array('telefono', $cols, true)) {
                $faltan['telefono'] = "ADD COLUMN `telefono` varchar(20) NOT NULL DEFAULT '' AFTER `precio`";
            }
            if (!in_array('requiere_reserva', $cols, true)) {
                $faltan['requiere_reserva'] = "ADD COLUMN `requiere_reserva` tinyint(1) NOT NULL DEFAULT 0 AFTER `telefono`";
            }
            if (!in_array('maps_url', $cols, true)) {
                $faltan['maps_url'] = "ADD COLUMN `maps_url` varchar(255) NOT NULL DEFAULT '' AFTER `requiere_reserva`";
            }
            if (!in_array('latitud', $cols, true)) {
                $faltan['latitud'] = "ADD COLUMN `latitud` decimal(10,7) DEFAULT NULL AFTER `maps_url`";
            }
            if (!in_array('longitud', $cols, true)) {
                $faltan['longitud'] = "ADD COLUMN `longitud` decimal(10,7) DEFAULT NULL AFTER `latitud`";
            }
            if (!in_array('eliminado', $cols, true)) {
                $faltan['eliminado'] = "ADD COLUMN `eliminado` tinyint(1) NOT NULL DEFAULT 0 AFTER `longitud`";
            }
            if (!in_array('eliminado_en', $cols, true)) {
                $faltan['eliminado_en'] = "ADD COLUMN `eliminado_en` datetime DEFAULT NULL AFTER `eliminado`";
            }

            if (!empty($faltan)) {
                $alterParts = array_merge(
                    [
                        "MODIFY `nombre` varchar(100) NOT NULL",
                        "MODIFY `comentarios` varchar(500) NOT NULL",
                    ],
                    array_values($faltan)
                );
                $pdo->exec("ALTER TABLE `{$tabla}` " . implode(', ', $alterParts));

                // Añadir índices si no existen todavía
                $indices = array_column($pdo->query("SHOW INDEX FROM `{$tabla}`")->fetchAll(), 'Key_name');
                if (!in_array('idx_restaurantes_eliminado', $indices, true)) {
                    $pdo->exec("ALTER TABLE `{$tabla}` ADD KEY `idx_restaurantes_eliminado` (`eliminado`)");
                }
                if (!in_array('idx_restaurantes_estado', $indices, true)) {
                    $pdo->exec("ALTER TABLE `{$tabla}` ADD KEY `idx_restaurantes_estado` (`estado`)");
                }

                // Solo la primera vez que se añade `estado`, marcamos los que indicaban "pendent"
                if (isset($faltan['estado'])) {
                    $pdo->exec("UPDATE `{$tabla}` SET `estado` = 'pendiente' WHERE `comentarios` LIKE '%pendent%'");
                }
            }

            if ($tabla === 'restaurantes') {
                self::$esquemaVerificado = true;
            }
            return true;
        } catch (PDOException $e) {
            error_log('[Restaurante::asegurarEsquema] ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Asigna únicamente los campos permitidos del restaurante.
     */
    public function mapear($rows) {
        if (!is_array($rows) || empty($rows)) {
            return;
        }
        $data = (isset($rows[0]) && is_array($rows[0])) ? $rows[0] : $rows;

        if (array_key_exists('id', $data)) {
            $this->id = (int)$data['id'];
        }
        if (array_key_exists('id_municipio', $data)) {
            $this->id_municipio = (int)$data['id_municipio'];
        }
        if (array_key_exists('id_provincia', $data)) {
            $this->id_provincia = (int)$data['id_provincia'];
        }
        if (array_key_exists('municipio', $data)) {
            $this->municipio = trim((string)$data['municipio']);
        }
        if (array_key_exists('provincia', $data)) {
            $this->provincia = trim((string)$data['provincia']);
        }
        if (array_key_exists('nombre', $data)) {
            $this->nombre = trim((string)$data['nombre']);
        }
        if (array_key_exists('comentarios', $data)) {
            $this->comentarios = trim((string)$data['comentarios']);
        }
        if (array_key_exists('calificacion', $data)) {
            $this->calificacion = trim((string)$data['calificacion']);
        }
        if (array_key_exists('estado', $data)) {
            $est = trim((string)$data['estado']);
            $this->estado = in_array($est, ['visitado', 'pendiente'], true) ? $est : 'visitado';
        }
        if (array_key_exists('precio', $data)) {
            $pr = trim((string)$data['precio']);
            $this->precio = in_array($pr, ['', '€', '€€', '€€€'], true) ? $pr : '';
        }
        if (array_key_exists('telefono', $data)) {
            $this->telefono = trim((string)$data['telefono']);
        }
        // En formularios HTML un checkbox desmarcado no llega en $_POST
        if (array_key_exists('requiere_reserva', $data)) {
            $this->requiere_reserva = (!empty($data['requiere_reserva']) && $data['requiere_reserva'] !== '0') ? 1 : 0;
        } elseif (array_key_exists('action', $data)) {
            $this->requiere_reserva = 0;
        }
        if (array_key_exists('maps_url', $data)) {
            $this->maps_url = trim((string)$data['maps_url']);
        }
        if (array_key_exists('latitud', $data)) {
            $lat = trim((string)$data['latitud']);
            $this->latitud = ($lat === '') ? null : str_replace(',', '.', $lat);
        }
        if (array_key_exists('longitud', $data)) {
            $lng = trim((string)$data['longitud']);
            $this->longitud = ($lng === '') ? null : str_replace(',', '.', $lng);
        }
        if (array_key_exists('eliminado', $data)) {
            $this->eliminado = ((int)$data['eliminado'] === 1) ? 1 : 0;
        }
        if (array_key_exists('eliminado_en', $data)) {
            $this->eliminado_en = $data['eliminado_en'];
        }

        if ($this->id_municipio > 0 && (!$this->usarApi() || $this->municipio === '' || $this->id_provincia <= 0)) {
            $muni = $this->Municipio($this->id_municipio);
            if ($muni !== null) {
                $this->municipio = $muni;
            }
            $this->Provincia($this->id_municipio);
        }
    }

    /**
     * Calcula la longitud en caracteres UTF-8 sin requerir obligatoriamente ext-mbstring.
     */
    private function longitudTexto($texto) {
        if (function_exists('mb_strlen')) {
            return mb_strlen($texto, 'UTF-8');
        }
        $count = @preg_match_all('/./us', $texto);
        return ($count !== false) ? $count : strlen($texto);
    }

    /**
     * Valida los datos del restaurante antes de insertar o modificar.
     */
    public function validar() {
        $this->ultimoError = "";
        if ($this->id_municipio <= 0) {
            $this->ultimoError = "Debes seleccionar un municipio válido.";
            return false;
        }
        if ($this->nombre === "") {
            $this->ultimoError = "El nombre del restaurante es obligatorio.";
            return false;
        }
        if ($this->longitudTexto($this->nombre) > 100) {
            $this->ultimoError = "El nombre no puede superar los 100 caracteres.";
            return false;
        }
        if ($this->longitudTexto($this->comentarios) > 500) {
            $this->ultimoError = "Los comentarios no pueden superar los 500 caracteres.";
            return false;
        }
        if (!in_array((string)$this->calificacion, ['1', '2', '3', '4', '5'], true)) {
            $this->ultimoError = "La calificación debe estar entre 1 y 5.";
            return false;
        }
        if (!in_array($this->estado, ['visitado', 'pendiente'], true)) {
            $this->ultimoError = "El estado no es válido.";
            return false;
        }
        if (!in_array($this->precio, ['', '€', '€€', '€€€'], true)) {
            $this->ultimoError = "El rango de precio no es válido.";
            return false;
        }
        if ($this->longitudTexto($this->telefono) > 20) {
            $this->ultimoError = "El teléfono no puede superar los 20 caracteres.";
            return false;
        }
        if ($this->maps_url !== "") {
            if ($this->longitudTexto($this->maps_url) > 255 || !preg_match('#^https?://#i', $this->maps_url)) {
                $this->ultimoError = "El enlace de Google Maps debe empezar por http:// o https:// (máx. 255 caracteres).";
                return false;
            }
        }
        if ($this->latitud !== null || $this->longitud !== null) {
            if ($this->latitud === null || $this->longitud === null || !is_numeric($this->latitud) || !is_numeric($this->longitud)) {
                $this->ultimoError = "Las coordenadas (latitud y longitud) deben ser numéricas y estar ambas rellenas o vacías.";
                return false;
            }
            $latVal = (float)$this->latitud;
            $lngVal = (float)$this->longitud;
            if ($latVal < -90 || $latVal > 90 || $lngVal < -180 || $lngVal > 180) {
                $this->ultimoError = "Las coordenadas están fuera de rango válido.";
                return false;
            }
            $this->latitud = round($latVal, 7);
            $this->longitud = round($lngVal, 7);
        }
        return true;
    }

    public function leer($id, $incluirEliminados = false) {
        $id = (int)$id;
        if ($id <= 0) {
            return false;
        }
        if ($this->usarApi()) {
            $res = $this->api->request('GET', "/api/restaurantes/{$id}");
            if (!$res['ok'] || !is_array($res['data'])) {
                return false;
            }
            if (!$incluirEliminados && !empty($res['data']['eliminado'])) {
                return false;
            }
            $this->mapear($this->normalizarFilaApi($res['data']));
            return true;
        }
        $sql = $incluirEliminados
            ? "SELECT * FROM restaurantes WHERE id = ?"
            : "SELECT * FROM restaurantes WHERE id = ? AND eliminado = 0";
        $rows = $this->bd->consulta_preparada($sql, [$id]);
        if (empty($rows)) {
            return false;
        }
        $this->mapear($rows);
        return true;
    }

    public function Municipio($id_municipio) {
        if ($this->usarApi()) {
            if ($this->id_provincia > 0) {
                $res = $this->api->request('GET', '/api/municipios', null, ['provincia' => (int)$this->id_provincia]);
                if ($res['ok'] && is_array($res['data'])) {
                    foreach ($res['data'] as $m) {
                        if ((int)($m['id'] ?? 0) === (int)$id_municipio) {
                            return $m['nombre'];
                        }
                    }
                }
            }
            return ($this->municipio !== '') ? $this->municipio : null;
        }
        $sql = "SELECT nombre FROM municipios WHERE id = ?";
        $rows = $this->bd->consulta_preparada($sql, [(int)$id_municipio]);
        return (!empty($rows)) ? $rows[0]['nombre'] : null;
    }

    public function Provincia($id_municipio) {
        if ($this->usarApi()) {
            if ($this->id_provincia > 0) {
                $res = $this->api->request('GET', '/api/provincias');
                if ($res['ok'] && is_array($res['data'])) {
                    foreach ($res['data'] as $p) {
                        if ((int)($p['id'] ?? 0) === (int)$this->id_provincia) {
                            $this->provincia = $p['nombre'];
                            return $p['nombre'];
                        }
                    }
                }
            }
            return ($this->provincia !== '') ? $this->provincia : null;
        }
        $sql = "SELECT p.id AS id_provincia, p.nombre AS provincia
                FROM provincias p
                JOIN municipios m ON p.id = m.id_provincia
                WHERE m.id = ?";
        $rows = $this->bd->consulta_preparada($sql, [(int)$id_municipio]);
        if (!empty($rows)) {
            $this->id_provincia = (int)$rows[0]['id_provincia'];
            $this->provincia = $rows[0]['provincia'];
            return $rows[0]['provincia'];
        }
        return null;
    }

    /**
     * Cuenta los restaurantes en la papelera.
     */
    public function contarPapelera() {
        if ($this->usarApi()) {
            $res = $this->api->request('GET', '/api/restaurantes/papelera/count');
            return ($res['ok'] && is_array($res['data'])) ? (int)($res['data']['count'] ?? 0) : 0;
        }
        $rows = $this->bd->consulta("SELECT COUNT(*) AS total FROM restaurantes WHERE eliminado = 1");
        return (!empty($rows)) ? (int)$rows[0]['total'] : 0;
    }

    /**
     * Busca restaurantes según filtros avanzados.
     * @param array $filtros
     * @return array|null
     */
    public function buscarRestaurantes($filtros = []) {
        $soloPapelera = !empty($filtros['solo_papelera']);

        if ($this->usarApi()) {
            $query = ['papelera' => $soloPapelera ? '1' : '0'];
            if (!$soloPapelera) {
                $id_municipio = trim((string)($filtros['id_municipio'] ?? ''));
                $id_provincia = trim((string)($filtros['id_provincia'] ?? ''));
                $q = trim((string)($filtros['q'] ?? ''));
                $calMin = trim((string)($filtros['calificacion_min'] ?? ''));
                $estado = trim((string)($filtros['estado'] ?? ''));
                $soloReserva = !empty($filtros['requiere_reserva']);
                $orden = (string)($filtros['orden'] ?? 'ubicacion');

                if ($id_municipio !== "" && $id_municipio !== "TODOS" && $id_municipio !== "TODAS" && ctype_digit($id_municipio)) {
                    $query['municipio'] = $id_municipio;
                } elseif ($id_provincia !== "" && $id_provincia !== "TODOS" && $id_provincia !== "TODAS" && ctype_digit($id_provincia)) {
                    $query['provincia'] = $id_provincia;
                }
                if ($q !== "") {
                    $query['nombre'] = $q;
                }
                if (in_array($calMin, ['1', '2', '3', '4', '5'], true)) {
                    $query['calificacion_min'] = $calMin;
                }
                if (in_array($estado, ['visitado', 'pendiente'], true)) {
                    $query['estado'] = $estado;
                }
                if ($soloReserva) {
                    $query['requiere_reserva'] = '1';
                }
                $query['orden'] = $orden;
            }

            $res = $this->api->request('GET', '/api/restaurantes', null, $query);
            if (!$res['ok'] || !is_array($res['data'])) {
                $this->ultimoError = $res['error'] ?: 'Error al consultar la API.';
                return null;
            }

            $rows = array_map([$this, 'normalizarFilaApi'], $res['data']);
            if ($soloPapelera) {
                usort($rows, function ($a, $b) {
                    $cmp = strcmp((string)($b['eliminado_en'] ?? ''), (string)($a['eliminado_en'] ?? ''));
                    return ($cmp !== 0) ? $cmp : ((int)($b['id'] ?? 0) <=> (int)($a['id'] ?? 0));
                });
            }
            return $rows;
        }

        $params = [];
        $where = [];

        $where[] = $soloPapelera ? "r.eliminado = 1" : "r.eliminado = 0";

        $sql = "SELECT p.nombre AS prov, m.nombre AS municipi, r.id, r.nombre, r.comentarios,
                       r.calificacion, r.estado, r.precio, r.telefono, r.requiere_reserva,
                       r.maps_url, r.latitud, r.longitud, r.eliminado_en
                FROM restaurantes r
                JOIN municipios m ON m.id = r.id_municipio
                JOIN provincias p ON p.id = m.id_provincia";

        if (!$soloPapelera) {
            $id_municipio = trim((string)($filtros['id_municipio'] ?? ''));
            $id_provincia = trim((string)($filtros['id_provincia'] ?? ''));
            $q = trim((string)($filtros['q'] ?? ''));
            $calMin = trim((string)($filtros['calificacion_min'] ?? ''));
            $estado = trim((string)($filtros['estado'] ?? ''));
            $soloReserva = !empty($filtros['requiere_reserva']);

            if ($id_municipio !== "" && $id_municipio !== "TODOS" && $id_municipio !== "TODAS" && ctype_digit($id_municipio)) {
                $where[] = "r.id_municipio = ?";
                $params[] = (int)$id_municipio;
            } elseif ($id_provincia !== "" && $id_provincia !== "TODOS" && $id_provincia !== "TODAS" && ctype_digit($id_provincia)) {
                $where[] = "m.id_provincia = ?";
                $params[] = (int)$id_provincia;
            }

            if ($q !== "") {
                $where[] = "(r.nombre LIKE ? OR r.comentarios LIKE ?)";
                $like = "%" . $q . "%";
                $params[] = $like;
                $params[] = $like;
            }

            if (in_array($calMin, ['1', '2', '3', '4', '5'], true)) {
                $where[] = "CAST(r.calificacion AS UNSIGNED) >= ?";
                $params[] = (int)$calMin;
            }

            if (in_array($estado, ['visitado', 'pendiente'], true)) {
                $where[] = "r.estado = ?";
                $params[] = $estado;
            }

            if ($soloReserva) {
                $where[] = "r.requiere_reserva = 1";
            }
        }

        $sql .= " WHERE " . implode(" AND ", $where);

        if ($soloPapelera) {
            $sql .= " ORDER BY r.eliminado_en DESC, r.id DESC";
        } else {
            $orden = (string)($filtros['orden'] ?? 'ubicacion');
            switch ($orden) {
                case 'nota_desc':
                    $sql .= " ORDER BY CAST(r.calificacion AS UNSIGNED) DESC, r.nombre ASC";
                    break;
                case 'nombre_asc':
                    $sql .= " ORDER BY r.nombre ASC, p.nombre ASC";
                    break;
                case 'recientes':
                    $sql .= " ORDER BY r.id DESC";
                    break;
                case 'ubicacion':
                default:
                    $sql .= " ORDER BY p.nombre ASC, m.nombre ASC, r.nombre ASC";
                    break;
            }
        }

        return $this->bd->consulta_preparada($sql, $params);
    }

    /**
     * Borrado seguro (mueve el restaurante a la papelera).
     */
    public function borrar($id) {
        $id = (int)$id;
        if ($id <= 0) {
            $this->ultimoError = "ID de restaurante no válido.";
            return false;
        }
        if ($this->usarApi()) {
            $res = $this->api->request('DELETE', "/api/restaurantes/{$id}");
            if (!$res['ok']) {
                $this->ultimoError = $res['error'] ?: "No se ha podido mover el restaurante a la papelera.";
                return false;
            }
            return true;
        }
        $sql = "UPDATE restaurantes SET eliminado = 1, eliminado_en = NOW() WHERE id = ? AND eliminado = 0";
        $nborrados = $this->bd->ejecucion_preparada($sql, [$id]);
        if ($nborrados === false) {
            $this->ultimoError = $this->bd->error ?: "No se ha podido mover el restaurante a la papelera.";
            return false;
        }
        if ($nborrados === 0) {
            $this->ultimoError = "No se encontró el restaurante indicado.";
            return false;
        }
        return true;
    }

    /**
     * Restaura un restaurante desde la papelera.
     */
    public function restaurar($id) {
        $id = (int)$id;
        if ($id <= 0) {
            $this->ultimoError = "ID de restaurante no válido.";
            return false;
        }
        if ($this->usarApi()) {
            $res = $this->api->request('POST', "/api/restaurantes/{$id}/restaurar");
            if (!$res['ok']) {
                $this->ultimoError = $res['error'] ?: "No se ha podido restaurar el restaurante.";
                return false;
            }
            return true;
        }
        $sql = "UPDATE restaurantes SET eliminado = 0, eliminado_en = NULL WHERE id = ? AND eliminado = 1";
        $n = $this->bd->ejecucion_preparada($sql, [$id]);
        if ($n === false) {
            $this->ultimoError = $this->bd->error ?: "No se ha podido restaurar el restaurante.";
            return false;
        }
        if ($n === 0) {
            $this->ultimoError = "El restaurante no estaba en la papelera.";
            return false;
        }
        return true;
    }

    /**
     * Elimina definitivamente un restaurante que está en la papelera.
     */
    public function borrarDefinitivo($id) {
        $id = (int)$id;
        if ($id <= 0) {
            $this->ultimoError = "ID de restaurante no válido.";
            return false;
        }
        if ($this->usarApi()) {
            $res = $this->api->request('DELETE', "/api/restaurantes/{$id}", null, ['permanente' => '1']);
            if (!$res['ok']) {
                $this->ultimoError = $res['error'] ?: "No se ha podido eliminar definitivamente el restaurante.";
                return false;
            }
            return true;
        }
        $sql = "DELETE FROM restaurantes WHERE id = ? AND eliminado = 1";
        $n = $this->bd->ejecucion_preparada($sql, [$id]);
        if ($n === false) {
            $this->ultimoError = $this->bd->error ?: "No se ha podido eliminar definitivamente el restaurante.";
            return false;
        }
        if ($n === 0) {
            $this->ultimoError = "El restaurante no se encontró en la papelera.";
            return false;
        }
        return true;
    }

    /**
     * Inserta un nuevo restaurante.
     */
    public function insertar() {
        if (!$this->validar()) {
            return false;
        }

        if ($this->usarApi()) {
            $dup = $this->existeDuplicadoApi($this->nombre, $this->id_municipio);
            if ($dup === null) {
                return false;
            }
            if ($dup) {
                $this->ultimoError = "Ya existe un restaurante con ese nombre en el mismo municipio.";
                return false;
            }
            $res = $this->api->request('POST', '/api/restaurantes', $this->payloadApi());
            if (!$res['ok']) {
                $this->ultimoError = $res['error'] ?: "No se ha podido insertar el restaurante.";
                return false;
            }
            return true;
        }

        $sql_check = "SELECT COUNT(*) AS total FROM restaurantes WHERE nombre = ? AND id_municipio = ? AND eliminado = 0";
        $res = $this->bd->consulta_preparada($sql_check, [$this->nombre, $this->id_municipio]);
        if ($res === null) {
            $this->ultimoError = $this->bd->error ?: "Error al comprobar duplicados.";
            return false;
        }
        if ((int)$res[0]['total'] > 0) {
            $this->ultimoError = "Ya existe un restaurante con ese nombre en el mismo municipio.";
            return false;
        }

        $sql = "INSERT INTO restaurantes
                    (nombre, comentarios, calificacion, id_municipio, estado, precio, telefono, requiere_reserva, maps_url, latitud, longitud)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $ninsertados = $this->bd->ejecucion_preparada($sql, [
            $this->nombre,
            $this->comentarios,
            (string)$this->calificacion,
            $this->id_municipio,
            $this->estado,
            $this->precio,
            $this->telefono,
            $this->requiere_reserva,
            $this->maps_url,
            $this->latitud,
            $this->longitud,
        ]);
        if ($ninsertados === false || $ninsertados === 0) {
            $this->ultimoError = $this->bd->error ?: "No se ha podido insertar el restaurante.";
            return false;
        }
        return true;
    }

    /**
     * Modifica un restaurante existente.
     */
    public function modificar() {
        if ($this->id <= 0) {
            $this->ultimoError = "ID de restaurante no válido.";
            return false;
        }
        if (!$this->validar()) {
            return false;
        }

        if ($this->usarApi()) {
            $dup = $this->existeDuplicadoApi($this->nombre, $this->id_municipio, $this->id);
            if ($dup === null) {
                return false;
            }
            if ($dup) {
                $this->ultimoError = "Ya existe otro restaurante con ese nombre en el mismo municipio.";
                return false;
            }
            $res = $this->api->request('PUT', "/api/restaurantes/{$this->id}", $this->payloadApi());
            if (!$res['ok']) {
                $this->ultimoError = $res['error'] ?: "No se ha podido modificar el restaurante.";
                return false;
            }
            return true;
        }

        $sql_check = "SELECT COUNT(*) AS total FROM restaurantes WHERE nombre = ? AND id_municipio = ? AND id <> ? AND eliminado = 0";
        $res = $this->bd->consulta_preparada($sql_check, [$this->nombre, $this->id_municipio, $this->id]);
        if ($res === null) {
            $this->ultimoError = $this->bd->error ?: "Error al comprobar duplicados.";
            return false;
        }
        if ((int)$res[0]['total'] > 0) {
            $this->ultimoError = "Ya existe otro restaurante con ese nombre en el mismo municipio.";
            return false;
        }

        $sql = "UPDATE restaurantes
                SET nombre = ?, id_municipio = ?, comentarios = ?, calificacion = ?,
                    estado = ?, precio = ?, telefono = ?, requiere_reserva = ?, maps_url = ?,
                    latitud = ?, longitud = ?
                WHERE id = ? AND eliminado = 0";
        $nmodificados = $this->bd->ejecucion_preparada($sql, [
            $this->nombre,
            $this->id_municipio,
            $this->comentarios,
            (string)$this->calificacion,
            $this->estado,
            $this->precio,
            $this->telefono,
            $this->requiere_reserva,
            $this->maps_url,
            $this->latitud,
            $this->longitud,
            $this->id,
        ]);
        if ($nmodificados === false) {
            $this->ultimoError = $this->bd->error ?: "No se ha podido modificar el restaurante.";
            return false;
        }
        return true;
    }

    /**
     * Alterna el estado entre 'visitado' y 'pendiente' en 1 clic.
     * Devuelve el nuevo estado ('visitado'|'pendiente') o false en caso de error.
     */
    public function alternarEstado($id) {
        $id = (int)$id;
        if ($id <= 0) {
            $this->ultimoError = "ID de restaurante no válido.";
            return false;
        }
        if ($this->usarApi()) {
            $res = $this->api->request('POST', "/api/restaurantes/{$id}/alternar-estado");
            if (!$res['ok'] || !is_array($res['data'])) {
                $this->ultimoError = $res['error'] ?: "No se pudo cambiar el estado.";
                return false;
            }
            return (string)($res['data']['estado'] ?? 'visitado');
        }
        $rows = $this->bd->consulta_preparada("SELECT estado FROM restaurantes WHERE id = ? AND eliminado = 0", [$id]);
        if (empty($rows)) {
            $this->ultimoError = "No se encontró el restaurante indicado.";
            return false;
        }
        $nuevo = ($rows[0]['estado'] === 'pendiente') ? 'visitado' : 'pendiente';
        $res = $this->bd->ejecucion_preparada("UPDATE restaurantes SET estado = ? WHERE id = ? AND eliminado = 0", [$nuevo, $id]);
        if ($res === false) {
            $this->ultimoError = $this->bd->error ?: "No se pudo cambiar el estado.";
            return false;
        }
        return $nuevo;
    }

    /**
     * Guarda únicamente las coordenadas de un restaurante existente (usado por la auto-ubicación del mapa).
     */
    public function guardarCoordenadas($id, $latitud, $longitud) {
        $id = (int)$id;
        if ($id <= 0 || !is_numeric($latitud) || !is_numeric($longitud)) {
            $this->ultimoError = "Datos de coordenadas no válidos.";
            return false;
        }
        $lat = round((float)$latitud, 7);
        $lng = round((float)$longitud, 7);
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            $this->ultimoError = "Coordenadas fuera de rango.";
            return false;
        }
        if ($this->usarApi()) {
            $actual = $this->api->request('GET', "/api/restaurantes/{$id}");
            if (!$actual['ok'] || !is_array($actual['data']) || !empty($actual['data']['eliminado'])) {
                $this->ultimoError = $actual['error'] ?: "No se encontró el restaurante indicado.";
                return false;
            }
            $row = $actual['data'];
            $payload = [
                'id_municipio'     => (int)$row['id_municipio'],
                'nombre'           => (string)$row['nombre'],
                'comentarios'      => (string)($row['comentarios'] ?? ''),
                'calificacion'     => (string)($row['calificacion'] ?? '4'),
                'estado'           => (string)($row['estado'] ?? 'visitado'),
                'precio'           => (string)($row['precio'] ?? ''),
                'telefono'         => (string)($row['telefono'] ?? ''),
                'requiere_reserva' => !empty($row['requiere_reserva']) ? 1 : 0,
                'maps_url'         => (string)($row['maps_url'] ?? ''),
                'latitud'          => $lat,
                'longitud'         => $lng,
            ];
            $res = $this->api->request('PUT', "/api/restaurantes/{$id}", $payload);
            if (!$res['ok']) {
                $this->ultimoError = $res['error'] ?: "No se pudieron guardar las coordenadas.";
                return false;
            }
            return true;
        }
        $sql = "UPDATE restaurantes SET latitud = ?, longitud = ? WHERE id = ? AND eliminado = 0";
        $res = $this->bd->ejecucion_preparada($sql, [$lat, $lng, $id]);
        if ($res === false) {
            $this->ultimoError = $this->bd->error ?: "No se pudieron guardar las coordenadas.";
            return false;
        }
        return true;
    }

    // ---- Helpers de presentación ----

    public static function urlGoogleMaps($fila) {
        $custom = trim((string)($fila['maps_url'] ?? ''));
        if ($custom !== '' && preg_match('#^https?://#i', $custom)) {
            return $custom;
        }
        if (isset($fila['latitud'], $fila['longitud']) && $fila['latitud'] !== '' && $fila['longitud'] !== '') {
            return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($fila['latitud'] . ',' . $fila['longitud']);
        }
        $consulta = trim(($fila['nombre'] ?? '') . ', ' . ($fila['municipi'] ?? '') . ', ' . ($fila['prov'] ?? ''));
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($consulta);
    }

    public static function urlWhatsApp($fila) {
        $nota = (int)($fila['calificacion'] ?? 0);
        $estrellas = str_repeat('⭐', max(0, min(5, $nota)));
        $lineas = [];
        $lineas[] = '🍽️ *' . trim((string)($fila['nombre'] ?? '')) . '* (' . ($fila['municipi'] ?? '') . ', ' . ($fila['prov'] ?? '') . ')';

        $meta = [];
        $meta[] = $estrellas . ' ' . $nota . '/5';
        if (!empty($fila['precio'])) {
            $meta[] = $fila['precio'];
        }
        if (($fila['estado'] ?? 'visitado') === 'pendiente') {
            $meta[] = '📌 Pendiente de ir';
        }
        if (!empty($fila['requiere_reserva'])) {
            $meta[] = '📅 Conviene reservar';
        }
        $lineas[] = implode(' · ', $meta);

        if (!empty($fila['telefono'])) {
            $lineas[] = '📞 ' . $fila['telefono'];
        }
        if (!empty($fila['comentarios'])) {
            $lineas[] = '📝 ' . trim((string)$fila['comentarios']);
        }
        $lineas[] = '📍 ' . self::urlGoogleMaps($fila);

        return 'https://wa.me/?text=' . rawurlencode(implode("\n", $lineas));
    }

    public static function renderEstrellas($calificacion) {
        $nota = max(0, min(5, (int)$calificacion));
        $html = '<span class="estrellas-display text-nowrap" aria-label="' . $nota . ' de 5 estrellas" title="' . $nota . ' / 5">';
        for ($i = 1; $i <= 5; $i++) {
            if ($i <= $nota) {
                $html .= '<i class="bi bi-star-fill text-warning"></i>';
            } else {
                $html .= '<i class="bi bi-star text-secondary opacity-50"></i>';
            }
        }
        $html .= ' <small class="text-muted fw-semibold">' . $nota . '/5</small></span>';
        return $html;
    }

    private static function renderBadgesMeta($fila, $esPapelera = false) {
        $id = (int)$fila['id'];
        $badges = [];
        $esPendiente = (($fila['estado'] ?? 'visitado') === 'pendiente');
        if ($esPapelera) {
            if ($esPendiente) {
                $badges[] = '<span class="badge bg-warning text-dark"><i class="bi bi-bookmark-star"></i> Pendiente</span>';
            }
        } else {
            if ($esPendiente) {
                $badges[] = '<button type="button" class="badge bg-warning text-dark border-0 badge-toggle" onclick="alternarEstado(' . $id . ')" title="Clic para marcar como visitado"><i class="bi bi-bookmark-star"></i> Pendiente</button>';
            } else {
                $badges[] = '<button type="button" class="badge bg-success-subtle text-success-emphasis border border-success-subtle badge-toggle" onclick="alternarEstado(' . $id . ')" title="Clic para marcar como pendiente"><i class="bi bi-check2"></i> Visitado</button>';
            }
        }
        if (!empty($fila['precio'])) {
            $badges[] = '<span class="badge bg-light text-dark border">' . htmlspecialchars((string)$fila['precio'], ENT_QUOTES, 'UTF-8') . '</span>';
        }
        if (!empty($fila['requiere_reserva'])) {
            $badges[] = '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"><i class="bi bi-calendar-check"></i> Reservar</span>';
        }
        return implode(' ', $badges);
    }

    private static function renderTelefono($telefono) {
        $tel = trim((string)$telefono);
        if ($tel === '') {
            return '';
        }
        $telHref = preg_replace('/[^0-9+]/', '', $tel);
        $telSafe = htmlspecialchars($tel, ENT_QUOTES, 'UTF-8');
        return '<div class="small mt-1"><a href="tel:' . htmlspecialchars($telHref, ENT_QUOTES, 'UTF-8') . '" class="text-decoration-none text-secondary"><i class="bi bi-telephone"></i> ' . $telSafe . '</a></div>';
    }

    /**
     * Renderiza el listado (tabla en escritorio + tarjetas en móvil) y sincroniza el contador de papelera.
     */
    public function mostrar_datos_tabla($filas, $esPapelera = false, $totalPapelera = null) {
        if ($totalPapelera === null) {
            $totalPapelera = $this->contarPapelera();
        }

        echo '<div class="resultados-wrapper" data-papelera-count="' . (int)$totalPapelera . '">';

        if ($filas === null) {
            echo '<div class="alert alert-danger" role="alert">No se pudieron cargar los restaurantes. Comprueba la conexión con la base de datos.</div>';
            echo '</div>';
            return;
        }

        $total = count($filas);

        // Barra superior de resumen y acciones
        echo '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">';
        if ($esPapelera) {
            echo '<div class="d-flex align-items-center gap-2">
                    <h5 class="mb-0"><i class="bi bi-trash3"></i> Papelera <span class="badge bg-secondary">' . $total . '</span></h5>
                  </div>';
            echo '<button type="button" class="btn btn-outline-secondary btn-sm" onclick="volverARestaurantes()">
                    <i class="bi bi-arrow-left"></i> Volver a Restaurantes
                  </button>';
        } else {
            $textoTotal = ($total === 1) ? '1 restaurante' : $total . ' restaurantes';
            echo '<div class="text-muted small"><i class="bi bi-list-ul"></i> Mostrando <strong>' . $textoTotal . '</strong></div>';
            if ($total > 0) {
                echo '<button type="button" class="btn btn-outline-success btn-sm" onclick="exportarCSV()">
                        <i class="bi bi-file-earmark-spreadsheet"></i> Exportar CSV
                      </button>';
            }
        }
        echo '</div>';

        if ($total === 0) {
            $msg = $esPapelera
                ? 'La papelera está vacía.'
                : 'No se encontraron restaurantes con los criterios seleccionados.';
            echo '<div class="alert alert-secondary text-center" role="alert">' . $msg . '</div>';
            echo '</div>';
            return;
        }

        // 1. Vista ESCRITORIO (tabla limpia)
        echo '<div class="table-responsive d-none d-md-block">';
        echo '<table class="table table-striped table-hover align-middle mb-0">';
        echo '<thead class="table-light">
                <tr>
                    <th>Restaurante</th>
                    <th>Ubicación</th>
                    <th>Comentarios</th>
                    <th>Calificación</th>
                    <th class="text-end">Acciones</th>
                </tr>
              </thead>';
        echo '<tbody>';
        foreach ($filas as $fila) {
            $id = (int)$fila['id'];
            $nombreSafe = htmlspecialchars((string)$fila['nombre'], ENT_QUOTES, 'UTF-8');
            $muniSafe = htmlspecialchars((string)$fila['municipi'], ENT_QUOTES, 'UTF-8');
            $provSafe = htmlspecialchars((string)$fila['prov'], ENT_QUOTES, 'UTF-8');
            $comSafe = nl2br(htmlspecialchars((string)$fila['comentarios'], ENT_QUOTES, 'UTF-8'));
            $mapsSafe = htmlspecialchars(self::urlGoogleMaps($fila), ENT_QUOTES, 'UTF-8');
            $waSafe = htmlspecialchars(self::urlWhatsApp($fila), ENT_QUOTES, 'UTF-8');
            $badges = self::renderBadgesMeta($fila, $esPapelera);
            $telHtml = self::renderTelefono($fila['telefono'] ?? '');
            $tieneCoords = ($fila['latitud'] !== null && $fila['latitud'] !== '' && $fila['longitud'] !== null && $fila['longitud'] !== '');

            echo '<tr>';
            echo '<td>
                    <div class="fw-semibold">' . $nombreSafe . '</div>
                    ' . ($badges !== '' ? '<div class="mt-1 d-flex flex-wrap gap-1">' . $badges . '</div>' : '') . '
                    ' . $telHtml . '
                  </td>';
            echo '<td>
                    <div>' . $muniSafe . '</div>
                    <small class="text-muted">' . $provSafe . '</small>
                  </td>';
            echo '<td class="col-comentarios">' . $comSafe . '</td>';
            echo '<td class="text-nowrap">' . self::renderEstrellas($fila['calificacion']) . '</td>';
            echo '<td class="text-end text-nowrap">';
            if ($esPapelera) {
                echo '<button type="button" class="btn btn-success btn-sm me-1" onclick="restaurarRestaurante(' . $id . ', true)" title="Restaurar">
                        <i class="bi bi-arrow-counterclockwise"></i> Restaurar
                      </button>';
                echo '<button type="button" class="btn btn-outline-danger btn-sm"
                        data-id="' . $id . '" data-nombre="' . $nombreSafe . '" data-definitivo="1"
                        onclick="abrirModalBorrado(this)" title="Eliminar definitivamente">
                        <i class="bi bi-x-circle"></i>
                      </button>';
            } else {
                if ($tieneCoords) {
                    echo '<button type="button" class="btn btn-outline-secondary btn-sm me-1" onclick="verEnMapa(' . $id . ')" title="Ver en el mapa interactivo">
                            <i class="bi bi-pin-map-fill"></i>
                          </button>';
                }
                echo '<a class="btn btn-outline-primary btn-sm me-1" href="' . $mapsSafe . '" target="_blank" rel="noopener noreferrer" title="Abrir en Google Maps">
                        <i class="bi bi-geo-alt-fill"></i>
                      </a>';
                echo '<a class="btn btn-outline-success btn-sm me-1" href="' . $waSafe . '" target="_blank" rel="noopener noreferrer" title="Compartir por WhatsApp">
                        <i class="bi bi-whatsapp"></i>
                      </a>';
                echo '<a class="btn btn-warning btn-sm me-1" href="./restaurants_cpanel_controller.php?id=' . urlencode((string)$id) . '&editar=si" title="Editar">
                        <i class="bi bi-pencil"></i>
                      </a>';
                echo '<button type="button" class="btn btn-danger btn-sm"
                        data-id="' . $id . '" data-nombre="' . $nombreSafe . '" data-definitivo="0"
                        onclick="abrirModalBorrado(this)" title="Mover a papelera">
                        <i class="bi bi-trash"></i>
                      </button>';
            }
            echo '</td>';
            echo '</tr>';
        }
        echo '</tbody></table></div>';

        // 2. Vista MÓVIL (tarjetas sin scroll horizontal)
        echo '<div class="d-block d-md-none">';
        foreach ($filas as $fila) {
            $id = (int)$fila['id'];
            $nombreSafe = htmlspecialchars((string)$fila['nombre'], ENT_QUOTES, 'UTF-8');
            $muniSafe = htmlspecialchars((string)$fila['municipi'], ENT_QUOTES, 'UTF-8');
            $provSafe = htmlspecialchars((string)$fila['prov'], ENT_QUOTES, 'UTF-8');
            $comSafe = nl2br(htmlspecialchars((string)$fila['comentarios'], ENT_QUOTES, 'UTF-8'));
            $mapsSafe = htmlspecialchars(self::urlGoogleMaps($fila), ENT_QUOTES, 'UTF-8');
            $waSafe = htmlspecialchars(self::urlWhatsApp($fila), ENT_QUOTES, 'UTF-8');
            $badges = self::renderBadgesMeta($fila, $esPapelera);
            $telHtml = self::renderTelefono($fila['telefono'] ?? '');
            $tieneCoords = ($fila['latitud'] !== null && $fila['latitud'] !== '' && $fila['longitud'] !== null && $fila['longitud'] !== '');

            echo '<div class="card restaurant-card shadow-sm mb-3">';
            echo '<div class="card-body">';
            echo '<div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <h6 class="card-title fw-bold mb-1">' . $nombreSafe . '</h6>
                        <div class="text-muted small"><i class="bi bi-geo-alt"></i> ' . $muniSafe . ' <span class="opacity-75">(' . $provSafe . ')</span></div>
                    </div>
                    <div>' . self::renderEstrellas($fila['calificacion']) . '</div>
                  </div>';
            if ($badges !== '') {
                echo '<div class="mt-2 d-flex flex-wrap gap-1">' . $badges . '</div>';
            }
            echo $telHtml;
            if ($comSafe !== '') {
                echo '<p class="card-text small mt-2 mb-3 text-body-secondary">' . $comSafe . '</p>';
            }
            echo '<div class="d-flex flex-wrap gap-2 pt-2 border-top">';
            if ($esPapelera) {
                echo '<button type="button" class="btn btn-success btn-sm flex-fill" onclick="restaurarRestaurante(' . $id . ', true)">
                        <i class="bi bi-arrow-counterclockwise"></i> Restaurar
                      </button>';
                echo '<button type="button" class="btn btn-outline-danger btn-sm"
                        data-id="' . $id . '" data-nombre="' . $nombreSafe . '" data-definitivo="1"
                        onclick="abrirModalBorrado(this)">
                        <i class="bi bi-x-circle"></i> Eliminar
                      </button>';
            } else {
                if ($tieneCoords) {
                    echo '<button type="button" class="btn btn-outline-secondary btn-sm" onclick="verEnMapa(' . $id . ')" title="Ver en el mapa">
                            <i class="bi bi-pin-map-fill"></i>
                          </button>';
                }
                echo '<a class="btn btn-outline-primary btn-sm flex-fill" href="' . $mapsSafe . '" target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-geo-alt-fill"></i> Maps
                      </a>';
                echo '<a class="btn btn-outline-success btn-sm flex-fill" href="' . $waSafe . '" target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-whatsapp"></i> WhatsApp
                      </a>';
                echo '<a class="btn btn-warning btn-sm" href="./restaurants_cpanel_controller.php?id=' . urlencode((string)$id) . '&editar=si">
                        <i class="bi bi-pencil"></i>
                      </a>';
                echo '<button type="button" class="btn btn-danger btn-sm"
                        data-id="' . $id . '" data-nombre="' . $nombreSafe . '" data-definitivo="0"
                        onclick="abrirModalBorrado(this)">
                        <i class="bi bi-trash"></i>
                      </button>';
            }
            echo '</div></div></div>';
        }
        echo '</div>';

        echo '</div>';
    }

    /**
     * Genera y envía la exportación CSV (UTF-8 con BOM, compatible con Excel/Calc en español).
     */
    public function exportarCSV($filas) {
        $filename = 'restaurantes_colla_' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'Provincia',
            'Municipio',
            'Nombre',
            'Estado',
            'Calificación',
            'Precio',
            'Teléfono',
            'Conviene reservar',
            'Comentarios',
            'Google Maps',
        ], ';');

        if (is_array($filas)) {
            foreach ($filas as $fila) {
                fputcsv($out, [
                    $fila['prov'] ?? '',
                    $fila['municipi'] ?? '',
                    $fila['nombre'] ?? '',
                    (($fila['estado'] ?? 'visitado') === 'pendiente') ? 'Pendiente' : 'Visitado',
                    $fila['calificacion'] ?? '',
                    $fila['precio'] ?? '',
                    $fila['telefono'] ?? '',
                    !empty($fila['requiere_reserva']) ? 'Sí' : 'No',
                    $fila['comentarios'] ?? '',
                    self::urlGoogleMaps($fila),
                ], ';');
            }
        }
        fclose($out);
    }

    /**
     * Rellena las opciones de un select de provincias.
     */
    public function rellenarProvincias($incluirTodos = true, $id_provincia_seleccionada = null) {
        if ($this->usarApi()) {
            $res = $this->api->request('GET', '/api/provincias');
            $datos = ($res['ok'] && is_array($res['data'])) ? $res['data'] : [];
        } else {
            $datos = $this->bd->consulta("SELECT id, nombre FROM provincias ORDER BY nombre");
        }
        $seleccionada = ($id_provincia_seleccionada !== null && $id_provincia_seleccionada !== '' && $id_provincia_seleccionada !== 0 && $id_provincia_seleccionada !== '0')
            ? (string)$id_provincia_seleccionada
            : '';

        if ($incluirTodos) {
            $selTodos = ($seleccionada === '' || $seleccionada === 'TODOS' || $seleccionada === 'TODAS') ? ' selected' : '';
            echo "<option value='TODOS'$selTodos>TODOS</option>";
        } else {
            $selVacio = ($seleccionada === '') ? ' selected' : '';
            echo "<option value=''$selVacio>Selecciona una provincia...</option>";
        }

        if (!is_array($datos)) {
            return;
        }

        foreach ($datos as $x) {
            $idStr = (string)$x['id'];
            $selected = ($seleccionada !== '' && $seleccionada === $idStr) ? ' selected' : '';
            echo "<option value='" . htmlspecialchars($idStr, ENT_QUOTES, 'UTF-8') . "'$selected>"
                . htmlspecialchars((string)$x['nombre'], ENT_QUOTES, 'UTF-8')
                . "</option>";
        }
    }

    /**
     * Devuelve las opciones de municipios para un select.
     */
    public function recargarSelectMunicipios($id_provincia, $id_municipio = null, $incluirTodos = false) {
        $id_provincia = trim((string)$id_provincia);
        $seleccionado = ($id_municipio !== null && $id_municipio !== '' && $id_municipio !== 0 && $id_municipio !== '0')
            ? (string)$id_municipio
            : '';

        $html = "";
        if ($incluirTodos) {
            $selTodos = ($seleccionado === '' || $seleccionado === 'TODOS' || $seleccionado === 'TODAS') ? ' selected' : '';
            $html .= "<option value='TODOS'$selTodos>TODOS</option>";
        }

        if ($id_provincia === '' || $id_provincia === 'TODOS' || $id_provincia === 'TODAS' || !ctype_digit($id_provincia)) {
            if (!$incluirTodos) {
                $html .= "<option value='' selected>Selecciona primero una provincia...</option>";
            }
            return $html;
        }

        if ($this->usarApi()) {
            $res = $this->api->request('GET', '/api/municipios', null, ['provincia' => (int)$id_provincia]);
            $municipios = ($res['ok'] && is_array($res['data'])) ? $res['data'] : [];
        } else {
            $sql = "SELECT id, nombre FROM municipios WHERE id_provincia = ? ORDER BY nombre";
            $municipios = $this->bd->consulta_preparada($sql, [(int)$id_provincia]);
        }

        if (!$incluirTodos) {
            $selVacio = ($seleccionado === '') ? ' selected' : '';
            $html .= "<option value=''$selVacio>Selecciona un municipio...</option>";
        }

        if (!is_array($municipios)) {
            return $html;
        }

        foreach ($municipios as $muni) {
            $idStr = (string)$muni['id'];
            $selected = ($seleccionado !== '' && $seleccionado === $idStr) ? ' selected' : '';
            $html .= "<option value='" . htmlspecialchars($idStr, ENT_QUOTES, 'UTF-8') . "'$selected>"
                . htmlspecialchars((string)$muni['nombre'], ENT_QUOTES, 'UTF-8')
                . "</option>";
        }
        return $html;
    }
}
