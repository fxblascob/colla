<?php 
include_once "./clases/Restaurante.php";
include_once "./include/cabecera.php";
$oR = new Restaurante();
?>
        <div class="container-fluid border rounded bg-light m-2 p-2 mx-auto">
            <div class="row m-2 p-2">
                <form class="form-horizontal" role="form" name="frmCpanel" id="frmCpanel" method="post" action="restaurants_alta.php" autocomplete="off">
                    <div class="mb-3">
                        <label class="form-label" for="id_provincia">Provincia:</label>
                        <select class="form-select" name="id_provincia" id="id_provincia" onchange="rellenarMunicipios('id_provincia','id_municipio')" required>
                            <?php $oR->rellenar("select * from provincias order by nombre",2); ?>
                            <option value='TODOS' selected>TODOS</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="id_municipio">Municipio:</label>
                        <select class="form-select" name="id_municipio" id="id_municipio" required>
                            <option value='TODOS' selected>TODOS</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="nombre">Nombre:</label>
                        <input class="form-control" type="text" name="nombre" id="nombre" maxlength="100" placeholder="Nombre del restaurante">
                    </div>
                    <fieldset class="mt-2">
                        <button class="btn btn-primary" type="button" name="btnBuscar" id="btnBuscar" value="si">Buscar</button>
                        <button class="btn btn-success" type="submit" name="btnInsertar" id="btnInsertar">Añadir</button>
                    </fieldset>
                </form>
            </div>
            <div class="row mt-2 p-2">
                <div id="mostrar_cpanel" class="mostrar m-2 p-2"></div>
            </div>
        </div>
    </body>
</html>

<script>
// Encapsula todo para evitar conflictos globales
window.onload = function() {
    // Inicializa municipios al cargar
    rellenarMunicipios('id_provincia', 'id_municipio');

    // Evento para cambiar municipios al cambiar provincia
    const provincia = document.getElementById("id_provincia");
    if (provincia) {
        provincia.addEventListener('change', function() {
            rellenarMunicipios('id_provincia', 'id_municipio');
        });
    }

    // Evento para buscar restaurantes por AJAX
    const btnBuscar = document.getElementById('btnBuscar');
    if (btnBuscar) {
        btnBuscar.addEventListener('click', function(event) {
            event.preventDefault();
            ajaxFormRequest({
                url: './restaurants_cpanel_controller.php',
                formId: 'frmCpanel',
                extraData: { buscar: 'si' },
                targetId: 'mostrar_cpanel'
            });
        });
    }

    // Opcional: buscar automáticamente al cargar la página
    ajaxFormRequest({
                url: './restaurants_cpanel_controller.php',
                formId: 'frmCpanel',
                extraData: { buscar: 'si' },
                targetId: 'mostrar_cpanel'
    });
};
</script>