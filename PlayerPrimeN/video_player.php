<?php
/**
 * PlayerPrimeN - Reproductor de Video
 * Soporta películas, series y TV en vivo
 */
include "session.php";
include "config.php";
require_once "includes/functions.php";

// NO incluir header.php - el reproductor es standalone sin sidebar

// Obtener y validar parámetros
$id = isset($_GET["id"]) ? intval($_GET["id"]) : 0;
$slug = isset($_GET["slug"]) ? $_GET["slug"] : '';
$ext = isset($_GET["ext"]) && !empty($_GET["ext"]) ? $_GET["ext"] : "mp4";
$series_id = isset($_GET["series_id"]) ? intval($_GET["series_id"]) : 0;

if (!$id) {
    die("<div style='color: white; text-align: center; padding: 50px;'>Error: ID de contenido no proporcionado.</div>");
}

// Construir URL y obtener metadata según el tipo de contenido
$content_name = "Reproduciendo...";
$video_url = "";
$video_url_direct = ""; // URL directa como fallback
$poster = "";
$back_url = "homex.php";

// Usar siempre el proxy de video para evitar problemas cross-origin
switch ($slug) {
    case "movie":
        $video_url_direct = getMovieVideoUrl($get_dns, $username, $password, $id, $ext);
        $video_url = "video_proxy.php?type=movie&id=" . $id . "&ext=" . urlencode($ext);
        $movie_info = getXtreamData('get_vod_info', ['vod_id' => $id]);
        if (!empty($movie_info['info']['name'])) {
            $content_name = $movie_info['info']['name'];
        }
        if (!empty($movie_info['info']['movie_image'])) {
            $poster = $movie_info['info']['movie_image'];
        }
        $back_url = "Movie_description.php?id=" . $id;
        break;

    case "series":
        $video_url_direct = getSeriesVideoUrl($get_dns, $username, $password, $id, $ext);
        $video_url = "video_proxy.php?type=series&id=" . $id . "&ext=" . urlencode($ext) . "&series_id=" . $series_id;
        if ($series_id) {
            $series_info = getXtreamData('get_series_info', ['series_id' => $series_id]);
            if (!empty($series_info['info']['name'])) {
                $content_name = $series_info['info']['name'];
            }
            $back_url = "seriesvideo.php?id=" . $series_id;
        }
        break;

    case "live":
        $setting_ext = "m3u8";
        if (isset($_COOKIE["settings_array"])) {
            $SettingArray = json_decode($_COOKIE["settings_array"], true);
            $setting_ext = $SettingArray["stream_type"] ?? "m3u8";
        }
        $ext = $setting_ext;
        $video_url_direct = $get_dns . "/live/" . urlencode($username) . "/" . urlencode($password) . "/" . $id . "." . $ext;
        $video_url = "video_proxy.php?type=live&id=" . $id . "&ext=" . urlencode($ext);
        // Obtener nombre del canal
        $live_info = getXtreamData('get_live_streams', ['stream_id' => $id]);
        if (!empty($live_info)) {
            foreach ($live_info as $ch) {
                if ($ch['stream_id'] == $id) {
                    $content_name = htmlspecialchars($ch['name']);
                    break;
                }
            }
        }
        $back_url = "tvguide.php";
        break;

    default:
        die("<div style='color: white; text-align: center; padding: 50px;'>Error: Tipo de contenido no válido.</div>");
}

$mime_type = getMimeType($ext);

