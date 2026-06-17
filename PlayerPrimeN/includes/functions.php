<?php
/**
 * PlayerPrimeN - Funciones Compartidas
 * Este archivo centraliza todas las funciones usadas en el proyecto
 * para eliminar la duplicación de código.
 */

/**
 * Realiza una llamada a la API de Xtream Codes usando cURL
 * @param string $url URL completa del endpoint
 * @param string $userAgent User-Agent a utilizar
 * @return array Datos decodificados del JSON, o array vacío en caso de error
 */
function getApiData($url, $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36') {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, $userAgent);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if (curl_errno($ch)) {
        error_log("cURL Error: " . curl_error($ch) . " URL: " . $url);
        curl_close($ch);
        return [];
    }

    curl_close($ch);

    if ($httpCode !== 200) {
        error_log("API HTTP Error: " . $httpCode . " URL: " . $url);
        return [];
    }

    return json_decode($response, true) ?: [];
}

/**
 * Realiza una llamada a la API con caché en sesión
 * @param string $apiUrl URL del endpoint
 * @param string $cacheKey Clave para guardar en sesión
 * @param int $expirationTime Tiempo de expiración en segundos (default: 300)
 * @return array Datos de la API
 */
function getApiDataWithCache($apiUrl, $cacheKey, $expirationTime = 300) {
    if (isset($_SESSION[$cacheKey]) && (time() - $_SESSION[$cacheKey]['time'] < $expirationTime)) {
        return $_SESSION[$cacheKey]['data'];
    }

    $data = getApiData($apiUrl);

    $_SESSION[$cacheKey] = [
        'time' => time(),
        'data' => $data
    ];
    return $data;
}

/**
 * Obtiene datos desde la API de Xtream con parámetros adicionales
 * @param string $endpoint Acción de la API (get_vod_streams, get_series, etc.)
 * @param array $params Parámetros adicionales
 * @param string $get_dns URL base del servidor
 * @param string $username Usuario
 * @param string $password Contraseña
 * @return array Datos decodificados
 */
function getXtreamData($endpoint, $params = [], $get_dns = null, $username = null, $password = null) {
    // Usar variables globales si no se pasan explícitamente
    if ($get_dns === null) $get_dns = $GLOBALS['get_dns'];
    if ($username === null) $username = $GLOBALS['username'];
    if ($password === null) $password = $GLOBALS['password'];

    $url = $get_dns . "/player_api.php?username=" . urlencode($username) . "&password=" . urlencode($password) . "&action=" . urlencode($endpoint);
    if (!empty($params)) {
        $url .= '&' . http_build_query($params);
    }
    return getApiData($url);
}

/**
 * Obtiene URL de video para película
 * @param string $get_dns URL base del servidor
 * @param string $username Usuario
 * @param string $password Contraseña
 * @param int $id ID del stream
 * @param string $ext Extensión del contenedor
 * @return string URL del video
 */
function getMovieVideoUrl($get_dns, $username, $password, $id, $ext = 'mp4') {
    return $get_dns . "/movie/" . urlencode($username) . "/" . urlencode($password) . "/" . intval($id) . "." . urlencode($ext);
}

/**
 * Obtiene URL de video para serie/episodio
 * @param string $get_dns URL base del servidor
 * @param string $username Usuario
 * @param string $password Contraseña
 * @param int $id ID del episodio
 * @param string $ext Extensión del contenedor
 * @return string URL del video
 */
function getSeriesVideoUrl($get_dns, $username, $password, $id, $ext = 'mp4') {
    return $get_dns . "/series/" . urlencode($username) . "/" . urlencode($password) . "/" . intval($id) . "." . urlencode($ext);
}

/**
 * Decodifica base64 si el string está codificado
 * @param string $data Dato posiblemente codificado
 * @return string Dato decodificado
 */
function decodeBase64IfNeeded($data) {
    if (base64_encode(base64_decode($data, true)) === $data) {
        return base64_decode($data);
    }
    return $data;
}

