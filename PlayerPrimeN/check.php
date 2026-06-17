<?php
/**
 * PlayerPrimeN - Diagnóstico de Entorno
 * Súbelo a tu hosting y ábrelo en el navegador para verificar todo.
 * BORRA este archivo después de usarlo (contiene info sensible).
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnóstico - PlayerPrimeN</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #0a0a1a; color: #fff; font-family: monospace; padding: 20px; }
        h1 { color: #c084fc; margin-bottom: 20px; font-size: 22px; }
        h2 { color: #a855f7; margin: 25px 0 10px; font-size: 18px; border-bottom: 1px solid #333; padding-bottom: 5px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        td { padding: 10px 15px; border-bottom: 1px solid #222; }
        td:first-child { color: #8b8ba7; width: 40%; }
        td:last-child { font-weight: bold; }
        .ok { color: #4ade80; }
        .fail { color: #f87171; }
        .warn { color: #fbbf24; }
        pre { background: #111; padding: 15px; border-radius: 8px; overflow-x: auto; margin: 10px 0; color: #ccc; font-size: 13px; }
        .info { color: #8b8ba7; font-size: 13px; margin: 5px 0; }
    </style>
</head>
<body>
<h1>🔍 Diagnóstico PlayerPrimeN</h1>

<?php
// ==========================================
// 1. VERSIÓN PHP
// ==========================================
echo "<h2>1. Versión PHP</h2>";
echo "<table>";
$phpVersion = phpversion();
$phpOk = version_compare($phpVersion, '7.4', '>=');
echo "<tr><td>PHP Version</td><td class='" . ($phpOk ? 'ok' : 'fail') . "'>$phpVersion " . ($phpOk ? '✅' : '❌ Necesitas PHP 7.4+') . "</td></tr>";
echo "<tr><td>Server Software</td><td>" . ($_SERVER['SERVER_SOFTWARE'] ?? 'N/A') . "</td></tr>";
echo "<tr><td>SAPI</td><td>" . php_sapi_name() . "</td></tr>";
echo "</table>";

// ==========================================
// 2. EXTENSIONES REQUERIDAS
// ==========================================
echo "<h2>2. Extensiones PHP</h2>";
echo "<table>";

$extensions = [
    'curl' => 'cURL (para llamadas API)',
    'openssl' => 'OpenSSL (para encriptación de credenciales)',
    'json' => 'JSON (para datos API)',
    'session' => 'Sesiones (para login)',
    'mbstring' => 'Multibyte String',
    'fileinfo' => 'File Info',
];

foreach ($extensions as $ext => $desc) {
    $loaded = extension_loaded($ext);
    echo "<tr><td>$ext</td><td class='" . ($loaded ? 'ok' : 'fail') . "'>"
       . ($loaded ? '✅ Cargado' : '❌ NO Cargado')
       . " <span class='info'>- $desc</span></td></tr>";
}
echo "</table>";

// ==========================================
// 3. SESIONES
// ==========================================
echo "<h2>3. Configuración de Sesiones</h2>";
echo "<table>";

$sessionSavePath = session_save_path();
if (empty($sessionSavePath)) {
    $sessionSavePath = sys_get_temp_dir();
}

$sessionWritable = is_writable($sessionSavePath);
echo "<tr><td>Session Save Path</td><td>$sessionSavePath</td></tr>";
echo "<tr><td>¿Escribible?</td><td class='" . ($sessionWritable ? 'ok' : 'fail') . "'>"
   . ($sessionWritable ? '✅ Sí' : '❌ NO - Contacta a tu hosting para que habilite escritura en esta carpeta') . "</td></tr>";

// Intentar iniciar sesión para probar
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION['test_diag'] = 'ok';
$sessionTest = (isset($_SESSION['test_diag']) && $_SESSION['test_diag'] === 'ok');
echo "<tr><td>¿Sesión funciona?</td><td class='" . ($sessionTest ? 'ok' : 'fail') . "'>"
   . ($sessionTest ? '✅ Sí' : '❌ No se puede guardar en sesión') . "</td></tr>";
echo "<tr><td>Session ID</td><td>" . session_id() . "</td></tr>";

// Mostrar configuración de sesión
echo "<tr><td>session.cookie_path</td><td>" . ini_get('session.cookie_path') . "</td></tr>";
echo "<tr><td>session.cookie_secure</td><td>" . (ini_get('session.cookie_secure') ? 'true' : 'false') . "</td></tr>";
echo "<tr><td>session.cookie_samesite</td><td>" . (ini_get('session.cookie_samesite') ?: '(vacío)') . "</td></tr>";
echo "<tr><td>session.gc_maxlifetime</td><td>" . ini_get('session.gc_maxlifetime') . " segundos</td></tr>";
echo "</table>";

// ==========================================
// 4. PHP INFO relevante
// ==========================================
echo "<h2>4. Configuración PHP Relevante</h2>";
echo "<table>";
$checks = [
    'allow_url_fopen' => 'Permite file_get_contents a URLs',
    'allow_url_include' => 'Permite include de URLs',
    'display_errors' => 'Mostrar errores en pantalla',
    'max_execution_time' => 'Timeout máximo de script (segundos)',
    'memory_limit' => 'Límite de memoria',
    'upload_max_filesize' => 'Upload máximo',
    'post_max_size' => 'POST máximo',
];
foreach ($checks as $key => $desc) {
    $val = ini_get($key);
    $style = '';
    if ($key === 'allow_url_fopen' && !$val) $style = 'warn';
    if ($key === 'display_errors' && $val) $style = 'warn';
    echo "<tr><td>$key</td><td class='$style'>" . ($val ?: '0') . " <span class='info'>- $desc</span></td></tr>";
}
echo "</table>";

// ==========================================
// 5. CONECTIVIDAD AL SERVIDOR XTREAM
// ==========================================
echo "<h2>5. Conexión al Servidor de Streaming</h2>";

$testUrl = 'http://mystreamlive.online:80/player_api.php?username=test&password=test';

if (extension_loaded('curl')) {
    $ch = curl_init($testUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $connectTime = curl_getinfo($ch, CURLINFO_CONNECT_TIME);
    curl_close($ch);

    echo "<table>";
    echo "<tr><td>URL probada</td><td style='font-size:12px; word-break:break-all;'>$testUrl</td></tr>";
    echo "<tr><td>Conexión</td><td class='" . ($curlError ? 'fail' : 'ok') . "'>"
       . ($curlError ? '❌ ' . $curlError : '✅ Conectado en ' . round($connectTime, 2) . 's') . "</td></tr>";
    echo "<tr><td>HTTP Code</td><td>" . ($httpCode ?: 'N/A') . " (200 = OK)</td></tr>";
    echo "<tr><td>Respuesta</td><td style='font-size:12px;'>" . htmlspecialchars(substr($response, 0, 200)) . "...</td></tr>";
    echo "</table>";
} else {
    echo "<p class='fail'>❌ cURL no está disponible. No se puede probar la conexión.</p>";
}

// ==========================================
// 6. RUTAS DEL PROYECTO
// ==========================================
echo "<h2>6. Rutas Detectadas</h2>";
echo "<table>";
echo "<tr><td>Document Root</td><td>" . $_SERVER['DOCUMENT_ROOT'] . "</td></tr>";
echo "<tr><td>Script Path</td><td>" . __FILE__ . "</td></tr>";
echo "<tr><td>Script Dirname</td><td>" . __DIR__ . "</td></tr>";
echo "<tr><td>Base Path (cookie)</td><td>" . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . "/</td></tr>";

// Verificar archivos clave
$files = ['config.php', 'login.php', 'session.php', 'api_proxy.php', 'video_proxy.php',
          'includes/env.php', 'includes/functions.php', 'includes/dns/dns.json'];
echo "<tr><td colspan='2' style='color:#c084fc; padding-top:15px;'>Archivos clave:</td></tr>";
foreach ($files as $f) {
    $exists = file_exists(__DIR__ . '/' . $f);
    echo "<tr><td>$f</td><td class='" . ($exists ? 'ok' : 'fail') . "'>"
       . ($exists ? '✅ Existe' : '❌ NO EXISTE') . "</td></tr>";
}
echo "</table>";

// ==========================================
// 7. RECOMENDACIONES
// ==========================================
echo "<h2>7. Recomendaciones</h2>";
echo "<pre>";

$issues = [];

if (!extension_loaded('curl')) {
    $issues[] = "❌ Instala la extensión cURL en cPanel → Select PHP Version → Extensions";
}
if (!extension_loaded('openssl')) {
    $issues[] = "❌ Instala la extensión OpenSSL (necesaria para encriptar credenciales)";
}
if (!$sessionWritable) {
    $issues[] = "❌ La carpeta de sesiones no tiene escritura. Contacta a tu hosting o cambia session.save_path en php.ini";
}
if (!ini_get('allow_url_fopen') && !extension_loaded('curl')) {
    $issues[] = "⚠️ allow_url_fopen está OFF y cURL no disponible. Necesitas al menos uno de los dos.";
}
if (version_compare($phpVersion, '7.4', '<')) {
    $issues[] = "❌ PHP $phpVersion es antiguo. Actualiza a PHP 7.4 o 8.x desde cPanel.";
}

if (empty($issues)) {
    echo "✅ Todo parece estar correcto. El entorno es compatible con PlayerPrimeN.\n\n";
    echo "Si los problemas persisten, verifica:\n";
    echo "  - Que el firewall del hosting permita conexiones salientes al puerto 80\n";
    echo "  - Que el servidor Xtream (mystreamlive.online) esté respondiendo\n";
    echo "  - Que las credenciales de login sean correctas\n";
} else {
    foreach ($issues as $issue) {
        echo $issue . "\n";
    }
}

echo "\n⚠️ BORRA este archivo (check.php) del servidor cuando termines.</pre>";
?>
</body>
</html>