// Detectar si es HLS (m3u8)
$is_hls = ($ext === 'm3u8' || $ext === 'ts');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PlayerPrimeN - <?php echo htmlspecialchars($content_name); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --bg-primary: #0a0a1a;
            --neon-purple: #a855f7;
            --neon-purple-light: #c084fc;
            --border-color: rgba(168, 85, 247, 0.2);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        html, body {
            background: #000 !important;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            width: 100% !important;
            height: 100% !important;
            height: 100dvh;
            height: 100vh;
            overflow: hidden !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .player-wrapper {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            height: 100%;
            height: 100dvh;
            background: #000;
            display: flex;
            flex-direction: column;
            z-index: 9999;
        }

        /* Barra superior - overlay sin interferir con el video */
        .player-top-bar {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            background: linear-gradient(to bottom, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.4) 60%, transparent 100%);
            pointer-events: none;
        }

        .player-top-bar > * {
            pointer-events: auto;
        }

        .back-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 36px;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(168, 85, 247, 0.35);
            color: white;
            text-decoration: none;
            font-size: 16px;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(168, 85, 247, 0.3);
            flex-shrink: 0;
        }

        .back-btn:hover {
            background: var(--neon-purple);
            transform: scale(1.1);
            box-shadow: 0 0 20px rgba(168, 85, 247, 0.4);
        }

        .content-title {
            color: white;
            font-size: 16px;
            font-weight: 700;
            text-shadow: 0 2px 10px rgba(0,0,0,0.9);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            pointer-events: auto;
        }

        /* Contenedor del video - ocupa todo el espacio */
        .video-container {
            flex: 1;
            width: 100%;
            height: 100%;
            background: #000;
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 0; /* Crucial para flex en Firefox/Safari */
        }

        /* El elemento video o el div de Video.js debe llenar el contenedor */
        .video-container > .video-js,
        .video-container > video {
            width: 100% !important;
            height: 100% !important;
            max-width: 100%;
            max-height: 100%;
            outline: none;
            display: block;
        }

        /* Asegurar que Video.js no desborde */
        .video-js {
            position: absolute !important;
            top: 0;
            left: 0;
            width: 100% !important;
            height: 100% !important;
        }

        /* Arreglar la barra de control de Video.js */
        .video-js .vjs-control-bar {
            z-index: 50;
        }

        /* Estado de carga */
        .loading-overlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            background: rgba(10, 10, 26, 0.95);
            z-index: 5;
            transition: opacity 0.5s ease;
        }

        .loading-overlay.hidden {
            opacity: 0;
            pointer-events: none;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 4px solid rgba(168, 85, 247, 0.2);
            border-top-color: var(--neon-purple);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin-bottom: 16px;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        .loading-text {
            color: var(--neon-purple-light);
            font-size: 15px;
            font-weight: 500;
        }

        .loading-subtitle {
            color: #8b8ba7;
            font-size: 12px;
            margin-top: 6px;
            max-width: 80%;
            text-align: center;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Mensaje de error */
        .error-overlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            display: none;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            background: rgba(10, 10, 26, 0.95);
            z-index: 6;
            padding: 20px;
            text-align: center;
        }

        .error-overlay.show { display: flex; }

        .error-icon {
            font-size: 48px;
            color: #f87171;
            margin-bottom: 16px;
        }

        .error-title {
            color: #fca5a5;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .error-message {
            color: #8b8ba7;
            font-size: 14px;
            margin-bottom: 20px;
            max-width: 450px;
            line-height: 1.5;
        }

        .retry-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%);
            color: white;
            padding: 10px 24px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .retry-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(168, 85, 247, 0.4);
        }

        .switch-player-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            background: transparent;
            color: var(--neon-purple-light);
            padding: 8px 18px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 13px;
            border: 1px solid var(--border-color);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .switch-player-btn:hover {
            background: rgba(168, 85, 247, 0.15);
            border-color: var(--neon-purple);
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .player-top-bar {
                padding: 10px 12px;
            }
            .back-btn {
                min-width: 32px;
                width: 32px;
                height: 32px;
                font-size: 14px;
            }
            .content-title {
                font-size: 14px;
            }
            .error-title { font-size: 18px; }
            .error-message { font-size: 13px; max-width: 90%; }
            .retry-btn { font-size: 13px; padding: 8px 20px; }
        }

        @media (max-width: 480px) {
            .player-top-bar {
                padding: 8px 10px;
            }
            .back-btn {
                min-width: 28px;
                width: 28px;
                height: 28px;
                font-size: 13px;
            }
            .content-title {
                font-size: 12px;
            }
        }

        /* Landscape en mobile: ajustar top bar */
        @media (max-width: 900px) and (orientation: landscape) {
            .player-top-bar {
                padding: 6px 12px;
            }
            .back-btn {
                min-width: 28px;
                width: 28px;
                height: 28px;
            }
            .content-title {
                font-size: 12px;
            }
        }
    </style>
</head>
<body>

