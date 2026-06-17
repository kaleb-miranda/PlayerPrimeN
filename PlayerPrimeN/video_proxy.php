<?php
/**
 * PlayerPrimeN - Proxy de Video
 *
 * Soluciona el problema de mixed content (HTTPS → HTTP) en videos.
 * Transmite el video desde el servidor Xtream Codes a través de este proxy.
 *
 * Uso:
 *   video_proxy.php?type=movie&id=123&ext=mp4
 *   video_proxy.php?type=series&id=456&ext=mkv
 *   video_proxy.php?type=live&id=789&ext=m3u8
 */

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar sesión
if (!isset($_SESSION['username'])) {
    http_response_code(401);
    header('Content-Type: text/plain');
    die('No autorizado');
}

$username = $_SESSION['username'];
$password = getStoredPassword();
$serverUrl = XTREAM_SERVER_URL;

// Parámetros
$type = isset($_GET['type']) ? $_GET['type'] : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$ext = isset($_GET['ext']) ? $_GET['ext'] : 'mp4';
$series_id = isset($_GET['series_id']) ? intval($_GET['series_id']) : 0;

if (!$id || !in_array($type, ['movie', 'series', 'live'])) {
    http_response_code(400);
    die('Parámetros inválidos');
}

// Construir URL del video en el servidor Xtream
switch ($type) {
    case 'movie':
        $videoUrl = $serverUrl . "/movie/" . urlencode($username) . "/" . urlencode($password) . "/" . $id . "." . urlencode($ext);
        break;
    case 'series':
        $videoUrl = $serverUrl . "/series/" . urlencode($username) . "/" . urlencode($password) . "/" . $id . "." . urlencode($ext);
        break;
    case 'live':
        $setting_ext = "m3u8";
        if (isset($_COOKIE["settings_array"])) {
            $SettingArray = json_decode($_COOKIE["settings_array"], true);
            $setting_ext = $SettingArray["stream_type"] ?? "m3u8";
        }
        $ext = $setting_ext;
        $videoUrl = $serverUrl . "/live/" . urlencode($username) . "/" . urlencode($password) . "/" . $id . "." . $ext;
        break;
}

$isHLS = ($ext === 'm3u8');

if ($isHLS) {
    // ===== HLS: Proxy de playlist + segmentos =====
    $segmentProxy = ($_SERVER['HTTPS'] ? 'https://' : 'http://')
                  . $_SERVER['HTTP_HOST']
                  . dirname($_SERVER['SCRIPT_NAME'])
                  . '/video_proxy.php?type='
                  . urlencode($type)
                  . '&id=' . $id
                  . '&ext=ts'
                  . '&segment=';

    // Descargar la playlist m3u8
    $playlist = @file_get_contents($videoUrl);

    if ($playlist === false) {
        http_response_code(502);
        header('Content-Type: text/plain');
        die('Error al cargar la playlist');
    }

    // Rewrite de URLs de segmentos .ts
    $lines = explode("\n", $playlist);
    $newPlaylist = '';
    foreach ($lines as $line) {
        $line = rtrim($line);
        // Si es un segmento .ts (no empieza con #)
        if ($line !== '' && $line[0] !== '#') {
            // Si es URL absoluta, extraer solo el nombre del segmento
            if (preg_match('/[?&]segment=/', $line)) {
                // Ya es del proxy, no modificar
            } elseif (filter_var($line, FILTER_VALIDATE_URL)) {
                $parsed = parse_url($line);
                $segName = basename($parsed['path']);
                $newPlaylist .= $segmentProxy . urlencode($segName) . "\n";
            } else {
                $newPlaylist .= $segmentProxy . urlencode($line) . "\n";
            }
        } else {
            $newPlaylist .= $line . "\n";
        }
    }

    header('Content-Type: application/vnd.apple.mpegurl');
    header('Access-Control-Allow-Origin: *');
    header('Cache-Control: no-cache');
    echo $newPlaylist;

} elseif ($ext === 'ts' && isset($_GET['segment'])) {
    // ===== Proxy de segmento .ts individual =====
    $segmentName = $_GET['segment'];
    $segmentUrl = $serverUrl . "/live/" . urlencode($username) . "/" . urlencode($password) . "/" . $id . "/" . urlencode($segmentName);

    // Intentar URL directa primero
    $segmentData = @file_get_contents($segmentUrl);

    if ($segmentData === false) {
        // Intentar con la URL completa
        $segmentData = @file_get_contents($serverUrl . "/" . $segmentName);
    }

    if ($segmentData === false) {
        http_response_code(404);
        die('Segmento no encontrado');
    }

    header('Content-Type: video/mp2t');
    header('Access-Control-Allow-Origin: *');
    header('Cache-Control: max-age=10');
    header('Content-Length: ' . strlen($segmentData));
    echo $segmentData;

} else {
    // ===== VOD (MP4, MKV, etc.): Stream directo =====
    // Usar cURL para mejor manejo de streaming
    $ch = curl_init($videoUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 0); // Sin timeout para streaming
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_WRITEFUNCTION, function($ch, $data) {
        echo $data;
        flush();
        return strlen($data);
    });

    // Obtener headers primero para Content-Type y Content-Length
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $contentLength = curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);

    if ($httpCode !== 200 && $httpCode !== 206) {
        http_response_code(502);
        header('Content-Type: text/plain');
        curl_close($ch);
        die('Error al acceder al video. Código: ' . $httpCode);
    }

    // Enviar headers
    if ($contentType) header('Content-Type: ' . $contentType);
    if ($contentLength) header('Content-Length: ' . $contentLength);
    header('Access-Control-Allow-Origin: *');
    header('Accept-Ranges: bytes');
    header('Cache-Control: no-cache');

    // Hacer la petición real y transmitir
    curl_setopt($ch, CURLOPT_NOBODY, false);
    curl_exec($ch);
    curl_close($ch);
}
