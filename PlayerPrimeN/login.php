<?php
require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/functions.php';

// Iniciar sesión (dejar que PHP use su configuración por defecto del hosting)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Función para obtener las películas desde TMDB (solo para fondo visual del login)
function getMoviesFromEndpoint($api_key, $pages = 10) {
    $cache_file = 'movies_cache.json';
    $cache_time = 3600; // 1 hora

    if (file_exists($cache_file) && (time() - filemtime($cache_file) < $cache_time)) {
        $cached = json_decode(file_get_contents($cache_file), true);
        if (is_array($cached)) return $cached;
    }

    $movies = [];
    for ($page = 1; $page <= $pages; $page++) {
        $url = "https://api.themoviedb.org/3/movie/now_playing?api_key=" . urlencode($api_key) . "&language=es-ES&page=" . intval($page);
        $response = @file_get_contents($url);
        if (!$response) continue;
        $data = json_decode($response, true);
        if (isset($data['results']) && is_array($data['results'])) {
            $movies = array_merge($movies, $data['results']);
        }
    }

    $movies = array_filter($movies, function($movie) {
        return isset($movie['poster_path']) && $movie['poster_path'] !== null;
    });

    file_put_contents($cache_file, json_encode($movies));
    return $movies;
}

$api_key = TMDB_API_KEY;
$movies = getMoviesFromEndpoint($api_key);

