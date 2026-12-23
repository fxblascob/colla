<?php
include_once __DIR__ . '/clases/Restaurante.php';
$oR = new Restaurante();
include_once __DIR__ . '/include/cabecera.php';
?>
    <main class="container pb-5">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body py-3">
                <form role="form" name="frmCpanel" id="frmCpanel" method="post" autocomplete="off">
                    <!-- Barra compacta siempre visible -->
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <div class="input-group input-group-sm flex-grow-1">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                            <input class="form-control" type="text" name="nombre" id="nombre" maxlength="100"
                                   placeholder="Buscar nombre o comentario... (pulsa /)">
                            <button class="btn btn-outline-secondary d-none" type="button" id="btnBorrarTexto" title="Limpiar texto (Esc)">
                                <i class="bi bi-x-lg"></i>
                            </button>
                            <button class="btn btn-primary" type="submit" name="btnBuscar" id="btnBuscar">Buscar</button>
                        </div>

                        <button class="btn btn-outline-secondary btn-sm text-nowrap" type="button" id="btnToggleFiltros"
                                data-bs-toggle="collapse" data-bs-target="#panelFiltrosAvanzados" aria-expanded="false" aria-controls="panelFiltrosAvanzados">
                            <i class="bi bi-sliders"></i> Filtros
                            <span id="badgeFiltrosActivos" class="badge bg-primary ms-1 d-none">0</span>
                        </button>
                    </div>

                    <!-- Chips rápidos de 1 clic -->
                    <div class="d-flex flex-wrap gap-2 mt-2 align-items-center">
                        <button type="button" class="btn btn-sm filter-chip active" id="chipTodos">Todos</button>
                        <button type="button" class="btn btn-sm filter-chip" id="chipCinco">
                            <i class="bi bi-star-fill text-warning"></i> 5 estrellas
                        </button>
                        <button type="button" class="btn btn-sm filter-chip" id="chipPendientes">
                            <i class="bi bi-bookmark-star text-warning"></i> Pendientes
                        </button>
                        <button type="button" class="btn btn-sm filter-chip" id="chipReserva">
                            <i class="bi bi-calendar-check text-info"></i> Reservar
                        </button>
                        <button type="button" class="btn btn-link btn-sm text-decoration-none text-muted ms-auto d-none p-0" id="btnLimpiarRapido">
                            <i class="bi bi-eraser"></i> Quitar filtros
                        </button>
                    </div>

                    <!-- Filtros avanzados plegables (plegados en móvil por defecto) -->
                    <div class="collapse d-md-block mt-3 pt-3 border-top" id="panelFiltrosAvanzados">
                        <div class="row g-2">
                            <div class="col-12 col-sm-6 col-lg-3">
                                <label class="form-label fw-semibold small mb-1" for="id_provincia">Provincia</label>
                                <select class="form-select form-select-sm" name="id_provincia" id="id_provincia">
                                    <?php $oR->rellenarProvincias(true); ?>
                                </select>
                            </div>

                            <div class="col-12 col-sm-6 col-lg-3">
                                <label class="form-label fw-semibold small mb-1" for="id_municipio">Municipio</label>
                                <select class="form-select form-select-sm" name="id_municipio" id="id_municipio">
                                    <option value="TODOS" selected>TODOS</option>
                                </select>
                            </div>

                            <div class="col-6 col-sm-4 col-lg-2">
                                <label class="form-label fw-semibold small mb-1" for="estado">Estado</label>
                                <select class="form-select form-select-sm" name="estado" id="estado">
                                    <option value="" selected>Todos</option>
                                    <option value="visitado">Visitados</option>
                                    <option value="pendiente">Pendientes de ir</option>
                                </select>
                            </div>

                            <div class="col-6 col-sm-4 col-lg-2">
                                <label class="form-label fw-semibold small mb-1" for="calificacion_min">Nota mínima</label>
                                <select class="form-select form-select-sm" name="calificacion_min" id="calificacion_min">
                                    <option value="" selected>Todas</option>
                                    <option value="5">Solo 5 ★</option>
                                    <option value="4">4+ ★</option>
                                    <option value="3">3+ ★</option>
                                </select>
                            </div>

                            <div class="col-12 col-sm-4 col-lg-2">
                                <label class="form-label fw-semibold small mb-1" for="orden">Ordenar por</label>
                                <select class="form-select form-select-sm" name="orden" id="orden">
                                    <option value="ubicacion" selected>Provincia y municipio</option>
                                    <option value="nota_desc">Mejor valorados</option>
                                    <option value="nombre_asc">Nombre (A-Z)</option>
                                    <option value="recientes">Más recientes</option>
                                </select>
                            </div>

                            <div class="col-8 col-sm-6 d-flex align-items-center mt-2">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" role="switch" name="requiere_reserva" id="requiere_reserva" value="1">
                                    <label class="form-check-label small" for="requiere_reserva">Solo sitios donde conviene reservar</label>
                                </div>
                            </div>

                            <div class="col-4 col-sm-6 d-flex justify-content-end align-items-center mt-2">
                                <button class="btn btn-outline-secondary btn-sm" type="button" id="btnLimpiar">
                                    <i class="bi bi-eraser"></i> Limpiar todo
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Selector rápido Lista / Mapa -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="btn-group btn-group-sm" role="group" aria-label="Modo de visualización">
                <button type="button" class="btn btn-primary" id="btnVistaLista">
                    <i class="bi bi-list-ul"></i> Lista
                </button>
                <button type="button" class="btn btn-outline-primary" id="btnVistaMapa">
                    <i class="bi bi-map"></i> Mapa interactivo
                </button>
            </div>
            <div id="leyendaMapa" class="d-none small text-muted d-flex flex-wrap align-items-center gap-3">
                <span><span class="leyenda-dot leyenda-top"></span> 5 ★</span>
                <span><span class="leyenda-dot leyenda-visitado"></span> Visitado</span>
                <span><span class="leyenda-dot leyenda-pendiente"></span> Pendiente de ir</span>
            </div>
        </div>

        <!-- Vista Lista / Recetas / Papelera -->
        <div id="mostrar_cpanel" class="mostrar">
            <div class="text-center text-muted p-4">
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Cargando restaurantes...
            </div>
        </div>

        <!-- Vista Mapa Interactivo -->
        <div id="panel_mapa" class="d-none">
            <div id="avisoSinCoordenadas" class="alert alert-info d-none flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="small" id="textoSinCoordenadas"></div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary btn-sm" id="btnAutoUbicar">
                        <i class="bi bi-geo-alt-fill"></i> Ubicar automáticamente
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm d-none" id="btnDetenerUbicacion">
                        Detener
                    </button>
                </div>
            </div>

            <div class="card border-0 shadow-sm overflow-hidden">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                    <span class="small text-muted" id="resumenMapa">Cargando mapa...</span>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnCentrarMapa">
                        <i class="bi bi-arrows-fullscreen"></i> Ver todos
                    </button>
                </div>
                <div id="mapaRestaurantes"></div>
            </div>

            <div id="listaSinCoordenadas" class="mt-3 d-none"></div>
        </div>
    </main>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const STORAGE_KEY = 'colla_filtros_v1';

        const frmCpanel = document.getElementById("frmCpanel");
        const provincia = document.getElementById("id_provincia");
        const municipio = document.getElementById("id_municipio");
        const inputNombre = document.getElementById("nombre");
        const btnBorrarTexto = document.getElementById("btnBorrarTexto");
        const estado = document.getElementById("estado");
        const calMin = document.getElementById("calificacion_min");
        const orden = document.getElementById("orden");
        const reserva = document.getElementById("requiere_reserva");
        const btnLimpiar = document.getElementById("btnLimpiar");
        const btnLimpiarRapido = document.getElementById("btnLimpiarRapido");
        const badgeFiltros = document.getElementById("badgeFiltrosActivos");

        const chipTodos = document.getElementById("chipTodos");
        const chipCinco = document.getElementById("chipCinco");
        const chipPendientes = document.getElementById("chipPendientes");
        const chipReserva = document.getElementById("chipReserva");

        const btnVistaLista = document.getElementById("btnVistaLista");
        const btnVistaMapa = document.getElementById("btnVistaMapa");
        const leyendaMapa = document.getElementById("leyendaMapa");
        const mostrarCpanel = document.getElementById("mostrar_cpanel");
        const panelMapa = document.getElementById("panel_mapa");
        const resumenMapa = document.getElementById("resumenMapa");
        const avisoSinCoord = document.getElementById("avisoSinCoordenadas");
        const textoSinCoord = document.getElementById("textoSinCoordenadas");
        const btnAutoUbicar = document.getElementById("btnAutoUbicar");
        const btnDetenerUbicacion = document.getElementById("btnDetenerUbicacion");
        const btnCentrarMapa = document.getElementById("btnCentrarMapa");
        const listaSinCoord = document.getElementById("listaSinCoordenadas");

        let vistaActual = 'lista';
        let debounceTimer = null;
        let mapa = null;
        let capaMarcadores = null;
        let marcadoresPorId = new Map();
        let ultimosBounds = null;
        let sinCoordenadasActuales = [];
        let ubicandoActivo = false;
        let detenerSolicitado = false;

        function guardarEstadoEnSesion() {
            try {
                const state = {
                    id_provincia: provincia.value,
                    id_municipio: municipio.value,
                    nombre: inputNombre.value,
                    estado: estado.value,
                    calificacion_min: calMin.value,
                    orden: orden.value,
                    requiere_reserva: reserva.checked,
                    vista: vistaActual
                };
                sessionStorage.setItem(STORAGE_KEY, JSON.stringify(state));
            } catch (e) {}
        }

        function sincronizarUIControles() {
            btnBorrarTexto.classList.toggle('d-none', inputNombre.value.trim() === '');

            const esCinco = (calMin.value === '5');
            const esPend = (estado.value === 'pendiente');
            const esRes = reserva.checked;
            const hayAlgunoRapido = esCinco || esPend || esRes;

            chipTodos.classList.toggle('active', !hayAlgunoRapido && estado.value === '' && calMin.value === '');
            chipCinco.classList.toggle('active', esCinco);
            chipPendientes.classList.toggle('active', esPend);
            chipReserva.classList.toggle('active', esRes);

            let activos = 0;
            if (provincia.value && provincia.value !== 'TODOS') activos++;
            if (municipio.value && municipio.value !== 'TODOS') activos++;
            if (estado.value !== '') activos++;
            if (calMin.value !== '') activos++;
            if (orden.value !== 'ubicacion') activos++;
            if (reserva.checked) activos++;

            badgeFiltros.textContent = activos;
            badgeFiltros.classList.toggle('d-none', activos === 0);
            btnLimpiarRapido.classList.toggle('d-none', activos === 0 && inputNombre.value.trim() === '');
        }

        function inicializarMapa() {
            if (mapa) return;
            mapa = L.map('mapaRestaurantes').setView([39.6, -2.5], 6);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
            }).addTo(mapa);
            capaMarcadores = L.layerGroup().addTo(mapa);
        }

        function construirPopup(r) {
            let estrellas = '';
            for (let i = 1; i <= 5; i++) {
                estrellas += (i <= r.calificacion)
                    ? '<i class="bi bi-star-fill text-warning"></i>'
                    : '<i class="bi bi-star text-secondary opacity-50"></i>';
            }
            const badges = [];
            if (r.estado === 'pendiente') {
                badges.push('<span class="badge bg-warning text-dark">Pendiente</span>');
            }
            if (r.precio) {
                badges.push('<span class="badge bg-light text-dark border">' + escapeHtml(r.precio) + '</span>');
            }
            if (r.requiere_reserva) {
                badges.push('<span class="badge bg-info-subtle text-info-emphasis">Reservar</span>');
            }
            const telHtml = r.telefono
                ? '<div class="small mt-1"><a href="tel:' + escapeHtml(r.telefono.replace(/[^0-9+]/g, '')) + '" class="text-decoration-none"><i class="bi bi-telephone"></i> ' + escapeHtml(r.telefono) + '</a></div>'
                : '';
            const comHtml = r.comentarios
                ? '<p class="small text-muted my-2">' + escapeHtml(r.comentarios) + '</p>'
                : '';

            return '<div class="map-popup">'
                + '<div class="fw-bold fs-6">' + escapeHtml(r.nombre) + '</div>'
                + '<div class="small text-muted mb-1"><i class="bi bi-geo-alt"></i> ' + escapeHtml(r.municipi) + ' (' + escapeHtml(r.prov) + ')</div>'
                + '<div class="mb-1">' + estrellas + ' <small class="fw-semibold">' + r.calificacion + '/5</small></div>'
                + (badges.length ? '<div class="d-flex flex-wrap gap-1 mb-1">' + badges.join(' ') + '</div>' : '')
                + telHtml
                + comHtml
                + '<div class="d-flex flex-wrap gap-1 mt-2 pt-2 border-top">'
                + '<a class="btn btn-primary btn-sm flex-fill" href="' + escapeHtml(r.maps_url) + '" target="_blank" rel="noopener noreferrer"><i class="bi bi-geo-alt-fill"></i> Maps</a>'
                + '<a class="btn btn-success btn-sm flex-fill" href="' + escapeHtml(r.whatsapp_url) + '" target="_blank" rel="noopener noreferrer"><i class="bi bi-whatsapp"></i></a>'
                + '<a class="btn btn-warning btn-sm" href="./restaurants_cpanel_controller.php?id=' + encodeURIComponent(r.id) + '&editar=si"><i class="bi bi-pencil"></i></a>'
                + '</div></div>';
        }

        function pintarMarcadores(restaurantes, enfocarId = null) {
            inicializarMapa();
            capaMarcadores.clearLayers();
            marcadoresPorId.clear();
            sinCoordenadasActuales = [];
            const puntos = [];

            restaurantes.forEach(r => {
                if (r.latitud !== null && r.longitud !== null) {
                    const m = L.marker([r.latitud, r.longitud], {
                        icon: crearIconoRestaurante(r.estado, r.calificacion)
                    }).bindPopup(construirPopup(r), { maxWidth: 300 });
                    m.addTo(capaMarcadores);
                    marcadoresPorId.set(r.id, { marker: m, lat: r.latitud, lng: r.longitud });
                    puntos.push([r.latitud, r.longitud]);
                } else {
                    sinCoordenadasActuales.push(r);
                }
            });

            resumenMapa.innerHTML = '<i class="bi bi-pin-map-fill text-primary"></i> <strong>' + puntos.length + '</strong> de <strong>' + restaurantes.length + '</strong> restaurantes ubicados en el mapa';

            if (enfocarId && marcadoresPorId.has(enfocarId)) {
                const item = marcadoresPorId.get(enfocarId);
                ultimosBounds = puntos.length > 0 ? L.latLngBounds(puntos) : null;
                mapa.setView([item.lat, item.lng], 15);
                item.marker.openPopup();
            } else if (puntos.length > 0) {
                ultimosBounds = L.latLngBounds(puntos);
                mapa.fitBounds(ultimosBounds, { padding: [40, 40], maxZoom: 14 });
            } else {
                ultimosBounds = null;
                mapa.setView([39.6, -2.5], 6);
            }

            actualizarAvisoSinCoordenadas();
        }

        function actualizarAvisoSinCoordenadas() {
            const n = sinCoordenadasActuales.length;
            if (n > 0) {
                avisoSinCoord.classList.remove('d-none');
                avisoSinCoord.classList.add('d-flex');
                if (!ubicandoActivo) {
                    textoSinCoord.innerHTML = '<i class="bi bi-info-circle"></i> Hay <strong>' + n + '</strong> ' + (n === 1 ? 'restaurante' : 'restaurantes') + ' sin coordenadas todavía. Pulsa el botón para ubicarlos automáticamente con OpenStreetMap.';
                }

                let html = '<div class="card border-0 shadow-sm"><div class="card-body py-2 px-3">'
                    + '<div class="small fw-semibold text-muted mb-2"><i class="bi bi-question-circle"></i> Pendientes de ubicar (' + n + '):</div>'
                    + '<div class="d-flex flex-wrap gap-2">';
                sinCoordenadasActuales.forEach(r => {
                    html += '<a class="btn btn-outline-secondary btn-sm" href="./restaurants_cpanel_controller.php?id=' + encodeURIComponent(r.id) + '&editar=si">'
                        + '<i class="bi bi-pencil"></i> ' + escapeHtml(r.nombre) + ' <span class="text-muted">(' + escapeHtml(r.municipi) + ')</span></a>';
                });
                html += '</div></div></div>';
                listaSinCoord.innerHTML = html;
                listaSinCoord.classList.remove('d-none');
            } else {
                avisoSinCoord.classList.add('d-none');
                avisoSinCoord.classList.remove('d-flex');
                listaSinCoord.classList.add('d-none');
                listaSinCoord.innerHTML = '';
            }
        }

        async function cargarDatosMapa(enfocarId = null) {
            inicializarMapa();
            setTimeout(() => mapa.invalidateSize(), 60);
            resumenMapa.textContent = 'Cargando restaurantes en el mapa...';

            const fd = new FormData(frmCpanel);
            fd.append('buscar_mapa', 'si');

            try {
                const resp = await fetch('./restaurants_cpanel_controller.php', { method: 'POST', body: fd });
                const data = await resp.json();
                if (!data.ok) {
                    resumenMapa.textContent = data.error || 'No se pudieron cargar los datos del mapa.';
                    return;
                }
                actualizarBadgePapelera(null, data.papelera_count);
                pintarMarcadores(data.restaurantes || [], enfocarId);
            } catch (e) {
                console.error(e);
                resumenMapa.textContent = 'Error de conexión al cargar el mapa.';
            }
        }

        window.enfocarEnMapa = function(id) {
            cambiarVista('mapa', false);
            panelMapa.scrollIntoView({ behavior: 'smooth', block: 'start' });
            cargarDatosMapa(parseInt(id, 10));
        };

        btnAutoUbicar.addEventListener('click', async function() {
            if (ubicandoActivo || sinCoordenadasActuales.length === 0) return;
            ubicandoActivo = true;
            detenerSolicitado = false;
            btnAutoUbicar.disabled = true;
            btnDetenerUbicacion.classList.remove('d-none');

            const cola = [...sinCoordenadasActuales];
            let ubicados = 0;

            for (let i = 0; i < cola.length; i++) {
                if (detenerSolicitado) break;
                const r = cola[i];
                textoSinCoord.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Ubicando ' + (i + 1) + ' de ' + cola.length + ': <strong>' + escapeHtml(r.nombre) + '</strong> (' + escapeHtml(r.municipi) + ')...';

                const coords = await geocodificarNominatim(r.nombre, r.municipi, r.prov);
                if (coords) {
                    const fd = new FormData();
                    fd.append('guardar_coordenadas', 'si');
                    fd.append('id', r.id);
                    fd.append('latitud', coords.lat.toFixed(7));
                    fd.append('longitud', coords.lng.toFixed(7));

                    try {
                        const res = await fetch('./restaurants_cpanel_controller.php', { method: 'POST', body: fd });
                        const json = await res.json();
                        if (json.ok) {
                            r.latitud = coords.lat;
                            r.longitud = coords.lng;
                            r.maps_url = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(coords.lat + ',' + coords.lng);
                            L.marker([coords.lat, coords.lng], {
                                icon: crearIconoRestaurante(r.estado, r.calificacion)
                            }).bindPopup(construirPopup(r), { maxWidth: 300 }).addTo(capaMarcadores);
                            ubicados++;
                        }
                    } catch (err) {
                        console.error('Error guardando coordenadas:', err);
                    }
                }
                if (i + 1 < cola.length && !detenerSolicitado) {
                    await new Promise(resolve => setTimeout(resolve, 1100));
                }
            }

            ubicandoActivo = false;
            btnAutoUbicar.disabled = false;
            btnDetenerUbicacion.classList.add('d-none');
            await cargarDatosMapa();
            if (ubicados > 0) {
                mostrarToast('Se ubicaron ' + ubicados + ' restaurantes en el mapa.', 'success');
            }
        });

        btnDetenerUbicacion.addEventListener('click', () => { detenerSolicitado = true; });

        btnCentrarMapa.addEventListener('click', function() {
            if (!mapa) return;
            if (ultimosBounds) {
                mapa.fitBounds(ultimosBounds, { padding: [40, 40], maxZoom: 14 });
            } else {
                mapa.setView([39.6, -2.5], 6);
            }
        });

        const realizarBusqueda = () => {
            sincronizarUIControles();
            guardarEstadoEnSesion();
            if (vistaActual === 'mapa') {
                cargarDatosMapa();
                return;
            }
            marcarNavActivo('lista');
            ajaxFormRequest({
                url: './restaurants_cpanel_controller.php',
                formId: 'frmCpanel',
                extraData: { buscar: 'si' },
                targetId: 'mostrar_cpanel'
            });
        };
        window.realizarBusquedaRestaurantes = realizarBusqueda;

        function cambiarVista(modo, cargar = true) {
            vistaActual = modo;
            const esMapa = (modo === 'mapa');
            mostrarCpanel.classList.toggle('d-none', esMapa);
            panelMapa.classList.toggle('d-none', !esMapa);
            leyendaMapa.classList.toggle('d-none', !esMapa);

            btnVistaLista.className = esMapa ? 'btn btn-outline-primary' : 'btn btn-primary';
            btnVistaMapa.className = esMapa ? 'btn btn-primary' : 'btn btn-outline-primary';
            marcarNavActivo(esMapa ? 'mapa' : 'lista');
            guardarEstadoEnSesion();

            if (cargar) {
                realizarBusqueda();
            }
        }
        window.cambiarVista = cambiarVista;

        btnVistaLista.addEventListener('click', () => cambiarVista('lista', true));
        btnVistaMapa.addEventListener('click', () => cambiarVista('mapa', true));

        // Chips rápidos de 1 clic
        chipTodos.addEventListener('click', function() {
            estado.value = '';
            calMin.value = '';
            reserva.checked = false;
            realizarBusqueda();
        });
        chipCinco.addEventListener('click', function() {
            calMin.value = (calMin.value === '5') ? '' : '5';
            realizarBusqueda();
        });
        chipPendientes.addEventListener('click', function() {
            estado.value = (estado.value === 'pendiente') ? '' : 'pendiente';
            realizarBusqueda();
        });
        chipReserva.addEventListener('click', function() {
            reserva.checked = !reserva.checked;
            realizarBusqueda();
        });

        provincia.addEventListener('change', function() {
            rellenarMunicipios('id_provincia', 'id_municipio', true, null, realizarBusqueda);
        });

        [municipio, estado, calMin, orden, reserva].forEach(el => {
            if (el) el.addEventListener('change', realizarBusqueda);
        });

        inputNombre.addEventListener('input', function() {
            sincronizarUIControles();
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(realizarBusqueda, 280);
        });

        btnBorrarTexto.addEventListener('click', function() {
            inputNombre.value = '';
            inputNombre.focus();
            realizarBusqueda();
        });

        frmCpanel.addEventListener('submit', function(event) {
            event.preventDefault();
            clearTimeout(debounceTimer);
            realizarBusqueda();
        });

        function limpiarTodo() {
            frmCpanel.reset();
            municipio.innerHTML = '<option value="TODOS" selected>TODOS</option>';
            try { sessionStorage.removeItem(STORAGE_KEY); } catch (e) {}
            realizarBusqueda();
        }
        btnLimpiar.addEventListener('click', limpiarTodo);
        btnLimpiarRapido.addEventListener('click', limpiarTodo);

        // Atajos de teclado: '/' enfoca buscador, 'Esc' limpia texto si está enfocado
        document.addEventListener('keydown', function(e) {
            const tag = (document.activeElement && document.activeElement.tagName || '').toLowerCase();
            if (e.key === '/' && tag !== 'input' && tag !== 'textarea' && tag !== 'select') {
                e.preventDefault();
                inputNombre.focus();
                inputNombre.select();
            } else if (e.key === 'Escape' && document.activeElement === inputNombre && inputNombre.value !== '') {
                inputNombre.value = '';
                realizarBusqueda();
            }
        });

        // Restauración inicial de filtros y vista desde sessionStorage / URL
        const vistaUrl = new URLSearchParams(window.location.search).get('vista');
        let estadoGuardado = null;
        try {
            const raw = sessionStorage.getItem(STORAGE_KEY);
            if (raw) estadoGuardado = JSON.parse(raw);
        } catch (e) {}

        function arrancarVistaInicial() {
            sincronizarUIControles();
            if (vistaUrl === 'mapa') {
                cambiarVista('mapa', true);
            } else if (vistaUrl === 'recetas') {
                cargarRecetas();
            } else if (vistaUrl === 'papelera') {
                verPapelera();
            } else if (estadoGuardado && estadoGuardado.vista === 'mapa') {
                cambiarVista('mapa', true);
            } else {
                cambiarVista('lista', true);
            }
        }

        if (estadoGuardado) {
            if (estadoGuardado.nombre) inputNombre.value = estadoGuardado.nombre;
            if (estadoGuardado.estado) estado.value = estadoGuardado.estado;
            if (estadoGuardado.calificacion_min) calMin.value = estadoGuardado.calificacion_min;
            if (estadoGuardado.orden) orden.value = estadoGuardado.orden;
            if (estadoGuardado.requiere_reserva) reserva.checked = true;

            if (estadoGuardado.id_provincia && estadoGuardado.id_provincia !== 'TODOS') {
                provincia.value = estadoGuardado.id_provincia;
                rellenarMunicipios('id_provincia', 'id_municipio', true, estadoGuardado.id_municipio || 'TODOS', arrancarVistaInicial);
                return;
            }
        }
        arrancarVistaInicial();
    });
    </script>
</body>
</html>
