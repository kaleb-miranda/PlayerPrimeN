<?php
include "session.php";
require_once "includes/functions.php";

// Determinar la página actual y el tipo de contenido
$current_page = basename($_SERVER['PHP_SELF']);

// Detectar el contexto de búsqueda según la página
$search_context = 'all'; // all, movies, series, channels
$search_placeholder = 'Buscar en PlayerPrimeN...';

if (in_array($current_page, ['tvguide.php'])) {
    $search_context = 'channels';
    $search_placeholder = 'Buscar canales de TV...';
} elseif (in_array($current_page, ['moviesondemand.php', 'movies.php', 'Movie_description.php'])) {
    $search_context = 'movies';
    $search_placeholder = 'Buscar películas...';
} elseif (in_array($current_page, ['seriesondemand.php', 'series.php', 'seriesvideo.php'])) {
    $search_context = 'series';
    $search_placeholder = 'Buscar series...';
}

// Procesar búsqueda
$search_query = '';
$search_results = [];

if (isset($_GET['q']) && !empty(trim($_GET['q']))) {
    $search_query = trim($_GET['q']);

    switch ($search_context) {
        case 'channels':
            $search_results = [
                'channels' => searchChannels($search_query),
                'movies' => [],
                'series' => []
            ];
            break;
        case 'movies':
            $all = searchContent($search_query, $get_dns, $username, $password);
            $search_results = ['movies' => $all['movies'], 'series' => [], 'channels' => []];
            break;
        case 'series':
            $all = searchContent($search_query, $get_dns, $username, $password);
            $search_results = ['movies' => [], 'series' => $all['series'], 'channels' => []];
            break;
        default:
            // Búsqueda general - incluye canales
            $search_results = searchAllContent($search_query);
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PlayerPrimeN - Streaming Premium</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/neon-theme.css">
    <style>
        .sidebar .logo a {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .sidebar .logo-text {
            font-family: 'Inter', sans-serif;
            font-weight: 900;
        }
        body {
            background-color: #0a0a1a;
        }

        /* Buscador contextual - badge del tipo */
        .search-badge {
            display: inline-block;
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 10px;
            margin-left: 6px;
            background: rgba(168,85,247,0.2);
            color: var(--neon-purple-light);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Resultados de canales TV */
        .channel-result-item {
            display: flex;
            align-items: center;
            background: var(--bg-card);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid transparent;
            padding: 10px;
            gap: 12px;
        }
        .channel-result-item:hover {
            transform: translateY(-3px);
            border-color: var(--neon-purple);
            box-shadow: 0 8px 25px rgba(168,85,247,0.15);
        }
        .channel-result-item img {
            width: 55px;
            height: 55px;
            border-radius: 10px;
            object-fit: cover;
            flex-shrink: 0;
        }
        .channel-result-info {
            flex: 1;
            min-width: 0;
        }
        .channel-result-info .ch-name {
            color: var(--text-primary);
            font-weight: 600;
            font-size: 14px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .channel-result-info .ch-category {
            color: var(--text-muted);
            font-size: 12px;
            margin-top: 2px;
        }
        .channel-result-item .play-icon {
            color: var(--neon-purple);
            font-size: 18px;
            flex-shrink: 0;
            transition: all 0.3s ease;
        }
        .channel-result-item:hover .play-icon {
            color: var(--neon-purple-light);
            text-shadow: 0 0 10px var(--neon-purple-glow);
        }

        /* Buscador activo en sidebar */
        .search-icon.searching {
            color: var(--neon-purple-light) !important;
            text-shadow: 0 0 15px var(--neon-purple-glow);
        }
    </style>
</head>
<body>

<!-- Menú lateral -->
<div class="sidebar" id="sidebar">
    <div class="logo">
        <a href="homex.php">
            <img src="assets/img/logo.png" alt="Logo" onerror="this.style.display='none'">
            <span class="logo-text">PRIME</span>
        </a>
    </div>

    <a class="search-icon <?php echo !empty($search_query) ? 'searching' : ''; ?>" id="search-icon">
        <i class="fas fa-search"></i><span>Buscar</span>
        <?php if (!empty($search_query)): ?>
            <span class="search-badge">activo</span>
        <?php endif; ?>
    </a>

    <div class="search-container" id="search-container" style="<?php echo !empty($search_query) ? 'display:block;' : ''; ?>">
        <form id="search-form" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="GET">
            <input type="text"
                   placeholder="<?php echo htmlspecialchars($search_placeholder); ?>"
                   name="q"
                   value="<?php echo htmlspecialchars($search_query); ?>"
                   required
                   autocomplete="off">
        </form>
    </div>

    <a href="homex.php" class="<?php echo ($current_page == 'homex.php') ? 'active' : ''; ?>">
        <i class="fas fa-home"></i><span>Inicio</span>
    </a>
    <a href="moviesondemand.php" class="<?php echo in_array($current_page, ['moviesondemand.php', 'movies.php', 'Movie_description.php']) ? 'active' : ''; ?>">
        <i class="fas fa-film"></i><span>Películas</span>
    </a>
    <a href="seriesondemand.php" class="<?php echo in_array($current_page, ['seriesondemand.php', 'series.php', 'seriesvideo.php']) ? 'active' : ''; ?>">
        <i class="fas fa-video"></i><span>Series</span>
    </a>
    <a href="tvguide.php" class="<?php echo ($current_page == 'tvguide.php') ? 'active' : ''; ?>">
        <i class="fas fa-tv"></i><span>TV en Vivo</span>
    </a>
    <a href="myaccount.php" class="<?php echo ($current_page == 'myaccount.php') ? 'active' : ''; ?>">
        <i class="fas fa-user"></i><span>Mi Cuenta</span>
    </a>
    <a href="settings.php" class="<?php echo ($current_page == 'settings.php') ? 'active' : ''; ?>">
        <i class="fas fa-cog"></i><span>Ajustes</span>
    </a>
    <a href="logout.php">
        <i class="fas fa-sign-out-alt"></i><span>Salir</span>
    </a>
</div>

<!-- ===== RESULTADOS DE BÚSQUEDA ===== -->
<?php if (!empty($search_query)): ?>
    <?php
    $total_results = count($search_results['movies'] ?? [])
                   + count($search_results['series'] ?? [])
                   + count($search_results['channels'] ?? []);
    ?>
    <h1 class="section-title">
        Resultados para "<?php echo htmlspecialchars($search_query); ?>"
        <span style="font-size: 14px; color: var(--text-muted); font-weight: 400; margin-left: 12px;">
            (<?php echo $total_results; ?> encontrado<?php echo $total_results != 1 ? 's' : ''; ?>)
        </span>
    </h1>

    <?php if (!empty($search_results['channels'])): ?>
        <h2 class="section-subtitle">
            <i class="fas fa-tv" style="color: var(--neon-purple); margin-right: 8px;"></i>
            Canales de TV (<?php echo count($search_results['channels']); ?>)
        </h2>
        <div class="search-results">
            <?php foreach ($search_results['channels'] as $channel): ?>
                <a href="tvguide.php?category_id=<?php echo urlencode($channel['category_id']); ?>&channel_id=<?php echo urlencode($channel['id']); ?>"
                   style="text-decoration: none;">
                    <div class="channel-result-item">
                        <img src="<?php echo htmlspecialchars($channel['icon']); ?>"
                             onerror="this.onerror=null;this.src='assets/img/logo.png';"
                             alt="<?php echo $channel['title']; ?>">
                        <div class="channel-result-info">
                            <div class="ch-name"><?php echo $channel['title']; ?></div>
                            <div class="ch-category"><?php echo $channel['category_name']; ?></div>
                        </div>
                        <i class="fas fa-play-circle play-icon"></i>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($search_results['movies'])): ?>
        <h2 class="section-subtitle">
            <i class="fas fa-film" style="color: var(--neon-purple); margin-right: 8px;"></i>
            Películas (<?php echo count($search_results['movies']); ?>)
        </h2>
        <div class="search-results">
            <?php foreach ($search_results['movies'] as $movie): ?>
                <div class="result-item">
                    <a href="Movie_description.php?id=<?php echo $movie['id']; ?>">
                        <img src="<?php echo $movie['poster']; ?>" alt="<?php echo $movie['title']; ?>">
                        <p><?php echo $movie['title']; ?></p>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($search_results['series'])): ?>
        <h2 class="section-subtitle">
            <i class="fas fa-video" style="color: var(--neon-purple); margin-right: 8px;"></i>
            Series (<?php echo count($search_results['series']); ?>)
        </h2>
        <div class="search-results">
            <?php foreach ($search_results['series'] as $series): ?>
                <div class="result-item">
                    <a href="seriesvideo.php?id=<?php echo $series['id']; ?>">
                        <img src="<?php echo $series['poster']; ?>" alt="<?php echo $series['title']; ?>">
                        <p><?php echo $series['title']; ?></p>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($total_results === 0): ?>
        <div style="text-align: center; padding: 60px 20px;">
            <i class="fas fa-search" style="font-size: 50px; color: var(--text-muted); opacity: 0.3; margin-bottom: 20px; display: block;"></i>
            <p style="color: var(--text-muted); font-size: 18px; margin-bottom: 8px;">
                Sin resultados para "<?php echo htmlspecialchars($search_query); ?>"
            </p>
            <p style="color: var(--text-muted); font-size: 14px; opacity: 0.7;">
                Intenta con otro término o <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" style="color: var(--neon-purple-light);">limpia la búsqueda</a>
            </p>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- JavaScript del menú y búsqueda -->
<script>
    const sidebar = document.getElementById('sidebar');
    const searchIcon = document.getElementById('search-icon');
    const searchContainer = document.getElementById('search-container');
    let sidebarVisible = false;
    let timeoutId = null;

    document.addEventListener('DOMContentLoaded', function() {
        document.body.style.paddingLeft = "80px";

        // Si hay búsqueda activa, mantener el sidebar expandido
        <?php if (!empty($search_query)): ?>
            sidebar.classList.add('expanded');
            document.body.style.paddingLeft = "220px";
        <?php endif; ?>
    });

    sidebar.addEventListener('mouseenter', function() {
        sidebar.classList.add('expanded');
        document.body.style.paddingLeft = "220px";
        sidebarVisible = true;
        if (timeoutId) { clearTimeout(timeoutId); timeoutId = null; }
    });

    sidebar.addEventListener('mouseleave', function() {
        sidebarVisible = false;
        timeoutId = setTimeout(function() {
            if (!sidebarVisible && !<?php echo !empty($search_query) ? 'true' : 'false'; ?>) {
                sidebar.classList.remove('expanded');
                document.body.style.paddingLeft = "80px";
            }
        }, 2000);
    });

    searchIcon.addEventListener('click', function() {
        const isVisible = searchContainer.style.display !== 'none' && searchContainer.style.display !== '';
        if (isVisible) {
            searchContainer.style.display = 'none';
        } else {
            searchContainer.style.display = 'block';
            sidebar.classList.add('expanded');
            document.body.style.paddingLeft = "220px";
            searchContainer.querySelector('input').focus();
        }
    });

    // Enviar al presionar Enter (sin botón submit visible)
    searchContainer.querySelector('input').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (this.value.trim() !== '') {
                document.getElementById('search-form').submit();
            }
        }
    });

    // Cerrar búsqueda con Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            searchContainer.style.display = 'none';
        }
    });

    document.addEventListener('click', function(e) {
        if (!searchContainer.contains(e.target) && !searchIcon.contains(e.target)) {
            // No cerrar automáticamente si hay búsqueda activa
        }
    });
</script>
