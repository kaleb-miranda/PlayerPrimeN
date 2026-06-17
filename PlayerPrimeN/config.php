<?php
/**
 * PlayerPrimeN - Configuración
 * Carga el archivo DNS/JSON con configuración del panel.
 */

require_once __DIR__ . '/includes/env.php';

$json_file = __DIR__ . "/includes/dns/dns.json";

// Si el archivo no existe, crear carpeta y archivo con valores por defecto
if (!file_exists($json_file)) {
    if (!is_dir(__DIR__ . '/includes/dns')) {
        mkdir(__DIR__ . '/includes/dns', 0777, true);
    }

    $json = '{
        "default_color": "black",
        "dns_number": "no",
        "server1_name": "StreamLiveFX",
        "server1": "http://stream-live-tv.info:80/",
        "server2_name": "",
        "server2": "",
        "server3_name": "",
        "server3": "",
        "server4_name": "",
        "server4": "",
        "server5_name": "",
        "server5": "",
        "server6_name": "",
        "server6": ""
    }';

    file_put_contents($json_file, $json);
}

// Cargar el archivo JSON
$jsondata = file_get_contents($json_file);
$json = json_decode($jsondata, true);

// Validar que el JSON se haya leído correctamente
if (!is_array($json)) {
    die("Error: No se pudo decodificar el archivo JSON de configuración.");
}

// Asignar variables desde el JSON
$sitename = $json['sitename'] ?? 'PlayerPrimeN';
$adminU = $json['username'] ?? '';
$adminP = $json['password'] ?? '';
$default_color = $json["default_color"] ?? 'black';

// Obtener protocolo y base URL
if (
    (isset($_SERVER['HTTPS']) && ($_SERVER['HTTPS'] == 'on' || $_SERVER['HTTPS'] == 1)) ||
    (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https')
) {
    $protocol = 'https://';
} else {
    $protocol = 'http://';
}

$basedir = $protocol . $_SERVER['HTTP_HOST'] . substr($_SERVER['REQUEST_URI'], 0, strrpos($_SERVER['REQUEST_URI'], '/'));
$get_dir = $basedir;