/**
 * Formatea timestamp EPG a hora legible
 * @param mixed $timestamp Timestamp en segundos, milisegundos o string
 * @return string Hora formateada HH:MM
 */
function formatEPGTime($timestamp) {
    if (is_numeric($timestamp)) {
        if ($timestamp > 10000000000) {
            $timestamp = intval($timestamp / 1000);
        }
        return date('H:i', $timestamp);
    } else {
        $time = strtotime($timestamp);
        return $time ? date('H:i', $time) : '00:00';
    }
}

/**
 * Busca contenido (películas y series) por término de búsqueda
 * @param string $searchQuery Término de búsqueda
 * @param string $get_dns URL base del servidor
 * @param string $username Usuario
 * @param string $password Contraseña
 * @param string $userAgent User-Agent
 * @return array Resultados con claves 'movies' y 'series'
 */
function searchContent($searchQuery, $get_dns, $username, $password, $userAgent = 'Mozilla/5.0') {
    $movie_results = [];
    $series_results = [];

    $movies_api = getXtreamData('get_vod_streams', [], $get_dns, $username, $password);
    $series_api = getXtreamData('get_series', [], $get_dns, $username, $password);

    foreach ($movies_api as $movie) {
        if (stripos($movie['name'], $searchQuery) !== false) {
            $movie_results[] = [
                'title' => htmlspecialchars($movie['name']),
                'id' => htmlspecialchars($movie['stream_id']),
                'poster' => filter_var($movie['stream_icon'], FILTER_VALIDATE_URL)
                    ? $movie['stream_icon']
                    : "https://i.imgur.com/Mn7aXQD.jpg"
            ];
        }
    }

    foreach ($series_api as $series) {
        if (stripos($series['name'], $searchQuery) !== false) {
            $series_results[] = [
                'title' => htmlspecialchars($series['name']),
                'id' => htmlspecialchars($series['series_id']),
                'poster' => filter_var($series['cover'], FILTER_VALIDATE_URL)
                    ? $series['cover']
                    : "https://i.imgur.com/Mn7aXQD.jpg"
            ];
        }
    }

    return ['movies' => $movie_results, 'series' => $series_results];
}

/**
 * Busca canales de TV en vivo por nombre.
 * @param string $searchQuery Término de búsqueda
 * @param string $get_dns URL base del servidor
 * @param string $username Usuario
 * @param string $password Contraseña
 * @return array Resultados de canales
 */
function searchChannels($searchQuery, $get_dns = null, $username = null, $password = null) {
    $channel_results = [];

    // Usar globales si no se pasan
    if ($get_dns === null) $get_dns = $GLOBALS['get_dns'];
    if ($username === null) $username = $GLOBALS['username'];
    if ($password === null) $password = $GLOBALS['password'];

    $live_categories = getXtreamData('get_live_categories', [], $get_dns, $username, $password);

    if (empty($live_categories)) return [];

    foreach ($live_categories as $category) {
        $category_id = $category['category_id'];
        $channels = getXtreamData('get_live_streams', ['category_id' => $category_id], $get_dns, $username, $password);

        if (empty($channels)) continue;

        foreach ($channels as $channel) {
            if (stripos($channel['name'], $searchQuery) !== false) {
                $channel_results[] = [
                    'title' => htmlspecialchars($channel['name']),
                    'id' => htmlspecialchars($channel['stream_id']),
                    'icon' => filter_var($channel['stream_icon'] ?? '', FILTER_VALIDATE_URL)
                        ? $channel['stream_icon']
                        : 'assets/img/logo.png',
                    'category_name' => htmlspecialchars($category['category_name']),
                    'category_id' => htmlspecialchars($category_id)
                ];
            }
        }
    }

    return $channel_results;
}

/**
 * Busca en TODO el contenido (películas + series + canales TV).
 * @param string $searchQuery Término de búsqueda
 * @return array Resultados con claves 'movies', 'series', 'channels'
 */
