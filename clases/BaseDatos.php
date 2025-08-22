<?php
class BaseDatos {
    public $error = null;
    public $afected = 0;

    public function conectar() {
        $pdo = null;
        try {
            //conectar localmente
            $pdo = new PDO("mysql:dbname=colla;charset=utf8mb4;host=localhost", "root", "");
            //conectar remotamen
            //$pdo = new PDO("mysql:dbname=colla;charset=utf8mb4;host=localhost", "FJ044US00001","Bolulla.7998");
            
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            $this->error = 'Fallo en la conexion. Error: ' . $e->getMessage();
            print $this->error;
        }
        return $pdo;
    }

    /**
     * Ejecuta una consulta SELECT normal (no preparada).
     */
    public function consulta($sql) {
        $rows = null;
        $pdo = $this->conectar();
        if ($pdo) {
            try {
                $pdoStatement = $pdo->query($sql);
                if ($pdoStatement) {
                    $rows = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
                }
            } catch (PDOException $e) {
                $this->error = $e->getMessage();
                print $this->error;
            }
        }
        return $rows;
    }

    /**
     * Ejecuta una consulta SELECT preparada.
     * @param string $sql
     * @param array $params
     * @return array|null
     */
    public function consulta_preparada($sql, $params = []) {
        $rows = null;
        $pdo = $this->conectar();
        if ($pdo) {
            try {
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                $this->error = $e->getMessage();
                print $this->error;
            }
        }
        return $rows;
    }

    /**
     * Ejecuta una consulta de modificación (INSERT, UPDATE, DELETE) normal.
     */
    public function ejecucion($sql) {
        $this->afected = 0;
        $pdo = $this->conectar();
        if ($pdo) {
            try {
                $this->afected = $pdo->exec($sql);
                if ($this->afected === false) {
                    $this->error = $pdo->errorInfo();
                    print($this->error[2]);
                }
            } catch (PDOException $e) {
                $this->error = $e->getMessage();
                print $this->error;
            }
        }
        return $this->afected;
    }

    /**
     * Ejecuta una consulta de modificación (INSERT, UPDATE, DELETE) preparada.
     * @param string $sql
     * @param array $params
     * @return int Número de filas afectadas
     */
    public function ejecucion_preparada($sql, $params = []) {
        $this->afected = 0;
        $pdo = $this->conectar();
        if ($pdo) {
            try {
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $this->afected = $stmt->rowCount();
            } catch (PDOException $e) {
                $this->error = $e->getMessage();
                print $this->error;
            }
        }
        return $this->afected;
    }
}
?>