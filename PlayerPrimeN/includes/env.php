<?php
/**
 * PlayerPrimeN - Configuración de Entorno
 *
 * Todas las claves y configuraciones sensibles deben definirse aquí.
 * En producción, usar variables de entorno del servidor.
 * Para desarrollo local, se usan los valores por defecto abajo.
 *
 * NUNCA subir este archivo con credenciales reales a un repositorio público.
 */

// ============================================
// API KEY DE TMDB (The Movie Database)
// ============================================
define('TMDB_API_KEY', getEnvVar('TMDB_API_KEY', '54a47dfd36406757c9a6b7a0e3fd9cdc'));

// ============================================
// SERVIDOR XTREAM CODES
// ============================================
define('XTREAM_SERVER_URL', getEnvVar('XTREAM_SERVER_URL', 'http://mystreamlive.online:80'));

// ============================================
// CLAVE DE ENCRIPTACIÓN PARA CREDENCIALES EN SESIÓN
// ============================================
// En producción, definir ENCRYPTION_KEY en variables de entorno del servidor
// Generar una nueva con: bin2hex(random_bytes(32))
define('ENCRYPTION_KEY', getEnvVar('ENCRYPTION_KEY', 'd4f8c9e1a7b3f2e6c5d0a9b8f7e6d5c4a3b2e1f0d9c8b7a6f5e4d3c2b1a0'));

// ============================================
// MODO PRODUCCIÓN (desactiva display_errors)
// ============================================
define('PRODUCTION_MODE', getEnvVar('PRODUCTION_MODE', 'true') === 'true');

if (PRODUCTION_MODE) {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

// ============================================
// FUNCIÓN AUXILIAR
// ============================================

/**
 * Obtiene una variable de entorno, con fallback a valor por defecto.
 * Busca en: $_ENV, getenv(), $_SERVER, y archivo .env local
 *
 * @param string $key Nombre de la variable
 * @param string $default Valor por defecto
 * @return string
 */
function getEnvVar($key, $default = '') {
    // 1. Variable de entorno del sistema (producción)
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }
    $env = getenv($key);
    if ($env !== false && $env !== '') {
        return $env;
    }

    // 2. Variable de servidor (algunos hosts)
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return $_SERVER[$key];
    }

    // 3. Archivo .env local (desarrollo)
    $envFile = __DIR__ . '/../.env';
    if (file_exists($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            // Ignorar comentarios
            if ($line === '' || strpos($line, '#') === 0) {
                continue;
            }
            $parts = explode('=', $line, 2);
            if (count($parts) === 2) {
                $envKey = trim($parts[0]);
                $envValue = trim($parts[1]);
                // Quitar comillas
                $envValue = trim($envValue, "\"'");
                if ($envKey === $key && $envValue !== '') {
                    return $envValue;
                }
            }
        }
    }

    return $default;
}