function searchAllContent($searchQuery) {
    $get_dns = $GLOBALS['get_dns'];
    $username = $GLOBALS['username'];
    $password = $GLOBALS['password'];

    $movies_series = searchContent($searchQuery, $get_dns, $username, $password);
    $channels = searchChannels($searchQuery, $get_dns, $username, $password);

    return [
        'movies' => $movies_series['movies'],
        'series' => $movies_series['series'],
        'channels' => $channels
    ];
}

/**
 * Obtiene el MIME type según la extensión del archivo
 * @param string $ext Extensión del archivo
 * @return string MIME type
 */
function getMimeType($ext) {
    $mime_types = [
        'mp4'  => 'video/mp4',
        'm3u8' => 'application/x-mpegURL',
        'ts'   => 'video/mp2t',
        'webm' => 'video/webm',
        'ogg'  => 'video/ogg',
        'mkv'  => 'video/x-matroska',
        'avi'  => 'video/x-msvideo',
        'flv'  => 'video/x-flv',
    ];
    return $mime_types[strtolower($ext)] ?? 'video/mp4';
}

// ============================================
// FUNCIONES DE SEGURIDAD
// ============================================

/**
 * Encripta datos sensibles para almacenar en sesión.
 * Las credenciales NUNCA deben guardarse en texto plano.
 *
 * @param string $data Dato a encriptar
 * @return string Dato encriptado (base64)
 */
function encryptCredential($data) {
    if (!defined('ENCRYPTION_KEY') || empty($data)) {
        return $data;
    }
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
    $encrypted = openssl_encrypt($data, 'aes-256-cbc', ENCRYPTION_KEY, 0, $iv);
    return base64_encode($iv . $encrypted);
}

/**
 * Desencripta datos almacenados en sesión.
 *
 * @param string $data Dato encriptado (base64)
 * @return string Dato original
 */
function decryptCredential($data) {
    if (!defined('ENCRYPTION_KEY') || empty($data)) {
        return $data;
    }
    $decoded = base64_decode($data);
    if ($decoded === false) return $data;

    $ivLength = openssl_cipher_iv_length('aes-256-cbc');
    if (strlen($decoded) <= $ivLength) return $data;

    $iv = substr($decoded, 0, $ivLength);
    $encrypted = substr($decoded, $ivLength);
    $decrypted = openssl_decrypt($encrypted, 'aes-256-cbc', ENCRYPTION_KEY, 0, $iv);

    return ($decrypted !== false) ? $decrypted : $data;
}

/**
 * Almacena credenciales en sesión + cookie (respaldo para hostings con sesiones rotas).
 *
 * @param string $username Usuario
 * @param string $password Contraseña
 * @param string $serverUrl URL del servidor
 */
function storeCredentials($username, $password, $serverUrl) {
    // Guardar en sesión
    $_SESSION['username'] = $username;
    $_SESSION['password_encrypted'] = encryptCredential($password);
    $_SESSION['server_url'] = $serverUrl;

    // También guardar en cookie como respaldo (sesiones de hosting a veces fallan)
    $cookieData = json_encode([
        'u' => $username,
        'p' => encryptCredential($password),
        's' => $serverUrl
    ]);
    setcookie('ppn_auth', $cookieData, 0, '/', '', false, true);
}

/**
 * Recupera la contraseña. Busca primero en sesión, luego en cookie.
 * @return string Contraseña, o string vacío si no existe
 */
