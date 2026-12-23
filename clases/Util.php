<?php

class Util {
    private const BASE_RECETAS = 'documentos/receptes';

    /**
     * Resuelve y valida que una ruta esté dentro del directorio permitido de recetas.
     * Evita ataques de Path Traversal.
     *
     * @param string $dir
     * @return array{abs: string, web: string}|null
     */
    private static function resolverRutaPermitida($dir) {
        $projectRoot = realpath(__DIR__ . '/..');
        $baseAbs = realpath($projectRoot . DIRECTORY_SEPARATOR . self::BASE_RECETAS);
        if ($projectRoot === false || $baseAbs === false) {
            return null;
        }

        $dir = trim((string)$dir);
        if ($dir === '') {
            return ['abs' => $baseAbs, 'web' => './' . self::BASE_RECETAS];
        }

        $candidato = ($dir[0] === DIRECTORY_SEPARATOR)
            ? $dir
            : $projectRoot . DIRECTORY_SEPARATOR . ltrim($dir, './\\');

        $targetAbs = realpath($candidato);
        if ($targetAbs === false || !is_dir($targetAbs)) {
            return null;
        }

        $dentroDeBase = ($targetAbs === $baseAbs)
            || (strpos($targetAbs, $baseAbs . DIRECTORY_SEPARATOR) === 0);

        if (!$dentroDeBase) {
            return null;
        }

        $rel = substr($targetAbs, strlen($projectRoot));
        $rel = str_replace(DIRECTORY_SEPARATOR, '/', $rel);
        return [
            'abs' => $targetAbs,
            'web' => '.' . $rel,
        ];
    }

    /**
     * Codifica cada segmento de una ruta web para URLs con espacios o acentos.
     */
    private static function codificarRutaWeb($webPath) {
        $segmentos = explode('/', $webPath);
        $codificados = [];
        foreach ($segmentos as $seg) {
            $codificados[] = ($seg === '' || $seg === '.') ? $seg : rawurlencode($seg);
        }
        return implode('/', $codificados);
    }

