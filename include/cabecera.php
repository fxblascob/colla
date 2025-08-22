<!DOCTYPE HTML>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Restaurants+ restaurants+ colla 359 ruteros comilones</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Base de dades de restaurants , Base de datos de restaurantes, restaurants restaurants+ colla 359 colla359 ruteros comilones"/>
        <meta name="keywords" content="restaurants restaurants+ colla 359  colla359 ruteros comilones">
        <meta name="robots" content="index, follow">
        <link rel="stylesheet" href="./bootstrap/css/bootstrap.min.css">
        <script src="./bootstrap/js/bootstrap.min.js"></script>
        <link rel="stylesheet" href="./css/estilos.css?v=<?= time() ?>">

        <script>
            function ajaxFormRequest({url, formId = null, method = 'POST', extraData = {},  targetId = null, onSuccess = null,  onError = null }) {
                let fetchOptions = { method: method };
                let formData = null;
                if (method.toUpperCase() !== 'GET') {
                    formData = formId ? new FormData(document.getElementById(formId)) : new FormData();
                    for (const key in extraData) {
                        formData.append(key, extraData[key]);
                    }
                    fetchOptions.body = formData;
                }
                fetch(url, fetchOptions)
                    .then(response => response.text())
                    .then(data => {
                        if (targetId) {
                            document.getElementById(targetId).innerHTML = data;
                        }
                        if (onSuccess) onSuccess(data);
                    })
                    .catch(error => {
                        if (targetId) {
                            document.getElementById(targetId).innerHTML = '<p class="text-danger">Error en la petición AJAX.</p>';
                        }
                        if (onError) onError(error);
                    });
            }


            function confirmDelete(url) {
                if (confirm('¿Estás seguro de que deseas eliminar este restaurante?')) {
                    ajaxFormRequest({
                        url: url,
                        method: 'GET', // o 'POST' si tu backend lo requiere
                        targetId: 'mostrar_cpanel',
                        onSuccess: function() {
                            // Recarga la tabla automáticamente tras borrar
                            ajaxFormRequest({
                                url: './restaurants_cpanel_controller.php',
                                formId: 'frmCpanel',
                                extraData: { buscar: 'si' },
                                targetId: 'mostrar_cpanel'
                            });
                        }
                    });
                }
            }

            function rellenarProvincias(obj) {
                ajaxFormRequest({
                    url: './restaurants_cpanel_controller.php',
                    method: 'POST',
                    extraData: { id_provincia: 0 },
                    onSuccess: function(html) {
                        if (obj) obj.innerHTML += html;
                    },
                    onError: function(error) {
                        console.error(error);
                    }
                });
            }

            function rellenarMunicipios(id_provincia, id_municipio, poner_todos = true, municipio_seleccionado = null) {
                ajaxFormRequest({
                    url: './restaurants_cpanel_controller.php',
                    method: 'POST',
                    extraData: {
                        id_provincia: document.getElementById(id_provincia).value,
                        id_municipio: municipio_seleccionado || "",
                        rellenarMunicipios: 'si'
                    },
                    onSuccess: function(html) {
                        document.getElementById(id_municipio).innerHTML = html;
                    }
                });
            }
        </script>
    </head>
    <body>
        <div class="container border rounded m-2 p-2 bg-light mx-auto"   >
            <div class="row">
                <div class="col">
                    <h2>Restaurants+ </h2> 
                </div>

                <div class="col" >
                    <img style="width:150px;float:right;" src="./img/logo_colla.png">
                </div>
            </div>
            <div class="row">
                <div class="col">
                    <a class="btn btn-link btn-sm m-1" href="#"
                        onclick="ajaxFormRequest({ url: './restaurants_cpanel_controller.php?crea_enlaces_dir=./documentos/receptes/', method: 'GET', targetId: 'mostrar_cpanel' }); return false;">
                        Mengars de la terra
                    </a>
                </div>
            </div>
        </div>