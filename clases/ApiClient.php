<?php
require_once __DIR__ . '/BaseDatos.php';

/**
 * Cliente HTTP ligero para consumir la API REST de restaurants_node.
 * Se activa cuando `api_url` (en config.php) o la variable de entorno `API_URL` tienen valor.
 */
class ApiClient {
    private $baseUrl = '';
    private $timeout = 10;
    public $error = null;

    public function __construct($baseUrl = null, $timeout = 10) {
        if ($baseUrl === null) {
            $cfg = BaseDatos::cargarConfig();
            $baseUrl = (string)($cfg['api_url'] ?? getenv('API_URL') ?: '');
        }
        $this->baseUrl = rtrim(trim((string)$baseUrl), '/');
        $this->timeout = max(1, (int)$timeout);
    }

    public function isEnabled() {
        return $this->baseUrl !== '';
    }

    public function getBaseUrl() {
        return $this->baseUrl;
    }

    /**
     * Ejecuta una petición HTTP JSON contra la API.
     *
     * @param string $method GET, POST, PUT, DELETE, PATCH
     * @param string $path Ruta relativa, p. ej. '/api/restaurantes'
     * @param array|null $body Cuerpo JSON para POST/PUT/PATCH
     * @param array $query Parámetros query string
     * @return array{ok:bool, status:int, data:mixed, error:?string}
     */
    public function request($method, $path, $body = null, $query = []) {
        $this->error = null;
        if (!$this->isEnabled()) {
            $this->error = 'API no configurada.';
            return ['ok' => false, 'status' => 0, 'data' => null, 'error' => $this->error];
        }

        $url = $this->baseUrl . '/' . ltrim($path, '/');
        if (!empty($query)) {
            $filtered = array_filter($query, function ($v) {
                return $v !== null && $v !== '';
            });
            if (!empty($filtered)) {
                $url .= '?' . http_build_query($filtered);
            }
        }

        $method = strtoupper($method);
        $payload = ($body !== null) ? json_encode($body, JSON_UNESCAPED_UNICODE) : null;

        if (function_exists('curl_init')) {
            return $this->requestCurl($method, $url, $payload);
        }
        return $this->requestStream($method, $url, $payload);
    }

    private function requestCurl($method, $url, $payload) {
        $ch = curl_init($url);
        $headers = ['Accept: application/json'];
        if ($payload !== null) {
            $headers[] = 'Content-Type: application/json';
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => min(5, $this->timeout),
        ]);

        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }

        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            $this->error = 'Error de conexión con la API: ' . ($curlErr ?: 'desconocido');
            error_log('[ApiClient] ' . $method . ' ' . $url . ' -> ' . $this->error);
            return ['ok' => false, 'status' => 0, 'data' => null, 'error' => $this->error];
        }

        return $this->parseResponse($status, $raw);
    }

    private function requestStream($method, $url, $payload) {
        $headers = "Accept: application/json\r\n";
        if ($payload !== null) {
            $headers .= "Content-Type: application/json\r\n";
        }

        $opts = [
            'http' => [
                'method'        => $method,
                'header'        => $headers,
                'timeout'       => $this->timeout,
                'ignore_errors' => true,
            ],
        ];
        if ($payload !== null) {
            $opts['http']['content'] = $payload;
        }

        $context = stream_context_create($opts);
        $raw = @file_get_contents($url, false, $context);
        $status = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $h) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $h, $m)) {
                    $status = (int)$m[1];
                }
            }
        }

        if ($raw === false) {
            $this->error = 'Error de conexión con la API.';
            error_log('[ApiClient] ' . $method . ' ' . $url . ' -> ' . $this->error);
            return ['ok' => false, 'status' => 0, 'data' => null, 'error' => $this->error];
        }

        return $this->parseResponse($status, $raw);
    }

    private function parseResponse($status, $raw) {
        $data = json_decode($raw, true);
        $ok = ($status >= 200 && $status < 300);

        if (!$ok) {
            $msg = (is_array($data) && !empty($data['error']))
                ? (string)$data['error']
                : "Error HTTP {$status} al comunicar con la API.";
            $this->error = $msg;
            return ['ok' => false, 'status' => $status, 'data' => $data, 'error' => $msg];
        }

        return ['ok' => true, 'status' => $status, 'data' => $data, 'error' => null];
    }
}
