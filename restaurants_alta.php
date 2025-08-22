<?php
include_once "./include/cabecera.php";
include_once "./clases/Restaurante.php";

if (!isset($oR)) {
    $oR = new Restaurante();
}
?>
<div class="container m-2 p-2 border rounded bg-light mx-auto">
    <div class="row">
        <?php
            if ($oR->id == "" || $oR->id == 0)
                echo "<h3>Alta</h3>";
            else
                echo "<h3>Modificación</h3>";
        ?>
        <form class="form-horizontal" role="form" name="frmInsertarRestaurante" id="frmInsertarRestaurante" method="post" action="restaurants_cpanel_controller.php" autocomplete="off">
            <div class="mb-3">
                <label class="form-label" for="id_provincia">Provincia:</label>
                <select class="form-select" name="id_provincia" id="id_provincia" required  ">
                    <?php $oR->rellenar("select * from provincias order by nombre", 2, $oR->id_provincia); ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label" for="id_municipio">Municipio:</label>
                <select class="form-select" name="id_municipio" id="id_municipio" required >
                    <?php
                        if ($oR->id == "" || $oR->id == 0 || $oR->id == null) // estamos en una inserción y no sabemos el municipio todavía
                            echo $oR->recargarSelectMunicipios($oR->id_provincia);
                        else
                            echo $oR->recargarSelectMunicipios($oR->id_provincia, $oR->id_municipio);  //edición de un restaurante existente
                    ?>
                </select>

            </div>
            <input type="hidden" name="id" id="id" value="<?php echo $oR->id; ?>">
            <input type="hidden" name="action" id="action" value="<?php echo ($oR->id == "" || $oR->id == 0) ? "insertar" : "modificar"; ?>">

            <div class="mb-3">
                <label class="form-label" for="nombre">Nombre:</label>
                <input class="form-control" type="text" name="nombre" id="nombre" required maxlength="100" value="<?php echo htmlspecialchars($oR->nombre); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="calificacion">Calificación: (1-10)</label>
                <input class="form-control" type="number" min="1" max="10" name="calificacion" id="calificacion" required value="<?php echo htmlspecialchars($oR->calificacion); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="comentarios">Comentarios:</label>
                <textarea class="form-control" name="comentarios" id="comentarios" rows="5" maxlength="500"><?php echo htmlspecialchars($oR->comentarios); ?></textarea>
            </div>
            <div class="mb-3">
                <button type="submit" class="btn btn-primary" id="btnInsertarRestaurante">
                    <?php echo ($oR->id == "") ? "Insertar" : "Modificar"; ?>
                </button>
                <button type="button" class="btn btn-secondary" id="btnVolver">Volver</button>
            </div>
        </form>
    </div>
</div>
<div class="row m-2 p-2">
    <div id="mostrar_cpanel" class="mostrar m-2 p-2"></div>
</div>
<script>
    // Recarga municipios al cambiar provincia
    document.getElementById('id_provincia').addEventListener('change', function() {
        rellenarMunicipios('id_provincia', 'id_municipio', false);
    });

    // Evita doble envío y valida el formulario
    let enviado = false;
    document.getElementById('frmInsertarRestaurante').addEventListener('submit', function(event) {
        event.preventDefault();
        if (enviado) return;
        const form = this;
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }
        enviado = true;
        const formData = new FormData(form);
        fetch('restaurants_cpanel_controller.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(data => {
            document.getElementById('mostrar_cpanel').innerHTML = data;
            enviado = false;
			 // Si la respuesta contiene "Modificado correctamente", redirige tras 3 segundos
            if (data.includes("Modificado correctamente")) {
                setTimeout(() => {
                    window.location.href = "./index.php";
                }, 3000);
            }
            // Si la respuesta contiene "Insertado correctamente", también redirige
            if (data.includes("Insertado correctamente")) {
                setTimeout(() => {
                    window.location.href = "./index.php";
                }, 3000);
            }
            // Opcional: limpiar formulario tras insertar
            form.reset();
        })
        .catch(error => {
            document.getElementById('mostrar_cpanel').textContent = 'Ocurrió un error al enviar el formulario.';
            enviado = false;
        });
    });

    // Botón volver
    document.getElementById('btnVolver').addEventListener('click', function() {
        window.location.href = "./index.php";
    });
</script>