// Proceso de autenticación del usuario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST["username"]) && isset($_POST["password"])) {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Usuario y contraseña son requeridos.']);
        exit;
    }

    $authUrl = XTREAM_SERVER_URL . "/player_api.php?username=" . urlencode($username) . "&password=" . urlencode($password);

    $ch = curl_init($authUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode !== 200) {
        echo json_encode(['success' => false, 'message' => 'Error de conexión con el servidor. Intenta de nuevo.']);
        exit;
    }

    $api = json_decode($response, true);

    if (isset($api['user_info']['auth']) && $api['user_info']['auth'] == 1 && $api['user_info']['status'] === "Active") {
        // Almacenar credenciales de forma segura (encriptadas)
        storeCredentials($username, $password, XTREAM_SERVER_URL);

        echo json_encode(['success' => true, 'redirect' => 'homex.php']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Credenciales incorrectas o cuenta inactiva']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>PlayerPrimeN - Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --neon-purple: #a855f7;
            --neon-purple-light: #c084fc;
            --neon-purple-dark: #7c3aed;
            --neon-purple-glow: rgba(168, 85, 247, 0.4);
            --neon-purple-glow-soft: rgba(168, 85, 247, 0.15);
            --bg-dark: #0a0a1a;
            --bg-card: rgba(10, 10, 26, 0.85);
        }

        body, html {
            margin: 0;
            padding: 0;
            height: 100%;
            background-color: var(--bg-dark);
            color: #fff;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            overflow: hidden;
        }

        /* ===== CAROUSEL BACKGROUND ===== */
        .carousel-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 0;
        }

        .carousel-content {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-around;
            padding: 20px 0;
            height: 100%;
        }

        .poster {
            width: calc(20% - 20px);
            margin: 10px;
            position: relative;
            overflow: hidden;
            aspect-ratio: 2/3;
            cursor: pointer;
            transition: transform 0.3s ease;
            border-radius: 8px;
        }

        .poster:hover {
            transform: scale(1.1);
            z-index: 10;
        }

        .poster img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .poster-title {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 5px;
            text-align: center;
            opacity: 0;
            transition: opacity 0.3s ease;
            font-size: 12px;
        }

        .poster:hover .poster-title {
            opacity: 1;
        }

        /* ===== OVERLAY ===== */
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(10, 10, 26, 0.85) 0%, rgba(10, 10, 26, 0.6) 100%);
            z-index: 1;
        }

        /* ===== CONTENT ===== */
        .content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            flex-direction: column;
            padding: 20px;
        }

        /* ===== LOGO ANIMATED ===== */
        .brand {
            margin-bottom: 30px;
        }

        .brand h1 {
            font-size: 48px;
            font-weight: 900;
            letter-spacing: 3px;
            background: linear-gradient(135deg, #fff 30%, var(--neon-purple-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: neonPulse 3s ease-in-out infinite;
            text-transform: uppercase;
        }

        .brand p {
            color: var(--neon-purple-light);
            font-size: 14px;
            letter-spacing: 6px;
            text-transform: uppercase;
            margin-top: 8px;
            opacity: 0.7;
        }

        @keyframes neonPulse {
            0%, 100% { 
                filter: drop-shadow(0 0 10px var(--neon-purple-glow));
            }
            50% { 
                filter: drop-shadow(0 0 30px var(--neon-purple-glow)) drop-shadow(0 0 60px rgba(168, 85, 247, 0.2));
            }
        }

        /* ===== LOGIN BOX ===== */
        .login-box {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            padding: 40px 35px;
            border-radius: 20px;
            width: 380px;
            max-width: 90vw;
            border: 1px solid rgba(168, 85, 247, 0.2);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5), 0 0 40px rgba(168, 85, 247, 0.1);
        }

        .login-box h2 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
            color: #fff;
        }

        .login-box .subtitle {
            font-size: 14px;
            color: var(--neon-purple-light);
            margin-bottom: 30px;
            opacity: 0.7;
        }

        .login-box .input-group {
            position: relative;
            margin-bottom: 18px;
        }

        .login-box .input-group i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--neon-purple);
            font-size: 16px;
            opacity: 0.6;
        }

        .login-box input {
            width: 100%;
            padding: 14px 16px 14px 46px;
            border: 1px solid rgba(168, 85, 247, 0.2);
            border-radius: 12px;
            font-size: 15px;
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
            outline: none;
            transition: all 0.3s ease;
        }

        .login-box input::placeholder {
            color: rgba(255, 255, 255, 0.3);
        }

        .login-box input:focus {
            border-color: var(--neon-purple);
            box-shadow: 0 0 25px rgba(168, 85, 247, 0.15);
            background: rgba(168, 85, 247, 0.05);
        }

        .login-box button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 4px 20px rgba(168, 85, 247, 0.3);
            margin-top: 5px;
        }

        .login-box button:hover {
            background: linear-gradient(135deg, #6d28d9 0%, #9333ea 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 35px rgba(168, 85, 247, 0.5);
        }

        .login-box button:active {
            transform: translateY(0);
        }

        /* ===== FOOTER ===== */
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            text-align: center;
            padding: 15px;
            z-index: 2;
            background: linear-gradient(transparent, rgba(10, 10, 26, 0.8));
        }

        .footer p {
            color: rgba(255, 255, 255, 0.4);
            font-size: 13px;
        }

        .footer a {
            color: var(--neon-purple-light);
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer a:hover {
            color: var(--neon-purple);
        }

        /* ===== ERROR MESSAGE ===== */
        .error-msg {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5;
            padding: 12px;
            border-radius: 10px;
            font-size: 14px;
            margin-bottom: 18px;
            display: none;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .brand h1 {
                font-size: 32px;
            }
            .login-box {
                padding: 30px 25px;
            }
        }
    </style>
</head>
<body>
    <!-- Carrusel de Posters (Fondo) -->
    <div class="carousel-container">
        <div class="carousel-content" id="carousel-content">
            <?php 
            foreach ($movies as $movie) {
                echo '<div class="poster">';
                echo '<img src="https://image.tmdb.org/t/p/w500' . $movie['poster_path'] . '" alt="' . $movie['title'] . '" loading="lazy">';
                echo '<div class="poster-title">' . $movie['title'] . '</div>';
                echo '</div>';
            }
            ?>
        </div>
    </div>

    <!-- Overlay -->
    <div class="overlay"></div>

    <!-- Contenido Principal -->
    <div class="content">
        <div class="brand">
            <h1>PlayerPrimeN</h1>
            <p>✦ Streaming Premium ✦</p>
        </div>

        <div class="login-box">
            <h2>Bienvenido</h2>
            <p class="subtitle">Ingresa tus credenciales</p>
            
            <div class="error-msg" id="error-msg"></div>
            
            <form id="login-form" method="POST">
                <div class="input-group">
                    <i class="fas fa-user"></i>
                    <input type="text" placeholder="Usuario" name="username" required autocomplete="username">
                </div>
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" placeholder="Contraseña" name="password" required autocomplete="current-password">
                </div>
                <button type="submit">
                    <i class="fas fa-sign-in-alt" style="margin-right: 8px;"></i> Ingresar
                </button>
            </form>
        </div>
    </div>

    <div class="footer">
        <p>© 2024 <a href="https://t.me/" target="_blank">PlayerPrimeN</a> — Powered by <a href="http://mystreamlive.online:80" target="_blank">MyStreamLive</a></p>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('login-form').addEventListener('submit', function(event) {
            event.preventDefault();

            const formData = new FormData(this);
            const btn = this.querySelector('button');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ingresando...';
            btn.disabled = true;

            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect;
                } else {
                    const errorMsg = document.getElementById('error-msg');
                    errorMsg.textContent = data.message;
                    errorMsg.style.display = 'block';
                    btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Ingresar';
                    btn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                const errorMsg = document.getElementById('error-msg');
                errorMsg.textContent = 'Error de conexión. Intenta de nuevo.';
                errorMsg.style.display = 'block';
                btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Ingresar';
                btn.disabled = false;
            });
        });

        // Carrusel scrolling
        const content = document.querySelector('.carousel-content');
        let scrollPosition = 0;
        const scrollSpeed = 0.5;

        function scrollPosters() {
            scrollPosition += scrollSpeed;
            if (scrollPosition >= content.scrollHeight / 2) {
                scrollPosition = 0;
            }
            content.style.transform = `translateY(-${scrollPosition}px)`;
            requestAnimationFrame(scrollPosters);
        }

        scrollPosters();
    });
    </script>
</body>
</html>
