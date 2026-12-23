<?php
// Copia este archivo como config.php y configura las credenciales de tu entorno.
return [
    'db_host'    => getenv('DB_HOST') ?: 'localhost',
    'db_name'    => getenv('DB_NAME') ?: 'colla',
    'db_user'    => getenv('DB_USER') ?: 'root',
    'db_pass'    => getenv('DB_PASS') ?: '',
    'db_charset' => 'utf8mb4',
    // Si se indica api_url (p. ej. 'http://localhost:3000'), la app usa la API REST en lugar de la BD local.
    'api_url'    => getenv('API_URL') ?: '',
];
