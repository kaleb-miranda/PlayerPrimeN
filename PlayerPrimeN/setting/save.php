<?php
/**
 * PlayerPrimeN - Guardar Configuración
 * Procesa el formulario de ajustes y guarda las preferencias en cookie.
 */

require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Validar CSRF
validateCSRF();

// Validar entrada
$stream_format = isset($_POST["stream_format"]) ? $_POST["stream_format"] : "m3u8";
$theme_color = isset($_POST["theme_color"]) ? $_POST["theme_color"] : "black";

// Solo permitir valores válidos
$allowed_formats = ["m3u8", "ts"];
$allowed_colors = ["black", "purple", "red", "blue", "gray"];

if (!in_array($stream_format, $allowed_formats)) {
    $stream_format = "m3u8";
}
if (!in_array($theme_color, $allowed_colors)) {
    $theme_color = "black";
}

$pincode = "1111";
$CookieArray = [
    "color" => $theme_color,
    "pincode" => $pincode,
    "stream_type" => $stream_format
];
$CookieArray = json_encode($CookieArray);

// Configurar cookie con opciones seguras
setcookie(
    "settings_array",
    $CookieArray,
    [
        'expires' => time() + 1209600, // 14 días
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ]
);

header("Location: ../settings.php?saved=1");
exit;
