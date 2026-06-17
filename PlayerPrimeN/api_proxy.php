<?php
/**
 * PlayerPrimeN - API Proxy
 *
 * Soluciona el problema de mixed content (HTTPS → HTTP) y CORS en producción.
 * Todas las llamadas fetch() de JavaScript pasan por aquí en lugar de
 * llamar directamente al servidor Xtream Codes.
 */

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar sesión
if (!isset($_SESSION['username'])) {
    http_response_code(401);
    die(json_encode(['error' => 'No autorizado']));
}

$username = $_SESSION['username'];
$password = getStoredPassword();
$serverUrl = XTREAM_SERVER_URL;

// Obtener acción y parámetros
$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

// Lista blanca de acciones permitidas
$allowedActions = [
    'get_live_categories',
    'get_live_streams',
    'get_vod_categories',
    'get_vod_streams',
    'get_vod_info',
    'get_series',
    'get_series_categories',
    'get_series_info',
    'get_short_epg',
];

if (!in_array($action, $allowedActions)) {
    http_response_code(400);
    die(json_encode(['error' => 'Acción no permitida']));
}

// Construir URL
$apiUrl = $serverUrl . "/player_api.php?username=" . urlencode($username)
        . "&password=" . urlencode($password)
        . "&action=" . urlencode($action);

// Agregar parámetros adicionales (category_id, vod_id, stream_id, series_id, limit, etc.)
$allowedParams = ['category_id', 'vod_id', 'stream_id', 'series_id', 'limit'];
foreach ($allowedParams as $param) {
    if (isset($_REQUEST[$param]) && $_REQUEST[$param] !== '') {
        $apiUrl .= '&' . $param . '=' . urlencode($_REQUEST[$param]);
    }
}

// Realizar la llamada cURL
$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
curl_setopt($ch, CURLOPT_TIMEOUT, 60);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($response === false || $httpCode !== 200) {
    http_response_code(502);
    die(json_encode([
        'error' => 'Error al comunicar con el servidor de streaming',
        'http_code' => $httpCode,
        'curl_error' => $curlError
    ]));
}

// Devolver la respuesta tal cual
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
echo $response;