    private static function formatearTamano($bytes) {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0, ',', '.') . ' KB';
        }
        return $bytes . ' B';
    }

    /**
     * Renderiza las recetas como tarjetas Bootstrap modernas con acceso seguro.
     */
    public static function crea_enlaces_dir($dir, $nivel = 5) {
        $ruta = self::resolverRutaPermitida($dir);
        if ($ruta === null) {
            echo '<div class="alert alert-danger" role="alert">Directorio no permitido o inexistente.</div>';
            return;
        }

        $elementos = self::recopilarElementos($ruta['abs'], $ruta['web'], $nivel);

        echo '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="mb-0"><i class="bi bi-book text-primary"></i> Menjars de la terra <span class="badge bg-secondary">' . count($elementos) . '</span></h5>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="volverARestaurantes()">
                    <i class="bi bi-arrow-left"></i> Volver a Restaurantes
                </button>
              </div>';

        if (empty($elementos)) {
            echo '<div class="alert alert-secondary text-center" role="alert">No hay documentos disponibles en esta carpeta.</div>';
            return;
        }

        echo '<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">';
        foreach ($elementos as $item) {
            $tituloSafe = htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8');
            $extUpper = htmlspecialchars(strtoupper($item['ext']), ENT_QUOTES, 'UTF-8');
            $hrefSafe = htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8');
            $metaSafe = htmlspecialchars($item['meta'], ENT_QUOTES, 'UTF-8');

            echo '<div class="col">
                    <div class="card recipe-card h-100 shadow-sm border-0">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-start gap-3 mb-3">
                                <div class="recipe-icon ' . $item['colorClass'] . '">
                                    <i class="bi ' . $item['icon'] . ' fs-3"></i>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <h6 class="card-title mb-1 text-break">' . $tituloSafe . '</h6>
                                    <div class="small text-muted">
                                        <span class="badge bg-light text-dark border me-1">' . $extUpper . '</span>' . $metaSafe . '
                                    </div>
                                </div>
                            </div>
                            <div class="mt-auto d-flex gap-2">
                                <a class="btn btn-primary btn-sm flex-fill" href="' . $hrefSafe . '" target="_blank" rel="noopener noreferrer">
                                    <i class="bi bi-box-arrow-up-right"></i> Abrir
                                </a>';
            if ($item['descargable']) {
                echo '          <a class="btn btn-outline-secondary btn-sm" href="' . $hrefSafe . '" download title="Descargar">
                                    <i class="bi bi-download"></i>
                                </a>';
            }
            echo '          </div>
                        </div>
                    </div>
                  </div>';
        }
        echo '</div>';
    }

    /**
     * Recopila archivos (y subcarpetas hasta $nivel) de forma segura.
     */
    private static function recopilarElementos($absDir, $webDir, $nivel, $prefijo = '') {
        $resultado = [];
        if ($nivel < 1) {
            return $resultado;
        }
        $archivos = self::leerFicherosCarpeta($absDir);
        foreach ($archivos as $fil) {
            $absChild = $absDir . DIRECTORY_SEPARATOR . $fil;
            $webChild = $webDir . '/' . $fil;
            $nombreLimpio = (strpos($fil, '_') === 2) ? substr($fil, 3) : $fil;

            if (is_dir($absChild)) {
                $subPrefijo = ($prefijo === '') ? $nombreLimpio : $prefijo . ' / ' . $nombreLimpio;
                $resultado = array_merge($resultado, self::recopilarElementos($absChild, $webChild, $nivel - 1, $subPrefijo));
                continue;
            }

            $ext = strtolower(pathinfo($fil, PATHINFO_EXTENSION));
            $titulo = pathinfo($nombreLimpio, PATHINFO_FILENAME);
            if ($prefijo !== '') {
                $titulo = $prefijo . ' — ' . $titulo;
            }

            if ($ext === 'txt') {
                $contenido = @file_get_contents($absChild);
                $href = $contenido ? trim($contenido) : '#';
                if (!preg_match('#^https?://#i', $href)) {
                    $href = '#';
                }
                $resultado[] = [
                    'titulo'      => $titulo,
                    'ext'         => 'WEB',
                    'href'        => $href,
                    'meta'        => 'Enlace externo',
                    'icon'        => 'bi-link-45deg',
                    'colorClass'  => 'text-primary',
                    'descargable' => false,
                ];
                continue;
            }

            $icon = 'bi-file-earmark-text-fill';
            $colorClass = 'text-secondary';
            if ($ext === 'pdf') {
                $icon = 'bi-file-earmark-pdf-fill';
                $colorClass = 'text-danger';
            } elseif (in_array($ext, ['odt', 'doc', 'docx'], true)) {
                $icon = 'bi-file-earmark-word-fill';
                $colorClass = 'text-primary';
            } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $icon = 'bi-file-earmark-image-fill';
                $colorClass = 'text-success';
            }

            $tamano = @filesize($absChild);
            $resultado[] = [
                'titulo'      => $titulo,
                'ext'         => $ext ?: 'ARCHIVO',
                'href'        => self::codificarRutaWeb($webChild),
                'meta'        => ($tamano !== false) ? self::formatearTamano($tamano) : '',
                'icon'        => $icon,
                'colorClass'  => $colorClass,
                'descargable' => true,
            ];
        }
        return $resultado;
    }

    /**
     * Devuelve un array con los ficheros visibles de un directorio.
     */
    public static function leerFicherosCarpeta($dir) {
        $archivos = [];
        if ($gd = @opendir($dir)) {
            while (false !== ($fil = readdir($gd))) {
                if ($fil !== '.' && $fil !== '..' && $fil[0] !== '_' && $fil[0] !== '.') {
                    $archivos[$fil] = $fil;
                }
            }
            closedir($gd);
        }
        asort($archivos);
        return $archivos;
    }
}
