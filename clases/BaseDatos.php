<?php
class BaseDatos {
    public $error = null;
    public $afected = 0;
    private $pdo = null;

    public static function cargarConfig() {
        $configPath = __DIR__ . '/../config.php';
        if (is_file($configPath)) {
            $cfg = require $configPath;
            if (is_array($cfg)) {
                return $cfg;
            }
        }
        return [
            'db_host'    => getenv('DB_HOST') ?: 'localhost',
            'db_port'    => getenv('DB_PORT') ?: '',
            'db_name'    => getenv('DB_NAME') ?: 'colla',
            'db_user'    => getenv('DB_USER') ?: 'root',
            'db_pass'    => getenv('DB_PASS') ?: '',
            'db_charset' => 'utf8mb4',
            'api_url'    => getenv('API_URL') ?: '',
        ];
    }

    public function conectar() {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }
        $this->error = null;
        $cfg = self::cargarConfig();
        $dsn = sprintf(
            'mysql:dbname=%s;charset=%s;host=%s',
            $cfg['db_name'],
            $cfg['db_charset'] ?? 'utf8mb4',
            $cfg['db_host']
        );
        $port = !empty($cfg['db_port']) ? (int)$cfg['db_port'] : (int)(getenv('DB_PORT') ?: 0);
        if ($port > 0) {
            $dsn .= ';port=' . $port;
        }
        try {
            $this->pdo = new PDO($dsn, $cfg['db_user'], $cfg['db_pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            $this->error = 'Error de conexión con la base de datos.';
            error_log('[BaseDatos::conectar] ' . $e->getMessage());
            $this->pdo = null;
        }
        return $this->pdo;
    }

    /**
     * Ejecuta una consulta SELECT normal (no preparada).
     * @param string $sql
     * @return array|null
     */
    public function consulta($sql) {
        $this->error = null;
        $pdo = $this->conectar();
        if (!$pdo) {
            return null;
        }
        try {
            $stmt = $pdo->query($sql);
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (PDOException $e) {
            $this->error = 'Error al consultar la base de datos.';
            error_log('[BaseDatos::consulta] ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Ejecuta una consulta SELECT preparada.
     * @param string $sql
     * @param array $params
     * @return array|null
     */
    public function consulta_preparada($sql, $params = []) {
        $this->error = null;
        $pdo = $this->conectar();
        if (!$pdo) {
            return null;
        }
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->error = 'Error al consultar la base de datos.';
            error_log('[BaseDatos::consulta_preparada] ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Ejecuta una consulta de modificación (INSERT, UPDATE, DELETE) normal.
     * @param string $sql
     * @return int|false
     */
    public function ejecucion($sql) {
        $this->error = null;
        $this->afected = 0;
        $pdo = $this->conectar();
        if (!$pdo) {
            return false;
        }
        try {
            $res = $pdo->exec($sql);
            if ($res === false) {
                $info = $pdo->errorInfo();
                $this->error = 'Error al ejecutar la operación.';
                error_log('[BaseDatos::ejecucion] ' . ($info[2] ?? 'Unknown error'));
                return false;
            }
            $this->afected = $res;
            return $this->afected;
        } catch (PDOException $e) {
            $this->error = 'Error al ejecutar la operación.';
            error_log('[BaseDatos::ejecucion] ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Ejecuta una consulta de modificación (INSERT, UPDATE, DELETE) preparada.
     * Devuelve el número de filas afectadas, o false si ocurrió un error.
     * @param string $sql
     * @param array $params
     * @return int|false
     */
    public function ejecucion_preparada($sql, $params = []) {
        $this->error = null;
        $this->afected = 0;
        $pdo = $this->conectar();
        if (!$pdo) {
            return false;
        }
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $this->afected = $stmt->rowCount();
            return $this->afected;
        } catch (PDOException $e) {
            $this->error = 'Error al ejecutar la operación.';
            error_log('[BaseDatos::ejecucion_preparada] ' . $e->getMessage());
            return false;
        }
    }
}
