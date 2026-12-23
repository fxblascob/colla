<?php
if (!isset($oR) && class_exists('Restaurante')) {
    $oR = new Restaurante();
}
$papeleraInicial = (isset($oR) && method_exists($oR, 'contarPapelera')) ? $oR->contarPapelera() : 0;
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Restaurants+ | Colla 359 Ruteros Comilones</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Base de dades de restaurants, Base de datos de restaurantes, Colla 359 Ruteros Comilones">
        <meta name="robots" content="index, follow">
        <link rel="icon" type="image/png" href="./img/logo_colla.png">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
        <link rel="stylesheet" href="./css/estilos.css">
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>

        <script>
            let borradoPendiente = { id: 0, definitivo: false };

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function marcarNavActivo(seccion) {
                const mapaIds = {
                    lista: 'navRestaurantes',
                    mapa: 'navMapa',
                    recetas: 'navRecetas',
                    papelera: 'navPapelera'
                };
                Object.entries(mapaIds).forEach(([clave, id]) => {
                    const el = document.getElementById(id);
                    if (!el) return;
                    if (clave === seccion) {
                        el.classList.remove('btn-outline-light');
                        el.classList.add('btn-light', 'text-dark');
                    } else {
                        el.classList.remove('btn-light', 'text-dark');
                        el.classList.add('btn-outline-light');
                    }
                });
                const btnAnadir = document.getElementById('navAnadir');
                if (btnAnadir) {
                    btnAnadir.classList.toggle('nav-anadir-activo', seccion === 'anadir');
                }
            }

            function mostrarToast(mensaje, tipo = 'success') {
                const cont = document.getElementById('toastContainer');
                if (!cont || !mensaje) return;
                const colores = {
                    success: 'text-bg-success',
                    danger: 'text-bg-danger',
                    warning: 'text-bg-warning',
                    info: 'text-bg-primary'
                };
                const clase = colores[tipo] || 'text-bg-dark';
                const toastEl = document.createElement('div');
                toastEl.className = 'toast align-items-center border-0 ' + clase;
                toastEl.setAttribute('role', 'status');
                toastEl.setAttribute('aria-live', 'polite');
                toastEl.innerHTML = '<div class="d-flex">'
                    + '<div class="toast-body">' + escapeHtml(mensaje) + '</div>'
                    + '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>'
                    + '</div>';
                cont.appendChild(toastEl);
                const t = new bootstrap.Toast(toastEl, { delay: 2800 });
                toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
                t.show();
            }

            function actualizarBadgePapelera(contenedor, countDirecto = null) {
                const badge = document.getElementById('badgePapelera');
                if (!badge) return;
                let count = countDirecto;
                if (count === null) {
                    const wrapper = contenedor ? contenedor.querySelector('[data-papelera-count]') : null;
                    if (!wrapper) return;
                    count = parseInt(wrapper.getAttribute('data-papelera-count'), 10) || 0;
                }
                badge.textContent = count;
                badge.classList.toggle('d-none', count <= 0);
            }

            function procesarToastsEnContenedor(contenedor) {
                if (!contenedor) return;
                const el = contenedor.querySelector('[data-toast]');
                if (el) {
                    mostrarToast(el.getAttribute('data-toast'), el.getAttribute('data-toast-type') || 'success');
                    el.remove();
                }
            }

            function ajaxFormRequest({ url, formId = null, method = 'POST', extraData = {}, targetId = null, onSuccess = null, onError = null }) {
                const fetchOptions = { method: method };
                if (method.toUpperCase() !== 'GET') {
                    const formEl = formId ? document.getElementById(formId) : null;
                    const formData = formEl ? new FormData(formEl) : new FormData();
                    for (const key in extraData) {
                        formData.append(key, extraData[key]);
                    }
                    fetchOptions.body = formData;
                }
                fetch(url, fetchOptions)
                    .then(response => response.text())
                    .then(data => {
                        if (targetId) {
                            const target = document.getElementById(targetId);
                            if (target) {
                                target.innerHTML = data;
                                actualizarBadgePapelera(target);
                                procesarToastsEnContenedor(target);
                            }
                        }
                        if (onSuccess) onSuccess(data);
                    })
                    .catch(error => {
                        if (targetId) {
                            const target = document.getElementById(targetId);
                            if (target) target.innerHTML = '<div class="alert alert-danger">Error en la petición AJAX.</div>';
                        }
                        if (onError) onError(error);
                    });
            }

            function rellenarMunicipios(id_provincia, id_municipio, poner_todos = true, municipio_seleccionado = null, onDone = null) {
                const provEl = document.getElementById(id_provincia);
                const muniEl = document.getElementById(id_municipio);
                if (!provEl || !muniEl) return;

                ajaxFormRequest({
                    url: './restaurants_cpanel_controller.php',
                    method: 'POST',
                    extraData: {
                        id_provincia: provEl.value,
                        id_municipio: municipio_seleccionado || '',
                        poner_todos: poner_todos ? '1' : '0',
                        rellenarMunicipios: 'si'
                    },
                    onSuccess: function(html) {
                        muniEl.innerHTML = html;
                        if (typeof onDone === 'function') onDone();
                    }
                });
            }

            async function geocodificarNominatim(nombre, municipio, provincia) {
                const limpiarProv = (p) => String(p || '').split('/')[0].trim();
                const provLimpia = limpiarProv(provincia);
                const consultas = [];
                if (nombre && municipio) {
                    consultas.push([nombre, municipio, provLimpia, 'España'].filter(Boolean).join(', '));
                }
                if (municipio) {
                    consultas.push([municipio, provLimpia, 'España'].filter(Boolean).join(', '));
                }

                for (let idx = 0; idx < consultas.length; idx++) {
                    const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=es&q=' + encodeURIComponent(consultas[idx]);
                    try {
                        const resp = await fetch(url, { headers: { 'Accept-Language': 'es' } });
                        if (!resp.ok) continue;
                        const data = await resp.json();
                        if (Array.isArray(data) && data.length > 0) {
                            return {
                                lat: parseFloat(data[0].lat),
                                lng: parseFloat(data[0].lon),
                                exacto: idx === 0
                            };
                        }
                    } catch (e) {
                        console.error('Error Nominatim:', e);
                    }
                    if (idx + 1 < consultas.length) {
                        await new Promise(r => setTimeout(r, 1050));
                    }
                }
                return null;
            }

            function crearIconoRestaurante(estado, calificacion) {
                let clase = 'map-pin-visitado';
                let icono = 'bi-cup-hot-fill';
                if (estado === 'pendiente') {
                    clase = 'map-pin-pendiente';
                    icono = 'bi-bookmark-star-fill';
                } else if (parseInt(calificacion, 10) >= 5) {
                    clase = 'map-pin-top';
                    icono = 'bi-star-fill';
                }
                return L.divIcon({
                    className: 'map-pin-wrapper',
                    html: '<div class="map-pin ' + clase + '"><i class="bi ' + icono + '"></i></div>',
                    iconSize: [34, 42],
                    iconAnchor: [17, 42],
                    popupAnchor: [0, -38]
                });
            }

            function alternarEstado(id) {
                ajaxFormRequest({
                    url: './restaurants_cpanel_controller.php',
                    formId: 'frmCpanel',
                    method: 'POST',
                    extraData: { alternar_estado: 'si', id: id },
                    targetId: 'mostrar_cpanel'
                });
            }

            function verEnMapa(id) {
                if (typeof window.enfocarEnMapa === 'function') {
                    window.enfocarEnMapa(id);
                } else {
                    window.location.href = './index.php?vista=mapa';
                }
            }

            function abrirModalBorrado(btnEl) {
                const id = parseInt(btnEl.dataset.id, 10) || 0;
                const nombre = btnEl.dataset.nombre || 'este restaurante';
                const definitivo = btnEl.dataset.definitivo === '1';
                borradoPendiente = { id, definitivo };

                const tituloEl = document.getElementById('modalBorradoTitulo');
                const cuerpoEl = document.getElementById('modalBorradoTexto');
                const btnConfirm = document.getElementById('btnConfirmarBorradoModal');

                if (definitivo) {
                    tituloEl.innerHTML = '<i class="bi bi-exclamation-triangle-fill text-danger"></i> Eliminar definitivamente';
                    cuerpoEl.innerHTML = '¿Eliminar <strong></strong> de forma permanente? Esta acción no se puede deshacer.';
                    btnConfirm.textContent = 'Eliminar definitivamente';
                    btnConfirm.className = 'btn btn-danger';
                } else {
                    tituloEl.innerHTML = '<i class="bi bi-trash3 text-warning"></i> Mover a la papelera';
                    cuerpoEl.innerHTML = '¿Mover <strong></strong> a la papelera? Podrás restaurarlo después si cambias de opinión.';
                    btnConfirm.textContent = 'Mover a papelera';
                    btnConfirm.className = 'btn btn-warning';
                }
                cuerpoEl.querySelector('strong').textContent = nombre;

                const modalEl = document.getElementById('modalConfirmarBorrado');
                const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.show();
            }

            function ejecutarBorradoConfirmado() {
                if (!borradoPendiente.id) return;
                const modalEl = document.getElementById('modalConfirmarBorrado');
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();

                const extra = borradoPendiente.definitivo
                    ? { borrar_definitivo: 'si', id: borradoPendiente.id }
                    : { borrar: 'si', id: borradoPendiente.id };

                ajaxFormRequest({
                    url: './restaurants_cpanel_controller.php',
                    formId: 'frmCpanel',
                    method: 'POST',
                    extraData: extra,
                    targetId: 'mostrar_cpanel'
                });
                borradoPendiente = { id: 0, definitivo: false };
            }

            function restaurarRestaurante(id, desdePapelera = false) {
                ajaxFormRequest({
                    url: './restaurants_cpanel_controller.php',
                    formId: 'frmCpanel',
                    method: 'POST',
                    extraData: {
                        restaurar: 'si',
                        id: id,
                        desde_papelera: desdePapelera ? '1' : '0'
                    },
                    targetId: 'mostrar_cpanel'
                });
            }

            function irAAnadir(event) {
                const provEl = document.getElementById('id_provincia');
                const muniEl = document.getElementById('id_municipio');
                if (!provEl) return; // En otra página sigue el href normal
                if (event) event.preventDefault();
                const params = new URLSearchParams();
                if (provEl.value && provEl.value !== 'TODOS') {
                    params.set('id_provincia', provEl.value);
                }
                if (muniEl && muniEl.value && muniEl.value !== 'TODOS') {
                    params.set('id_municipio', muniEl.value);
                }
                const qs = params.toString();
                window.location.href = './restaurants_alta.php' + (qs ? '?' + qs : '');
            }

            function cargarRecetas(event) {
                if (event) event.preventDefault();
                if (!document.getElementById('frmCpanel')) {
                    window.location.href = './index.php?vista=recetas';
                    return;
                }
                if (typeof window.cambiarVista === 'function') {
                    window.cambiarVista('lista', false);
                }
                marcarNavActivo('recetas');
                ajaxFormRequest({
                    url: './restaurants_cpanel_controller.php?crea_enlaces_dir=./documentos/receptes/',
                    method: 'GET',
                    targetId: 'mostrar_cpanel'
                });
            }

            function verMapa(event) {
                if (event) event.preventDefault();
                if (typeof window.cambiarVista === 'function') {
                    window.cambiarVista('mapa', true);
                } else {
                    window.location.href = './index.php?vista=mapa';
                }
            }

            function verPapelera(event) {
                if (event) event.preventDefault();
                if (!document.getElementById('frmCpanel')) {
                    window.location.href = './index.php?vista=papelera';
                    return;
                }
                if (typeof window.cambiarVista === 'function') {
                    window.cambiarVista('lista', false);
                }
                marcarNavActivo('papelera');
                ajaxFormRequest({
                    url: './restaurants_cpanel_controller.php',
                    method: 'POST',
                    extraData: { buscar: 'si', papelera: '1' },
                    targetId: 'mostrar_cpanel'
                });
            }

            function volverARestaurantes(event) {
                if (event) event.preventDefault();
                if (typeof window.cambiarVista === 'function') {
                    window.cambiarVista('lista', true);
                } else {
                    window.location.href = './index.php';
                }
            }

            function exportarCSV() {
                const formEl = document.getElementById('frmCpanel');
                const params = new URLSearchParams();
                params.append('exportar_csv', 'si');
                if (formEl) {
                    const fd = new FormData(formEl);
                    for (const [k, v] of fd.entries()) {
                        params.append(k, v);
                    }
                }
                window.location.href = './restaurants_cpanel_controller.php?' + params.toString();
            }

            // Botón flotante "Subir arriba"
            window.addEventListener('scroll', function() {
                const btn = document.getElementById('btnSubirArriba');
                if (!btn) return;
                btn.classList.toggle('visible', window.scrollY > 300);
            }, { passive: true });
        </script>
    </head>
    <body>
        <header class="app-header shadow-sm mb-3">
            <div class="container py-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <a href="./index.php" class="text-decoration-none">
                            <img class="logo-cabecera" src="./img/logo_colla.png" alt="Logo Colla 359">
                        </a>
                        <div>
                            <h1 class="h3 mb-0 fw-bold">
                                <a href="./index.php" class="text-decoration-none text-white">Restaurants+</a>
                            </h1>
                            <small class="text-white-50">Colla 359 · Ruteros Comilones</small>
                        </div>
                    </div>

                    <nav class="d-flex flex-wrap gap-2">
                        <a id="navRestaurantes" class="btn btn-light text-dark btn-sm fw-semibold" href="./index.php" onclick="volverARestaurantes(event)">
                            <i class="bi bi-shop"></i> Restaurantes
                        </a>
                        <a id="navMapa" class="btn btn-outline-light btn-sm fw-semibold" href="#" onclick="verMapa(event)">
                            <i class="bi bi-map"></i> Mapa
                        </a>
                        <a id="navAnadir" class="btn btn-warning btn-sm fw-semibold text-dark" href="./restaurants_alta.php" onclick="irAAnadir(event)">
                            <i class="bi bi-plus-lg"></i> Añadir
                        </a>
                        <a id="navRecetas" class="btn btn-outline-light btn-sm" href="#" onclick="cargarRecetas(event)">
                            <i class="bi bi-book"></i> Menjars de la terra
                        </a>
                        <a id="navPapelera" class="btn btn-outline-light btn-sm position-relative" href="#" onclick="verPapelera(event)">
                            <i class="bi bi-trash3"></i> Papelera
                            <span id="badgePapelera" class="badge rounded-pill bg-danger ms-1 <?php echo $papeleraInicial > 0 ? '' : 'd-none'; ?>">
                                <?php echo (int)$papeleraInicial; ?>
                            </span>
                        </a>
                    </nav>
                </div>
            </div>
        </header>

        <!-- Modal de confirmación para borrado -->
        <div class="modal fade" id="modalConfirmarBorrado" tabindex="-1" aria-labelledby="modalBorradoTitulo" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalBorradoTitulo">Confirmar acción</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body" id="modalBorradoTexto"></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-danger" id="btnConfirmarBorradoModal" onclick="ejecutarBorradoConfirmado()">Confirmar</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contenedor de notificaciones Toast -->
        <div id="toastContainer" class="toast-container position-fixed bottom-0 end-0 p-3"></div>

        <!-- Botón flotante para volver arriba -->
        <button type="button" id="btnSubirArriba" class="btn btn-primary rounded-circle shadow"
                onclick="window.scrollTo({ top: 0, behavior: 'smooth' })" title="Subir arriba" aria-label="Subir arriba">
            <i class="bi bi-arrow-up"></i>
        </button>