function getStoredPassword() {
    // 1. Intentar sesión (encriptada)
    if (isset($_SESSION['password_encrypted'])) {
        return decryptCredential($_SESSION['password_encrypted']);
    }
    // 2. Compatibilidad hacia atrás (password plano en sesión)
    if (isset($_SESSION['password'])) {
        storeCredentials($_SESSION['username'], $_SESSION['password'], $_SESSION['server_url'] ?? '');
        unset($_SESSION['password']);
        return decryptCredential($_SESSION['password_encrypted']);
    }
    // 3. Respaldo: cookie (para hostings donde la sesión no persiste)
    if (isset($_COOKIE['ppn_auth'])) {
        $data = json_decode($_COOKIE['ppn_auth'], true);
        if (is_array($data) && !empty($data['u']) && !empty($data['p'])) {
            // Restaurar sesión desde cookie
            $_SESSION['username'] = $data['u'];
            $_SESSION['password_encrypted'] = $data['p'];
            $_SESSION['server_url'] = $data['s'] ?? XTREAM_SERVER_URL;
            return decryptCredential($data['p']);
        }
    }
    return '';
}

/**
 * Obtiene el username. Busca en sesión, luego en cookie.
 * @return string Username o vacío
 */
function getStoredUsername() {
    if (isset($_SESSION['username'])) {
        return $_SESSION['username'];
    }
    if (isset($_COOKIE['ppn_auth'])) {
        $data = json_decode($_COOKIE['ppn_auth'], true);
        if (is_array($data) && !empty($data['u'])) {
            return $data['u'];
        }
    }
    return '';
}

/**
 * Obtiene la URL del servidor. Busca en sesión, luego en cookie.
 * @return string URL del servidor
 */
function getStoredServerUrl() {
    if (isset($_SESSION['server_url'])) {
        return $_SESSION['server_url'];
    }
    if (isset($_COOKIE['ppn_auth'])) {
        $data = json_decode($_COOKIE['ppn_auth'], true);
        if (is_array($data) && !empty($data['s'])) {
            return $data['s'];
        }
    }
    return defined('XTREAM_SERVER_URL') ? XTREAM_SERVER_URL : '';
}

// ============================================
// PROTECCIÓN CSRF
// ============================================

/**
 * Genera un token CSRF y lo guarda en cookie Y sesión (doble mecanismo).
 * Esto lo hace inmune a problemas de sesión en el hosting.
 *
 * @return string Token CSRF
 */
function generateCSRFToken() {
    $token = $_SESSION['csrf_token'] ?? null;

    if (empty($token)) {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;

        // También guardar en cookie como respaldo (doble submit)
        setcookie('csrf_token', $token, 0, '/', '', false, true);
    }

    return $token;
}

/**
 * Retorna un campo HTML input hidden con el token CSRF.
 * Usar dentro de cada <form method="POST">.
 *
 * @return string HTML del input hidden
 */
function csrfField() {
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Valida el token CSRF recibido en POST.
 * Prueba primero sesión, luego cookie (doble mecanismo).
 *
 * @return bool True si el token es válido
 */
function validateCSRF() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return true;
    }

    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $cookieToken = $_COOKIE['csrf_token'] ?? '';

    // Aceptar si coincide con sesión O con cookie
    $sessionValid = !empty($token) && !empty($sessionToken) && hash_equals($sessionToken, $token);
    $cookieValid = !empty($token) && !empty($cookieToken) && hash_equals($cookieToken, $token);

    if (!$sessionValid && !$cookieValid) {
        // Si el token de sesión está vacío pero hay cookie, migrar a sesión
        if (empty($sessionToken) && !empty($cookieToken)) {
            $_SESSION['csrf_token'] = $cookieToken;
            // Reintentar
            if (hash_equals($cookieToken, $token)) {
                return true;
            }
        }

        // Regenerar token
        $newToken = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $newToken;
        setcookie('csrf_token', $newToken, 0, '/', '', false, true);

        http_response_code(403);
        die(json_encode([
            'success' => false,
            'message' => 'Sesión expirada. Recarga la página e intenta de nuevo.',
            'csrf_renewed' => true
        ]));
    }

    return true;
}

/**
 * Marca el CSRF como usado después de una acción exitosa.
 */
function consumeCSRF() {
    unset($_SESSION['csrf_token']);
    setcookie('csrf_token', '', time() - 3600, '/', '', false, true);
}
