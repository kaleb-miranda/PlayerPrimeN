<?php
include "session.php";
include "header.php";
include "config.php";
require_once "includes/functions.php";

// Obtener formato de stream desde cookie
$setting_ext = "m3u8";
if (isset($_COOKIE["settings_array"])) {
    $SettingArray = json_decode($_COOKIE["settings_array"], true);
    $setting_ext = $SettingArray["stream_type"] ?? "m3u8";
}

// Cargar categorías (siempre se cargan)
$live_categories = getXtreamData('get_live_categories');

// Parámetros iniciales (para carga inicial del servidor)
$initial_category_id = isset($_GET['category_id']) ? $_GET['category_id'] : null;
$initial_channel_id = isset($_GET['channel_id']) ? $_GET['channel_id'] : null;

// Cargar canales iniciales si hay categoría
$initial_channels = [];
if ($initial_category_id) {
    $initial_channels = getXtreamData('get_live_streams', ['category_id' => $initial_category_id]);
}

// Cargar info del canal inicial si hay uno seleccionado
$initial_channel_info = null;
$initial_epg_data = [];
if ($initial_channel_id) {
    $channel_info_list = getXtreamData('get_live_streams', ['stream_id' => $initial_channel_id]);
    if (!empty($channel_info_list)) {
        foreach ($channel_info_list as $ch) {
            if ($ch['stream_id'] == $initial_channel_id) {
                $initial_channel_info = $ch;
                break;
            }
        }
    }
    $epg_info = getXtreamData('get_short_epg', ['stream_id' => $initial_channel_id, 'limit' => 10]);
    $initial_epg_data = isset($epg_info['epg_listings']) ? $epg_info['epg_listings'] : [];
    if (!empty($initial_epg_data)) {
        usort($initial_epg_data, function($a, $b) {
            return strtotime($a['start']) - strtotime($b['start']);
        });
    }
}
?>

