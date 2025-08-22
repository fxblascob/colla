<?php
include_once "./clases/BaseDatos.php";

class Restaurante  {
    public $id = "", $id_municipio = 0, $municipio = "", $id_provincia = 0, $provincia = "", $nombre = "", $comentarios = "", $calificacion = "";
    private $bd = null;

    public function __construct($id = "", $id_municipio = 0, $municipio = "", $id_provincia = 0, $provincia = "", $nombre = "", $comentarios = "", $calificacion = "") {
        if ($id != "") {
            $this->id = $id;
            $this->id_municipio = $id_municipio;
            $this->municipio = $municipio;
            $this->id_provincia = $id_provincia;
            $this->provincia = $provincia;
            $this->nombre = $nombre;
            $this->comentarios = $comentarios;
            $this->calificacion = $calificacion;
        }
        $this->bd = new BaseDatos();
    }

    public function mapear($rows) {
        if ($rows) {
            if (isset($rows[0]))
                foreach ($rows[0] as $campo => $valor) $this->$campo = $valor;
            else
                foreach ($rows as $campo => $valor) $this->$campo = $valor;
        }
        if ($this->id_municipio) {
            $this->municipio = $this->Municipio($this->id_municipio);
            $this->Provincia($this->id_municipio);
        }
    }

    public function leer($id) {
        $sql = "SELECT * FROM restaurantes WHERE id = ?";
        $rows = $this->bd->consulta_preparada($sql, [$id]);
        $this->mapear($rows);
    }

    public function Municipio($id_municipio) {
        $sql = "SELECT nombre FROM municipios WHERE id = ?";
        $rows = $this->bd->consulta_preparada($sql, [$id_municipio]);
        return ($rows != null) ? $rows[0]['nombre'] : null;
    }

    public function Provincia($id_municipio) {
        $sql = "SELECT p.id as id_provincia, p.nombre as provincia
                FROM provincias p, municipios m
                WHERE p.id = m.id_provincia AND m.id = ?";
        $rows = $this->bd->consulta_preparada($sql, [$id_municipio]);
        if ($rows) {
            $this->id_provincia = $rows[0]['id_provincia'];
            $this->provincia = $rows[0]['provincia'];
            return $rows[0]['provincia'];
        } else return null;
    }

    /**
     * Busca restaurantes según filtros.
     */
    public function buscarRestaurantes($id_provincia = "", $id_municipio = "", $nombre = "") {
        $params = [];
        $where = [];
        $sql = "SELECT p.nombre as prov, m.nombre as municipi, r.id, r.nombre, r.comentarios, r.calificacion
                FROM restaurantes r
                JOIN municipios m ON m.id = r.id_municipio 
                JOIN provincias p ON p.id = m.id_provincia";

        if ($id_municipio != "") {
            $where[] = "r.id_municipio = ?";
            $params[] = $id_municipio;
        } elseif ($id_provincia != "" && $id_provincia != "TODAS") {
            $where[] = "m.id_provincia = ?";
            $params[] = $id_provincia;
        }
        if ($nombre != "") {
            $where[] = "r.nombre LIKE ?";
            $params[] = "%$nombre%";
        }
        if (count($where) > 0) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }
        $sql .= " ORDER BY p.nombre,m.nombre, r.nombre";
        return $this->bd->consulta_preparada($sql, $params);
    }

    /**
     * Borra un restaurante por id.
     */
    public function borrar($id) {
        $sql = "DELETE FROM restaurantes WHERE id = ?";
        $nborrados = $this->bd->ejecucion_preparada($sql, [$id]);
        return $nborrados;
    }

    /**
     * Inserta un nuevo restaurante.
     * Devuelve true si se insertó, false si ya existe o error.
     */
    public function insertar() {
        // Evita duplicados: mismo nombre y municipio
        $sql_check = "SELECT COUNT(*) as total FROM restaurantes WHERE nombre = ? AND id_municipio = ?";
        $res = $this->bd->consulta_preparada($sql_check, [$this->nombre, $this->id_municipio]);
        if ($res && $res[0]['total'] > 0) {
            return false; // Ya existe
        }
        $sql = "INSERT INTO restaurantes (nombre, comentarios, calificacion, id_municipio) VALUES (?, ?, ?, ?)";
        $ninsertados = $this->bd->ejecucion_preparada($sql, [
            $this->nombre,
            $this->comentarios,
            $this->calificacion,
            $this->id_municipio
        ]);
        return ($ninsertados > 0);
    }

    /**
     * Modifica un restaurante existente.
     */
    public function modificar() {
        $sql = "UPDATE restaurantes SET nombre = ?, id_municipio = ?, comentarios = ?, calificacion = ? WHERE id = ?";
        $nmodificados = $this->bd->ejecucion_preparada($sql, [
            $this->nombre,
            $this->id_municipio,
            $this->comentarios,
            $this->calificacion,
            $this->id
        ]);
        return ($nmodificados > 0);
    }

    //----funciones de la vista-----------------------------------------------------
    public function mostrar_datos_tabla($filas) {
        echo '<div class="alert alert-info d-block d-sm-none text-center py-2" style="font-size:0.95em;">
            👉 Desliza la tabla hacia los lados para ver todas las columnas
        </div>';
        echo "<div class='table-responsive'>";
        echo "<table class='table table-striped'>";
        $this->cabecera_tabla($filas, true);
        foreach ($filas as $fila) {
            echo "<tr>";
            foreach ($fila as $clave => $valor)
                if ($clave != "id") echo "<td>" . htmlspecialchars($valor) . "</td>";
            echo "<td>";
            echo "<a class='btn btn-warning btn-sm m-1' href='./restaurants_cpanel_controller.php?id=" . urlencode($fila["id"]) . "&editar_alumno=si'>Editar</a>";
            echo "<button class='btn btn-danger btn-sm m-1' onclick=\"confirmDelete('./restaurants_cpanel_controller.php?id=" . urlencode($fila['id']) . "&borrar_alumno=si')\">Borrar</button>";
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
        echo "</div>"; // <-- Y esto
    }

    public function cabecera_tabla($filas, $acciones = false) {
        if ($filas) {
            print "<tr>";
            foreach ($filas[0] as $indice => $elemento) {
                if ($indice != "id") print "<th>" . htmlspecialchars($indice) . "</th>";
            }
            if ($acciones) print "<th>Acciones</th>";
            print "</tr>";
        }
    }

    /**
     * Rellena un select con opciones de una consulta SQL.
     */
    function rellenar($sql, $tipo = 1, $id_provincia_seleccionada = null) {
        $datos = $this->bd->consulta($sql);
        if ($tipo == 1)
            echo "<option value='TODAS' selected>TODAS</option>";
        if ($tipo == 2)
            echo "<option value='TODAS'>TODAS</option>";
        foreach ($datos as $x) {
            $selected = ($id_provincia_seleccionada == $x['id']) ? "selected" : "";
            echo "<option value='" . htmlspecialchars($x['id']) . "' $selected>" . htmlspecialchars($x['nombre']) . "</option>";
        }
    }

    /**
     * Devuelve las opciones de municipios para un select.
     */
    public function recargarSelectMunicipios($id_provincia, $id_municipio = null) {
        $sql = "SELECT id, nombre FROM municipios WHERE id_provincia = ? ORDER BY nombre";
        $municipios = $this->bd->consulta_preparada($sql, [$id_provincia]);
        $html = "";
        foreach ($municipios as $muni) {
            $selected = ($id_municipio == $muni['id']) ? "selected" : "";
            $html .= "<option value='{$muni['id']}' $selected>{$muni['nombre']}</option>";
        }
        return $html;
    }
}
?>