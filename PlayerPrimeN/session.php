<?php
/**
 * PlayerPrimeN - Validación de Sesión
 * Soporta sesiones PHP + cookie de respaldo (para hostings con sesiones rotas).
 */

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/functions.php';

// Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar si hay credenciales (sesión o cookie)
$username = getStoredUsername();
$password = getStoredPassword();

if (empty($username) || empty($password)) {
    header("Location: ./login.php");
    exit;
}

// Si la sesión se perdió pero la cookie existe, getStoredPassword ya restauró la sesión
// Actualizar variables globales
$_SESSION['server_url'] = getStoredServerUrl();
$get_dns = $_SESSION['server_url'];

// Validar credenciales contra la API
$authUrl = $get_dns . "/player_api.php?username=" . urlencode($username) . "&password=" . urlencode($password);

$ch = curl_init($authUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$api = json_decode($response, true);

$isValidAuth = isset($api['user_info']['auth']) && $api['user_info']['auth'] == 1;
$isActive = isset($api['user_info']['status']) && $api['user_info']['status'] === "Active";

if (!$isValidAuth || !$isActive) {
    // Limpiar todo
    $_SESSION = [];
    setcookie('ppn_auth', '', time() - 3600, '/');
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();
    header("Location: ./login.php?error=invalid_session");
    exit;
}