<style>
    .tv-layout {
        display: flex;
        height: calc(100vh - 60px);
        padding: 15px;
        gap: 15px;
        overflow: hidden;
    }

    .cat-section {
        width: 18%;
        min-width: 180px;
        background: var(--bg-card);
        border-radius: 16px;
        padding: 15px;
        overflow-y: auto;
        border: 1px solid var(--border-color);
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
    }

    .cat-section h3 {
        color: var(--neon-purple-light);
        margin-bottom: 15px;
        font-size: 16px;
        position: sticky;
        top: 0;
        background: var(--bg-card);
        padding-bottom: 10px;
        z-index: 2;
    }

    .cat-search {
        margin-bottom: 10px;
        position: sticky;
        top: 45px;
        z-index: 2;
    }

    .cat-search input {
        width: 100%;
        padding: 8px 12px;
        border-radius: 20px;
        border: 1px solid var(--border-color);
        background: var(--bg-sidebar);
        color: var(--text-primary);
        font-size: 13px;
        outline: none;
    }

    .cat-search input:focus {
        border-color: var(--neon-purple);
        box-shadow: 0 0 10px rgba(168,85,247,0.2);
    }

    .cat-list {
        flex: 1;
        overflow-y: auto;
    }

    .cat-item {
        background: var(--bg-sidebar-hover);
        color: var(--text-secondary);
        padding: 12px 15px;
        cursor: pointer;
        border-radius: 10px;
        transition: all 0.3s ease;
        margin-bottom: 6px;
        font-size: 14px;
        border-left: 3px solid transparent;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .cat-item:hover {
        background: rgba(168,85,247,0.15);
        color: var(--neon-purple-light);
        border-left-color: var(--neon-purple);
    }

    .cat-item.active {
        background: rgba(168,85,247,0.2);
        color: var(--neon-purple-light);
        border-left-color: var(--neon-purple);
    }

    .ch-section {
        width: 22%;
        min-width: 200px;
        background: var(--bg-card);
        border-radius: 16px;
        padding: 15px;
        border: 1px solid var(--border-color);
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .ch-section h3 {
        color: var(--neon-purple-light);
        margin-bottom: 12px;
        font-size: 16px;
        flex-shrink: 0;
    }

    .ch-list {
        flex: 1;
        overflow-y: auto;
    }

    .channel-item {
        display: flex;
        align-items: center;
        background: var(--bg-sidebar-hover);
        color: var(--text-secondary);
        padding: 10px;
        cursor: pointer;
        border-radius: 10px;
        transition: all 0.3s ease;
        margin-bottom: 6px;
        gap: 12px;
    }

    .channel-item:hover {
        background: rgba(168,85,247,0.15);
        color: var(--neon-purple-light);
        transform: translateX(3px);
    }

    .channel-item.active {
        background: rgba(168,85,247,0.2);
        color: var(--neon-purple-light);
        border-left: 3px solid var(--neon-purple);
    }

    .channel-item img {
        width: 45px;
        height: 45px;
        border-radius: 8px;
        object-fit: cover;
        flex-shrink: 0;
    }

    .channel-item span {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        font-size: 13px;
    }

    .ch-placeholder {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        color: var(--text-muted);
        text-align: center;
        padding: 20px;
    }

    .ch-placeholder i {
        font-size: 40px;
        margin-bottom: 15px;
        opacity: 0.3;
    }

    .ch-placeholder p {
        font-size: 14px;
    }

    .video-column {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 0;
    }

    .video-box {
        flex: 1;
        background: #000;
        border-radius: 16px;
        overflow: hidden;
        display: flex;
        justify-content: center;
        align-items: center;
        position: relative;
        border: 1px solid var(--border-color);
        min-height: 300px;
    }

    .video-box video {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .video-placeholder {
        color: var(--text-muted);
        text-align: center;
        padding: 20px;
    }

    .video-placeholder i {
        font-size: 60px;
        color: var(--neon-purple);
        opacity: 0.2;
        margin-bottom: 15px;
        display: block;
    }

    .video-placeholder p {
        font-size: 16px;
    }

    .video-info-overlay {
        position: absolute;
        top: 15px;
        left: 20px;
        color: white;
        z-index: 2;
        text-shadow: 0 2px 10px rgba(0,0,0,0.9);
        font-size: 16px;
        font-weight: 600;
        pointer-events: none;
    }

    .epg-box {
        background: var(--bg-card);
        border-radius: 16px;
        padding: 15px;
        border: 1px solid var(--border-color);
        max-height: 180px;
        overflow-y: auto;
        flex-shrink: 0;
    }

    .epg-box h3 {
        color: var(--neon-purple-light);
        font-size: 14px;
        margin-bottom: 10px;
        position: sticky;
        top: 0;
        background: var(--bg-card);
        padding-bottom: 5px;
    }

    .program-item {
        display: flex;
        justify-content: space-between;
        padding: 7px 0;
        border-bottom: 1px solid var(--border-color);
        font-size: 13px;
    }

    .program-item:last-child { border-bottom: none; }

    .program-title {
        color: var(--text-primary);
        flex: 1;
        padding-right: 10px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .program-time {
        color: var(--neon-purple-light);
        white-space: nowrap;
        flex-shrink: 0;
    }

    .program-current {
        background: rgba(168,85,247,0.1);
        border-radius: 6px;
        padding: 7px 10px;
        margin: 2px -5px;
    }

    .no-epg {
        color: var(--text-muted);
        text-align: center;
        padding: 10px;
        font-size: 13px;
    }

    /* Spinner pequeño para canales */
    .ch-spinner {
        display: flex;
        justify-content: center;
        padding: 20px;
    }

    .ch-spinner .mini-spinner {
        width: 30px;
        height: 30px;
        border: 3px solid rgba(168,85,247,0.2);
        border-top-color: var(--neon-purple);
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    @keyframes spin { to { transform: rotate(360deg); } }

    /* Responsive */
    @media (max-width: 1000px) {
        .tv-layout { flex-direction: column; height: auto; }
        .cat-section, .ch-section { width: 100%; max-height: 30vh; min-width: auto; }
        .video-box { min-height: 250px; }
    }
</style>

<h1 class="section-title" style="font-size: 20px; margin: 15px 20px 0;">
    <i class="fas fa-tv" style="color: var(--neon-purple);"></i> TV en Vivo
</h1>

<div class="tv-layout">
    <!-- ===== COLUMNA 1: CATEGORÍAS ===== -->
    <div class="cat-section" id="catSection">
        <h3><i class="fas fa-list"></i> Categorías</h3>
        <div class="cat-search">
            <input type="text" id="catSearch" placeholder="Filtrar categorías..." autocomplete="off">
        </div>
        <div class="cat-list" id="catList">
            <?php if (!empty($live_categories)): ?>
                <?php foreach ($live_categories as $cat):
                    $cat_id = htmlspecialchars($cat['category_id'], ENT_QUOTES, 'UTF-8');
                    $cat_name = htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8');
                    $active = ($cat_id == $initial_category_id) ? 'active' : '';
                ?>
                    <div class="cat-item <?php echo $active; ?>"
                         data-cat-id="<?php echo $cat_id; ?>"
                         data-cat-name="<?php echo $cat_name; ?>"
                         onclick="selectCategory('<?php echo $cat_id; ?>', this)">
                        <?php echo $cat_name; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="no-epg" style="padding: 20px;">No se pudieron cargar las categorías</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- ===== COLUMNA 2: CANALES ===== -->
    <div class="ch-section" id="chSection">
        <h3><i class="fas fa-satellite-dish"></i> Canales</h3>
        <div class="cat-search" style="margin-bottom: 10px; flex-shrink: 0;">
            <input type="text" id="chSearch" placeholder="Filtrar canales..." autocomplete="off"
                   oninput="filterChannels()">
        </div>
        <div class="ch-list" id="chList">
            <?php if (!empty($initial_channels)): ?>
                <?php foreach ($initial_channels as $ch):
                    $sid = htmlspecialchars($ch["stream_id"], ENT_QUOTES, 'UTF-8');
                    $ch_name = htmlspecialchars($ch["name"], ENT_QUOTES, 'UTF-8');
                    $ch_img = htmlspecialchars($ch["stream_icon"] ?? '', ENT_QUOTES, 'UTF-8');
                    $active = ($sid == $initial_channel_id) ? 'active' : '';
                ?>
                    <div class="channel-item <?php echo $active; ?>"
                         data-ch-id="<?php echo $sid; ?>"
                         data-ch-name="<?php echo $ch_name; ?>"
                         data-ch-img="<?php echo $ch_img; ?>"
                         onclick="selectChannel('<?php echo $sid; ?>', this)">
                        <img src="<?php echo $ch_img ?: 'assets/img/logo.png'; ?>"
                             onerror="this.onerror=null;this.src='assets/img/logo.png';"
                             alt="<?php echo $ch_name; ?>"/>
                        <span><?php echo $ch_name; ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="ch-placeholder">
                    <i class="fas fa-arrow-left"></i>
                    <p>Selecciona una categoría<br>para ver los canales</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ===== COLUMNA 3: REPRODUCTOR + EPG ===== -->
    <div class="video-column">
        <div class="video-box" id="videoBox">
            <?php if ($initial_channel_id && $initial_channel_info):
                $video_url = $get_dns . "/live/" . urlencode($username) . "/" . urlencode($password) . "/" . urlencode($initial_channel_id) . "." . $setting_ext;
            ?>
                <div class="video-info-overlay"><?php echo htmlspecialchars($initial_channel_info['name']); ?></div>
                <video id="liveVideo" class="video-js vjs-default-skin" controls autoplay playsinline style="width:100%;height:100%;">
                    <source src="<?php echo htmlspecialchars($video_url, ENT_QUOTES, 'UTF-8'); ?>" type="application/x-mpegURL">
                </video>
            <?php else: ?>
                <div class="video-placeholder" id="videoPlaceholder">
                    <i class="fas fa-tv"></i>
                    <p>Selecciona un canal para comenzar a ver</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="epg-box" id="epgBox">
            <h3><i class="fas fa-calendar-alt"></i> Guía de Programación</h3>
            <div id="epgList">
                <?php if (!empty($initial_epg_data)): ?>
                    <?php
                    $now = time();
                    foreach ($initial_epg_data as $program):
                        $start_ts = strtotime($program['start']);
                        $end_ts = strtotime($program['end']);
                        $is_current = ($now >= $start_ts && $now <= $end_ts);
                    ?>
                        <div class="program-item <?php echo $is_current ? 'program-current' : ''; ?>">
                            <span class="program-title">
                                <?php echo htmlspecialchars(decodeBase64IfNeeded($program['title']), ENT_QUOTES, 'UTF-8'); ?>
                                <?php if ($is_current): ?>
                                    <span style="color: #4ade80; font-size: 10px; margin-left: 5px;">● EN VIVO</span>
                                <?php endif; ?>
                            </span>
                            <span class="program-time"><?php echo formatEPGTime($program['start']); ?> - <?php echo formatEPGTime($program['end']); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php elseif ($initial_channel_id): ?>
                    <p class="no-epg">No hay información EPG disponible para este canal</p>
                <?php else: ?>
                    <p class="no-epg">Selecciona un canal para ver su programación</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Video.js -->
<link href="https://vjs.zencdn.net/8.10.0/video-js.css" rel="stylesheet" />
<script src="https://vjs.zencdn.net/8.10.0/video.min.js"></script>

<script>
// ===== VARIABLES GLOBALES =====
const getDns = <?php echo json_encode($get_dns); ?>;
const username = <?php echo json_encode($username); ?>;
const password = <?php echo json_encode($password); ?>;
const settingExt = <?php echo json_encode($setting_ext); ?>;

let currentCategoryId = <?php echo json_encode($initial_category_id); ?>;
let currentChannelId = <?php echo json_encode($initial_channel_id); ?>;
let livePlayer = null;

// ===== INICIALIZAR PLAYER SI HAY CANAL =====
<?php if ($initial_channel_id && $initial_channel_info): ?>
document.addEventListener('DOMContentLoaded', function() {
    initLivePlayer(<?php echo json_encode($initial_channel_id); ?>, <?php echo json_encode($initial_channel_info['name']); ?>);
});
<?php endif; ?>

// ===== FILTRO DE CATEGORÍAS =====
document.getElementById('catSearch').addEventListener('input', function() {
    const query = this.value.toLowerCase();
    const items = document.querySelectorAll('#catList .cat-item');
    items.forEach(function(item) {
        const name = item.getAttribute('data-cat-name').toLowerCase();
        item.style.display = name.includes(query) ? '' : 'none';
    });
});

// ===== SELECCIONAR CATEGORÍA =====
function selectCategory(catId, element) {
    // Actualizar UI
    document.querySelectorAll('#catList .cat-item').forEach(el => el.classList.remove('active'));
    element.classList.add('active');
    currentCategoryId = catId;

    // Mostrar loader en canales
    const chList = document.getElementById('chList');
    chList.innerHTML = '<div class="ch-spinner"><div class="mini-spinner"></div></div>';

    // Cargar canales vía Proxy (evita mixed content / CORS en producción)
    const url = 'api_proxy.php?action=get_live_streams&category_id=' + encodeURIComponent(catId);

    fetch(url)
        .then(response => response.json())
        .then(channels => {
            renderChannels(channels, catId);
        })
        .catch(error => {
            console.error('Error loading channels:', error);
            chList.innerHTML = '<div class="ch-placeholder"><i class="fas fa-exclamation-triangle"></i><p>Error al cargar canales</p></div>';
        });

    // Actualizar URL sin recargar
    updateURL(catId, null);
}

// ===== RENDERIZAR CANALES =====
function renderChannels(channels, catId) {
    const chList = document.getElementById('chList');

    if (!channels || channels.length === 0) {
        chList.innerHTML = '<div class="ch-placeholder"><i class="fas fa-satellite-dish"></i><p>No hay canales en esta categoría</p></div>';
        return;
    }

    let html = '';
    channels.forEach(function(ch) {
        const sid = ch.stream_id;
        const name = ch.name || 'Sin nombre';
        const img = ch.stream_icon || 'assets/img/logo.png';
        const active = (sid == currentChannelId) ? 'active' : '';

        html += `
            <div class="channel-item ${active}"
                 data-ch-id="${sid}"
                 data-ch-name="${name.replace(/"/g, '&quot;')}"
                 data-ch-img="${img.replace(/"/g, '&quot;')}"
                 onclick="selectChannel('${sid}', this)">
                <img src="${img}" onerror="this.onerror=null;this.src='assets/img/logo.png';" alt="${name.replace(/"/g, '&quot;')}"/>
                <span>${name}</span>
            </div>
        `;
    });

    chList.innerHTML = html;
}

// ===== SELECCIONAR CANAL =====
function selectChannel(chId, element) {
    // Actualizar UI
    document.querySelectorAll('#chList .channel-item').forEach(el => el.classList.remove('active'));
    element.classList.add('active');
    currentChannelId = chId;

    const chName = element.getAttribute('data-ch-name') || 'Canal';

    // Inicializar reproductor
    initLivePlayer(chId, chName);

    // Cargar EPG
    loadEPG(chId);

    // Actualizar URL sin recargar
    updateURL(currentCategoryId, chId);
}

// ===== INICIALIZAR REPRODUCTOR =====
function initLivePlayer(chId, chName) {
    const videoBox = document.getElementById('videoBox');
    // Usar siempre el proxy de video (evita problemas cross-origin)
    const videoUrl = 'video_proxy.php?type=live&id=' + encodeURIComponent(chId) + '&ext=' + encodeURIComponent(settingExt);

    // Destruir player anterior
    if (livePlayer) {
        livePlayer.dispose();
        livePlayer = null;
    }

    videoBox.innerHTML = `
        <div class="video-info-overlay">${chName}</div>
        <video id="liveVideo" class="video-js vjs-default-skin" controls autoplay playsinline style="width:100%;height:100%;">
            <source src="${videoUrl}" type="application/x-mpegURL">
        </video>
    `;

    // Inicializar Video.js
    livePlayer = videojs('liveVideo', {
        controls: true,
        autoplay: true,
        preload: 'auto',
        fluid: true,
        fill: true,
        liveui: true,
        sources: [{
            src: videoUrl,
            type: 'application/x-mpegURL'
        }]
    });

    livePlayer.ready(function() {
        livePlayer.play().catch(function(e) {
            console.log('Autoplay prevented:', e);
        });
    });

    livePlayer.on('error', function() {
        console.error('Video player error:', livePlayer.error());
    });
}

// ===== CARGAR EPG =====
function loadEPG(chId) {
    const epgList = document.getElementById('epgList');
    epgList.innerHTML = '<div class="ch-spinner"><div class="mini-spinner"></div></div>';

    const url = 'api_proxy.php?action=get_short_epg&stream_id=' + encodeURIComponent(chId) + '&limit=10';

    fetch(url)
        .then(response => response.json())
        .then(data => {
            const epgData = data.epg_listings || [];

            if (epgData.length === 0) {
                epgList.innerHTML = '<p class="no-epg">No hay información EPG disponible para este canal</p>';
                return;
            }

            // Ordenar por hora de inicio
            epgData.sort(function(a, b) {
                return new Date(a.start) - new Date(b.start);
            });

            const now = new Date();
            let html = '';

            epgData.forEach(function(program) {
                const startTime = new Date(program.start);
                const endTime = new Date(program.end);
                const isCurrent = (now >= startTime && now <= endTime);

                // Decodificar título si está en base64
                let title = program.title || 'Sin título';
                try {
                    const decoded = atob(title);
                    if (decoded) title = decoded;
                } catch(e) {
                    // No estaba en base64, usar tal cual
                }

                const startStr = startTime.toLocaleTimeString('es-MX', {hour: '2-digit', minute: '2-digit'});
                const endStr = endTime.toLocaleTimeString('es-MX', {hour: '2-digit', minute: '2-digit'});

                html += `
                    <div class="program-item ${isCurrent ? 'program-current' : ''}">
                        <span class="program-title">
                            ${title}
                            ${isCurrent ? '<span style="color: #4ade80; font-size: 10px; margin-left: 5px;">● EN VIVO</span>' : ''}
                        </span>
                        <span class="program-time">${startStr} - ${endStr}</span>
                    </div>
                `;
            });

            epgList.innerHTML = html;

            // Scroll hacia el programa actual
            const currentProgram = epgList.querySelector('.program-current');
            if (currentProgram) {
                currentProgram.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        })
        .catch(error => {
            console.error('Error loading EPG:', error);
            epgList.innerHTML = '<p class="no-epg">Error al cargar la guía</p>';
        });
}

// ===== FILTRAR CANALES (búsqueda inline) =====
function filterChannels() {
    const query = document.getElementById('chSearch').value.toLowerCase();
    const items = document.querySelectorAll('#chList .channel-item');
    let visibleCount = 0;

    items.forEach(function(item) {
        const name = (item.getAttribute('data-ch-name') || '').toLowerCase();
        if (name.includes(query)) {
            item.style.display = '';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });

    // Mostrar mensaje si no hay resultados
    let noResultsMsg = document.getElementById('chNoResults');
    if (visibleCount === 0 && items.length > 0) {
        if (!noResultsMsg) {
            noResultsMsg = document.createElement('p');
            noResultsMsg.id = 'chNoResults';
            noResultsMsg.className = 'no-epg';
            noResultsMsg.style.padding = '15px';
            noResultsMsg.textContent = 'Ningún canal coincide con "' + query + '"';
            document.getElementById('chList').appendChild(noResultsMsg);
        }
    } else if (noResultsMsg) {
        noResultsMsg.remove();
    }
}

// ===== ACTUALIZAR URL SIN RECARGAR =====
function updateURL(catId, chId) {
    let params = [];
    if (catId) params.push('category_id=' + encodeURIComponent(catId));
    if (chId) params.push('channel_id=' + encodeURIComponent(chId));

    const newURL = window.location.pathname + (params.length ? '?' + params.join('&') : '');
    window.history.replaceState({}, '', newURL);
}

// ===== SCROLL A CATEGORÍA ACTIVA AL CARGAR =====
document.addEventListener('DOMContentLoaded', function() {
    const activeCat = document.querySelector('#catList .cat-item.active');
    if (activeCat) {
        activeCat.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    const activeCh = document.querySelector('#chList .channel-item.active');
    if (activeCh) {
        activeCh.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});
</script>
</body>
</html>
