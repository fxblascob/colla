<?php
include_once __DIR__ . '/clases/Restaurante.php';
if (!isset($oR)) {
    $oR = new Restaurante();
}
include_once __DIR__ . '/include/cabecera.php';

$esNuevo = ((int)$oR->id <= 0);
if ($esNuevo) {
    $provGet = trim((string)($_GET['id_provincia'] ?? ''));
    $muniGet = trim((string)($_GET['id_municipio'] ?? ''));
    if ($provGet !== '' && ctype_digit($provGet)) {
        $oR->id_provincia = (int)$provGet;
    }
    if ($muniGet !== '' && ctype_digit($muniGet)) {
        $oR->id_municipio = (int)$muniGet;
    }
}

$notaActual = in_array((string)$oR->calificacion, ['1', '2', '3', '4', '5'], true) ? (int)$oR->calificacion : 4;
$estadoActual = in_array((string)$oR->estado, ['visitado', 'pendiente'], true) ? $oR->estado : 'visitado';
$precioActual = in_array((string)$oR->precio, ['', '€', '€€', '€€€'], true) ? $oR->precio : '';
$latActual = ($oR->latitud !== null && $oR->latitud !== '') ? (string)$oR->latitud : '';
$lngActual = ($oR->longitud !== null && $oR->longitud !== '') ? (string)$oR->longitud : '';
?>
    <main class="container pb-5" style="max-width: 820px;">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h3 class="border-bottom pb-2 mb-4">
                    <?php echo $esNuevo
                        ? '<i class="bi bi-plus-circle text-success"></i> Alta de Restaurante'
                        : '<i class="bi bi-pencil-square text-warning"></i> Modificación de Restaurante'; ?>
                </h3>

                <form class="form-horizontal" role="form" name="frmInsertarRestaurante" id="frmInsertarRestaurante" method="post" action="restaurants_cpanel_controller.php" autocomplete="off">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold" for="id_provincia">Provincia:</label>
                            <select class="form-select" name="id_provincia" id="id_provincia" required>
                                <?php $oR->rellenarProvincias(false, $oR->id_provincia); ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold" for="id_municipio">Municipio:</label>
                            <div class="input-group input-group-sm mb-1">
                                <span class="input-group-text bg-white"><i class="bi bi-funnel text-muted"></i></span>
                                <input type="text" class="form-control" id="filtroMunicipio" placeholder="Filtrar pueblo rápido (ej: Altea)...">
                            </div>
                            <select class="form-select" name="id_municipio" id="id_municipio" required>
                                <?php echo $oR->recargarSelectMunicipios($oR->id_provincia, $oR->id_municipio ?: null, false); ?>
                            </select>
                        </div>
                    </div>

                    <input type="hidden" name="id" id="id" value="<?php echo htmlspecialchars((string)$oR->id, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" id="action" value="<?php echo $esNuevo ? 'insertar' : 'modificar'; ?>">

                    <div class="mb-3">
                        <label class="form-label fw-bold" for="nombre">Nombre:</label>
                        <input class="form-control" type="text" name="nombre" id="nombre" required maxlength="100"
                               value="<?php echo htmlspecialchars((string)$oR->nombre, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ej: Casa Pepe">
                    </div>

                    <div class="row g-3 mb-3 align-items-center">
                        <div class="col-md-6">
                            <label class="form-label fw-bold d-block">Calificación (1-5):</label>
                            <input type="hidden" name="calificacion" id="calificacion" value="<?php echo $notaActual; ?>" required>
                            <div class="star-picker d-inline-flex align-items-center gap-1" role="radiogroup" aria-label="Calificación de 1 a 5 estrellas">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <button type="button" class="btn btn-link p-1 star-btn" data-value="<?php echo $i; ?>" aria-label="<?php echo $i; ?> estrellas">
                                        <i class="bi <?php echo ($i <= $notaActual) ? 'bi-star-fill text-warning' : 'bi-star text-secondary'; ?> fs-3"></i>
                                    </button>
                                <?php endfor; ?>
                                <span id="textoNota" class="ms-2 fw-semibold text-muted small"></span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold" for="estado">Estado:</label>
                            <select class="form-select" name="estado" id="estado">
                                <option value="visitado" <?php echo ($estadoActual === 'visitado') ? 'selected' : ''; ?>>Visitado</option>
                                <option value="pendiente" <?php echo ($estadoActual === 'pendiente') ? 'selected' : ''; ?>>Pendiente de ir</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold" for="precio">Precio orientativo:</label>
                            <select class="form-select" name="precio" id="precio">
                                <option value="" <?php echo ($precioActual === '') ? 'selected' : ''; ?>>Sin indicar</option>
                                <option value="€" <?php echo ($precioActual === '€') ? 'selected' : ''; ?>>€ — Económico</option>
                                <option value="€€" <?php echo ($precioActual === '€€') ? 'selected' : ''; ?>>€€ — Medio</option>
                                <option value="€€€" <?php echo ($precioActual === '€€€') ? 'selected' : ''; ?>>€€€ — Alto</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold" for="telefono">Teléfono (opcional):</label>
                            <input class="form-control" type="tel" name="telefono" id="telefono" maxlength="20"
                                   value="<?php echo htmlspecialchars((string)$oR->telefono, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ej: 965 123 456">
                        </div>

                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" role="switch" name="requiere_reserva" id="requiere_reserva" value="1"
                                    <?php echo !empty($oR->requiere_reserva) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-semibold" for="requiere_reserva">Conviene reservar</label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold" for="maps_url">Enlace Google Maps (opcional):</label>
                        <input class="form-control" type="url" name="maps_url" id="maps_url" maxlength="255"
                               value="<?php echo htmlspecialchars((string)$oR->maps_url, ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://www.google.com/maps/...">
                        <div class="form-text">Si pegas una URL de Google Maps con coordenadas (<code>@lat,lng</code>), se situará automáticamente en el mapa de abajo.</div>
                    </div>

                    <!-- Selector interactivo de ubicación en mapa -->
                    <div class="mb-3 p-3 bg-light border rounded">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <label class="form-label fw-bold mb-0"><i class="bi bi-pin-map-fill text-primary"></i> Ubicación en el mapa (opcional)</label>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm" id="btnBuscarEnMapa">
                                    <i class="bi bi-search"></i> Buscar en el mapa
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimpiarMapa">
                                    <i class="bi bi-x-lg"></i> Limpiar
                                </button>
                            </div>
                        </div>
                        <div class="form-text mt-0 mb-2" id="ayudaMapaSelector">
                            Haz clic en el mapa o arrastra la chincheta para fijar el punto exacto.
                        </div>
                        <div id="mapaSelector" class="rounded border mb-2"></div>
                        <div class="row g-2">
                            <div class="col-6">
                                <input class="form-control form-control-sm" type="text" name="latitud" id="latitud"
                                       value="<?php echo htmlspecialchars($latActual, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Latitud (ej: 38.3452)">
                            </div>
                            <div class="col-6">
                                <input class="form-control form-control-sm" type="text" name="longitud" id="longitud"
                                       value="<?php echo htmlspecialchars($lngActual, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Longitud (ej: -0.4815)">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <label class="form-label fw-bold" for="comentarios">Comentarios:</label>
                            <small id="contadorComentarios" class="text-muted">0 / 500</small>
                        </div>
                        <textarea class="form-control" name="comentarios" id="comentarios" rows="4" maxlength="500"
                                  placeholder="Platos recomendados, menú, ambiente, si hace falta reservar..."><?php echo htmlspecialchars((string)$oR->comentarios, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2 mt-4">
                        <a class="btn btn-secondary px-4" href="./index.php" id="btnVolver">
                            <i class="bi bi-arrow-left"></i> Volver
                        </a>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($esNuevo): ?>
                                <button type="button" class="btn btn-outline-primary px-3" id="btnGuardarYOtro">
                                    <i class="bi bi-plus-square"></i> Guardar y añadir otro
                                </button>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-primary px-4" id="btnInsertarRestaurante">
                                <i class="bi bi-check-lg"></i> <?php echo $esNuevo ? 'Guardar Restaurante' : 'Guardar Cambios'; ?>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="mt-3">
            <div id="mostrar_cpanel" class="mostrar"></div>
        </div>
    </main>

    <script>
        if (typeof marcarNavActivo === 'function') {
            marcarNavActivo('anadir');
        }

        const frm = document.getElementById('frmInsertarRestaurante');
        const selProvincia = document.getElementById('id_provincia');
        const selMunicipio = document.getElementById('id_municipio');
        const filtroMunicipio = document.getElementById('filtroMunicipio');
        const btnVolver = document.getElementById('btnVolver');

        let hayCambiosSinGuardar = false;
        let opcionesMunicipioOriginales = [];

        function normalizarStr(s) {
            return String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        }

        function capturarOpcionesMunicipio() {
            opcionesMunicipioOriginales = Array.from(selMunicipio.options).map(opt => ({
                value: opt.value,
                text: opt.text,
                selected: opt.selected
            }));
        }

        function filtrarOpcionesMunicipio() {
            const q = normalizarStr(filtroMunicipio.value.trim());
            const valorActual = selMunicipio.value;
            selMunicipio.innerHTML = '';

            let coincidencias = 0;
            opcionesMunicipioOriginales.forEach(opt => {
                if (opt.value === '' || q === '' || normalizarStr(opt.text).includes(q)) {
                    const el = document.createElement('option');
                    el.value = opt.value;
                    el.textContent = opt.text;
                    if (opt.value === valorActual) el.selected = true;
                    selMunicipio.appendChild(el);
                    if (opt.value !== '') coincidencias++;
                }
            });

            // Si solo queda 1 municipio coincidente, lo selecciona automáticamente
            if (q !== '' && coincidencias === 1) {
                const unico = Array.from(selMunicipio.options).find(o => o.value !== '');
                if (unico) unico.selected = true;
            }
        }

        capturarOpcionesMunicipio();
        filtroMunicipio.addEventListener('input', filtrarOpcionesMunicipio);

        selProvincia.addEventListener('change', function() {
            filtroMunicipio.value = '';
            rellenarMunicipios('id_provincia', 'id_municipio', false, null, capturarOpcionesMunicipio);
        });

        // Aviso de cambios sin guardar
        frm.addEventListener('input', () => { hayCambiosSinGuardar = true; });
        frm.addEventListener('change', () => { hayCambiosSinGuardar = true; });

        window.addEventListener('beforeunload', function(e) {
            if (!hayCambiosSinGuardar) return;
            e.preventDefault();
            e.returnValue = '';
        });

        btnVolver.addEventListener('click', function(e) {
            if (hayCambiosSinGuardar && !confirm('Tienes cambios sin guardar. ¿Seguro que quieres salir?')) {
                e.preventDefault();
            } else {
                hayCambiosSinGuardar = false;
            }
        });

        // Selector interactivo de estrellas
        let pintarEstrellasGlobal = null;
        (function() {
            const etiquetas = { 1: '1 / 5 · Regular', 2: '2 / 5 · Normal', 3: '3 / 5 · Bueno', 4: '4 / 5 · Muy bueno', 5: '5 / 5 · Imprescindible' };
            const inputCal = document.getElementById('calificacion');
            const textoNota = document.getElementById('textoNota');
            const botones = document.querySelectorAll('.star-btn');

            function pintarEstrellas(valor) {
                botones.forEach(btn => {
                    const v = parseInt(btn.dataset.value, 10);
                    const icon = btn.querySelector('i');
                    icon.className = (v <= valor)
                        ? 'bi bi-star-fill text-warning fs-3'
                        : 'bi bi-star text-secondary fs-3';
                });
                textoNota.textContent = etiquetas[valor] || '';
            }
            pintarEstrellasGlobal = pintarEstrellas;

            botones.forEach(btn => {
                btn.addEventListener('click', function() {
                    const val = parseInt(this.dataset.value, 10);
                    inputCal.value = val;
                    hayCambiosSinGuardar = true;
                    pintarEstrellas(val);
                });
                btn.addEventListener('mouseenter', function() {
                    pintarEstrellas(parseInt(this.dataset.value, 10));
                });
            });

            document.querySelector('.star-picker').addEventListener('mouseleave', function() {
                pintarEstrellas(parseInt(inputCal.value, 10) || 4);
            });

            pintarEstrellas(parseInt(inputCal.value, 10) || 4);
        })();

        // Contador de caracteres en comentarios
        const taComentarios = document.getElementById('comentarios');
        const counterComentarios = document.getElementById('contadorComentarios');
        function actualizarContadorComentarios() {
            counterComentarios.textContent = taComentarios.value.length + ' / 500';
        }
        taComentarios.addEventListener('input', actualizarContadorComentarios);
        actualizarContadorComentarios();

        // Selector interactivo de mapa Leaflet
        let limpiarPinMapa = null;
        (function() {
            const inputLat = document.getElementById('latitud');
            const inputLng = document.getElementById('longitud');
            const inputMaps = document.getElementById('maps_url');
            const btnBuscar = document.getElementById('btnBuscarEnMapa');
            const btnLimpiar = document.getElementById('btnLimpiarMapa');
            const ayuda = document.getElementById('ayudaMapaSelector');

            const mapaSel = L.map('mapaSelector').setView([39.6, -2.5], 6);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(mapaSel);

            let marcador = null;

            function colocarPin(lat, lng, zoom = null) {
                const latNum = parseFloat(lat);
                const lngNum = parseFloat(lng);
                if (isNaN(latNum) || isNaN(lngNum)) return;

                inputLat.value = latNum.toFixed(7);
                inputLng.value = lngNum.toFixed(7);

                if (!marcador) {
                    marcador = L.marker([latNum, lngNum], { draggable: true }).addTo(mapaSel);
                    marcador.on('dragend', function(ev) {
                        const pos = ev.target.getLatLng();
                        inputLat.value = pos.lat.toFixed(7);
                        inputLng.value = pos.lng.toFixed(7);
                        hayCambiosSinGuardar = true;
                    });
                } else {
                    marcador.setLatLng([latNum, lngNum]);
                }
                if (zoom !== null) {
                    mapaSel.setView([latNum, lngNum], zoom);
                }
            }

            limpiarPinMapa = function() {
                inputLat.value = '';
                inputLng.value = '';
                if (marcador) {
                    mapaSel.removeLayer(marcador);
                    marcador = null;
                }
            };

            if (inputLat.value && inputLng.value) {
                colocarPin(inputLat.value, inputLng.value, 15);
            }

            mapaSel.on('click', function(e) {
                colocarPin(e.latlng.lat, e.latlng.lng, null);
                hayCambiosSinGuardar = true;
            });

            [inputLat, inputLng].forEach(el => {
                el.addEventListener('change', function() {
                    if (inputLat.value && inputLng.value) {
                        colocarPin(inputLat.value, inputLng.value, 15);
                    }
                });
            });

            btnLimpiar.addEventListener('click', function() {
                limpiarPinMapa();
                hayCambiosSinGuardar = true;
                ayuda.textContent = 'Ubicación eliminada. Haz clic en el mapa si quieres volver a marcarla.';
            });

            btnBuscar.addEventListener('click', async function() {
                const nombre = document.getElementById('nombre').value.trim();
                const provTexto = selProvincia.selectedIndex > 0 ? selProvincia.options[selProvincia.selectedIndex].text : '';
                const muniTexto = (selMunicipio.value && selMunicipio.selectedIndex >= 0) ? selMunicipio.options[selMunicipio.selectedIndex].text : '';

                if (!muniTexto && !nombre) {
                    ayuda.textContent = 'Selecciona al menos el municipio o escribe el nombre del restaurante.';
                    return;
                }

                btnBuscar.disabled = true;
                btnBuscar.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Buscando...';
                const res = await geocodificarNominatim(nombre, muniTexto, provTexto);
                btnBuscar.disabled = false;
                btnBuscar.innerHTML = '<i class="bi bi-search"></i> Buscar en el mapa';

                if (res) {
                    colocarPin(res.lat, res.lng, res.exacto ? 16 : 13);
                    hayCambiosSinGuardar = true;
                    ayuda.textContent = res.exacto
                        ? 'Ubicación encontrada. Puedes arrastrar la chincheta para ajustarla.'
                        : 'No apareció el local exacto; situado en el municipio para que ajustes la chincheta.';
                } else {
                    ayuda.textContent = 'No se encontró automáticamente. Haz clic directamente en el mapa para situarlo.';
                }
            });

            inputMaps.addEventListener('change', function() {
                const url = inputMaps.value.trim();
                if (!url) return;
                const matchAt = url.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/);
                const match3d = url.match(/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/);
                const matchQ  = url.match(/[?&](?:q|query)=(-?\d+\.\d+),(-?\d+\.\d+)/);
                const m = match3d || matchAt || matchQ;
                if (m) {
                    colocarPin(m[1], m[2], 16);
                    hayCambiosSinGuardar = true;
                    ayuda.textContent = 'Coordenadas extraídas automáticamente del enlace de Google Maps.';
                }
            });
        })();

        // Envío AJAX (con soporte para "Guardar y añadir otro")
        let enviado = false;
        let modoGuardarYOtro = false;
        const btnSubmit = document.getElementById('btnInsertarRestaurante');
        const btnGuardarYOtro = document.getElementById('btnGuardarYOtro');

        if (btnGuardarYOtro) {
            btnGuardarYOtro.addEventListener('click', function() {
                modoGuardarYOtro = true;
                frm.requestSubmit();
            });
        }

        frm.addEventListener('submit', function(event) {
            event.preventDefault();
            if (enviado) return;

            if (!frm.checkValidity()) {
                modoGuardarYOtro = false;
                frm.reportValidity();
                return;
            }

            enviado = true;
            const originalText = btnSubmit.innerHTML;
            btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Procesando...';
            btnSubmit.disabled = true;
            if (btnGuardarYOtro) btnGuardarYOtro.disabled = true;

            fetch('restaurants_cpanel_controller.php', {
                method: 'POST',
                body: new FormData(frm)
            })
            .then(response => response.text())
            .then(data => {
                if (data.includes('redirect_flag')) {
                    hayCambiosSinGuardar = false;
                    if (modoGuardarYOtro) {
                        const nombreGuardado = document.getElementById('nombre').value.trim();
                        mostrarToast('"' + nombreGuardado + '" guardado. Listo para añadir otro.', 'success');
                        document.getElementById('nombre').value = '';
                        document.getElementById('telefono').value = '';
                        document.getElementById('maps_url').value = '';
                        document.getElementById('comentarios').value = '';
                        document.getElementById('requiere_reserva').checked = false;
                        document.getElementById('calificacion').value = '4';
                        if (pintarEstrellasGlobal) pintarEstrellasGlobal(4);
                        if (limpiarPinMapa) limpiarPinMapa();
                        actualizarContadorComentarios();
                        document.getElementById('mostrar_cpanel').innerHTML = '';
                        enviado = false;
                        modoGuardarYOtro = false;
                        btnSubmit.disabled = false;
                        btnSubmit.innerHTML = originalText;
                        if (btnGuardarYOtro) btnGuardarYOtro.disabled = false;
                        document.getElementById('nombre').focus();
                    } else {
                        document.getElementById('mostrar_cpanel').innerHTML = data;
                        setTimeout(() => { window.location.href = './index.php'; }, 1200);
                    }
                } else {
                    document.getElementById('mostrar_cpanel').innerHTML = data;
                    enviado = false;
                    modoGuardarYOtro = false;
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = originalText;
                    if (btnGuardarYOtro) btnGuardarYOtro.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('mostrar_cpanel').innerHTML = '<div class="alert alert-danger">Ocurrió un error de conexión.</div>';
                enviado = false;
                modoGuardarYOtro = false;
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = originalText;
                if (btnGuardarYOtro) btnGuardarYOtro.disabled = false;
            });
        });
    </script>
</body>
</html>