<div class="player-wrapper">
    <!-- Barra superior -->
    <div class="player-top-bar">
        <a href="<?php echo $back_url; ?>" class="back-btn" title="Volver">
            <i class="fas fa-arrow-left"></i>
        </a>
        <span class="content-title"><?php echo htmlspecialchars($content_name); ?></span>
    </div>

    <!-- Contenedor de video -->
    <div class="video-container" id="videoContainer">
        <!-- Loading -->
        <div class="loading-overlay" id="loadingOverlay">
            <div class="spinner"></div>
            <div class="loading-text">Cargando contenido...</div>
            <div class="loading-subtitle"><?php echo htmlspecialchars($content_name); ?></div>
        </div>

        <!-- Error -->
        <div class="error-overlay" id="errorOverlay">
            <i class="fas fa-exclamation-circle error-icon"></i>
            <div class="error-title">Error al reproducir</div>
            <div class="error-message" id="errorMessage">
                No se pudo cargar el contenido. Esto puede deberse a una conexión inestable o a que el servidor de streaming no está disponible.
            </div>
            <button class="retry-btn" onclick="retryPlayback()">
                <i class="fas fa-redo"></i> Reintentar
            </button>
            <button class="switch-player-btn" onclick="switchPlayer()">
                <i class="fas fa-exchange-alt"></i> Cambiar reproductor
            </button>
        </div>

        <!-- Video element -->
        <video id="videoPlayer"
               class="video-js vjs-big-play-centered"
               controls
               autoplay
               playsinline
               crossorigin="anonymous"
               poster="<?php echo htmlspecialchars($poster); ?>">
        </video>
    </div>
</div>

<!-- Video.js -->
<link href="https://vjs.zencdn.net/8.10.0/video-js.css" rel="stylesheet" />
<script src="https://vjs.zencdn.net/8.10.0/video.min.js"></script>

<script>
(function() {
    const videoUrl = <?php echo json_encode($video_url); ?>;
    const mimeType = <?php echo json_encode($mime_type); ?>;
    const isHLS = <?php echo json_encode($is_hls); ?>;
    const contentName = <?php echo json_encode($content_name); ?>;
    let player = null;
    let useHlsJS = false;

    const loadingOverlay = document.getElementById('loadingOverlay');
    const errorOverlay = document.getElementById('errorOverlay');
    const errorMessage = document.getElementById('errorMessage');

    function showLoading() {
        loadingOverlay.classList.remove('hidden');
        errorOverlay.classList.remove('show');
    }

    function hideLoading() {
        loadingOverlay.classList.add('hidden');
    }

    function showError(msg) {
        loadingOverlay.classList.add('hidden');
        errorOverlay.classList.add('show');
        if (msg) {
            errorMessage.textContent = msg;
        }
    }

    function initVideoJS() {
        showLoading();

        // Configurar Video.js - sin fluid/fill, el CSS maneja el tamaño
        const videoJsOptions = {
            controls: true,
            autoplay: true,
            preload: 'auto',
            fluid: false,
            fill: false,
            responsive: true,
            playbackRates: [0.5, 1, 1.25, 1.5, 2],
            controlBar: {
                volumePanel: { inline: false },
                pictureInPictureToggle: true,
                fullscreenToggle: true,
            },
            sources: [{
                src: videoUrl,
                type: mimeType
            }]
        };

        // Asegurar que el elemento video esté en el DOM y visible
        const videoEl = document.getElementById('videoPlayer');
        videoEl.style.width = '100%';
        videoEl.style.height = '100%';

        // Inicializar player
        player = videojs('videoPlayer', videoJsOptions);

        player.ready(function() {
            hideLoading();

            // Manejar errores
            player.on('error', function() {
                const error = player.error();
                let msg = 'No se pudo cargar el contenido. ';

                if (error) {
                    switch (error.code) {
                        case 1:
                            msg = 'La reproducción fue cancelada.';
                            break;
                        case 2:
                            msg = 'Error de red. Verifica tu conexión a internet y que el servidor de streaming esté disponible.';
                            break;
                        case 3:
                            msg = 'Error al decodificar el video. El formato puede no ser compatible. Intenta cambiar el formato en Ajustes.';
                            break;
                        case 4:
                            msg = 'Formato de video no soportado o la fuente no está disponible. Verifica que el servidor esté en línea.';
                            break;
                        default:
                            msg = 'Error desconocido al reproducir.';
                    }
                }

                showError(msg);
            });

            player.on('playing', function() {
                hideLoading();
            });

            // Ajustar tamaño al cambiar a fullscreen
            player.on('fullscreenchange', function() {
                if (player.isFullscreen()) {
                    videoEl.style.width = '100%';
                    videoEl.style.height = '100%';
                }
            });
        });
    }

    // Reproductor alternativo con HLS.js si Video.js falla con m3u8
    function initHlsJS() {
        showLoading();
        useHlsJS = true;

        // Destruir player anterior si existe
        if (player) {
            player.dispose();
            player = null;
        }

        const videoEl = document.getElementById('videoPlayer');
        videoEl.className = ''; // Quitar clases de video-js
        videoEl.controls = true;
        videoEl.autoplay = true;
        videoEl.playsInline = true;
        videoEl.style.width = '100%';
        videoEl.style.height = '100%';

        // Cargar HLS.js dinámicamente
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/hls.js@latest';
        script.onload = function() {
            if (Hls.isSupported()) {
                const hls = new Hls({
                    enableWorker: true,
                    lowLatencyMode: false,
                    backBufferLength: 90,
                });

                hls.loadSource(videoUrl);
                hls.attachMedia(videoEl);

                hls.on(Hls.Events.MANIFEST_PARSED, function() {
                    hideLoading();
                    videoEl.play().catch(function(e) {
                        console.log('Autoplay prevented:', e);
                        hideLoading();
                    });
                });

                hls.on(Hls.Events.ERROR, function(event, data) {
                    if (data.fatal) {
                        switch (data.type) {
                            case Hls.ErrorTypes.NETWORK_ERROR:
                                showError('Error de red. El servidor de streaming podría estar caído. Intenta de nuevo más tarde.');
                                break;
                            case Hls.ErrorTypes.MEDIA_ERROR:
                                showError('Error de reproducción. Intentando recuperar...');
                                hls.recoverMediaError();
                                break;
                            default:
                                showError('Error fatal al cargar el stream HLS.');
                                break;
                        }
                    }
                });

                videoEl._hls = hls;
            } else if (videoEl.canPlayType('application/vnd.apple.mpegurl')) {
                // Safari soporta HLS nativamente
                videoEl.src = videoUrl;
                videoEl.addEventListener('loadedmetadata', function() {
                    hideLoading();
                });
                videoEl.addEventListener('error', function() {
                    showError('Error al cargar el stream HLS.');
                });
                videoEl.play().catch(function(e) {
                    console.log('Autoplay prevented:', e);
                });
            } else {
                showError('Tu navegador no soporta reproducción HLS. Intenta con otro navegador o cambia el formato a MPEG (TS) en Ajustes.');
            }
        };
        script.onerror = function() {
            showError('No se pudo cargar el reproductor HLS alternativo. Verifica tu conexión a internet.');
        };
        document.head.appendChild(script);
    }

    // Reproductor nativo simple
    function initNativePlayer() {
        showLoading();
        useHlsJS = false;

        if (player) {
            player.dispose();
            player = null;
        }

        const videoEl = document.getElementById('videoPlayer');
        videoEl.className = '';
        videoEl.controls = true;
        videoEl.autoplay = true;
        videoEl.playsInline = true;
        videoEl.style.width = '100%';
        videoEl.style.height = '100%';

        // Limpiar cualquier HLS.js previo
        if (videoEl._hls) {
            videoEl._hls.destroy();
            videoEl._hls = null;
        }

        videoEl.innerHTML = '';

        const source = document.createElement('source');
        source.src = videoUrl;
        source.type = mimeType;
        videoEl.appendChild(source);

        videoEl.load();

        videoEl.addEventListener('loadeddata', function() {
            hideLoading();
        });

        videoEl.addEventListener('playing', function() {
            hideLoading();
        });

        videoEl.addEventListener('error', function(e) {
            const vError = videoEl.error;
            let msg = 'Error de reproducción. ';
            if (vError) {
                switch (vError.code) {
                    case MediaError.MEDIA_ERR_NETWORK:
                        msg = 'Error de red al cargar el video. El servidor podría estar inaccesible.';
                        break;
                    case MediaError.MEDIA_ERR_SRC_NOT_SUPPORTED:
                        msg = 'Formato no soportado o archivo no encontrado en el servidor.';
                        break;
                    default:
                        msg += 'Código: ' + vError.code;
                }
            }
            showError(msg);
        });

        videoEl.play().catch(function(e) {
            console.log('Autoplay prevented:', e);
            hideLoading();
        });
    }

    window.retryPlayback = function() {
        if (useHlsJS) {
            initHlsJS();
        } else if (isHLS) {
            initHlsJS(); // Usar HLS.js como primera opción para streams
        } else {
            initNativePlayer();
        }
    };

    window.switchPlayer = function() {
        if (useHlsJS) {
            // Cambiar a reproductor nativo
            const videoEl = document.getElementById('videoPlayer');
            if (videoEl._hls) {
                videoEl._hls.destroy();
                videoEl._hls = null;
            }
            initNativePlayer();
        } else {
            // Cambiar a HLS.js
            initHlsJS();
        }
    };

    // Inicializar el reproductor adecuado
    if (isHLS) {
        // Para streams HLS/m3u8, usar HLS.js directamente (más robusto)
        initHlsJS();
    } else {
        // Para VOD (mp4, etc.), usar Video.js
        initVideoJS();
    }

    // Manejar tecla Escape para volver
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            window.location.href = <?php echo json_encode($back_url); ?>;
        }
    });
})();
</script>
</body>
</html>
