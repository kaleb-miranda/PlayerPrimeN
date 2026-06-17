<?php
include "session.php";
include "config.php";
require_once "includes/functions.php";
include "header.php";

$order = isset($_GET['order']) ? $_GET['order'] : 'default';
$id = $_GET["id"];

// Obtener nombre de categoría
$categories_api = getXtreamData('get_vod_categories');
$category_name = "Películas";
foreach ($categories_api as $category) {
    if ($category['category_id'] == $id) {
        $category_name = $category['category_name'];
        break;
    }
}

// Obtener películas
$movie_api = getXtreamData('get_vod_streams', ['category_id' => $id]);

// Ordenar
if ($order == 'recent') {
    usort($movie_api, function($a, $b) {
        return strtotime($b['added']) - strtotime($a['added']);
    });
} elseif ($order == 'az') {
    usort($movie_api, function($a, $b) {
        return strcmp($a['name'], $b['name']);
    });
}
?>

<h1 class="section-title"><?php echo htmlspecialchars($category_name); ?></h1>

<!-- Search + Sort Controls -->
<div style="display: flex; align-items: center; gap: 15px; padding: 0 20px 20px; flex-wrap: wrap;">
    <div style="flex: 1; min-width: 200px; max-width: 350px; position: relative;">
        <i class="fas fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 14px;"></i>
        <input type="text" id="movie-search" placeholder="Filtrar películas..."
               style="width: 100%; padding: 10px 16px 10px 40px; background: var(--bg-card); color: var(--text-primary);
                      border: 1px solid var(--border-color); border-radius: 25px; outline: none; font-size: 14px;
                      transition: all 0.3s ease;"
               oninput="filterMovies()">
    </div>
    <div style="display: flex; align-items: center; gap: 8px;">
        <span style="color: var(--text-muted); font-size: 14px;">Ordenar:</span>
        <select id="order-select" onchange="sortMovies()"
                style="background: var(--bg-card); color: var(--text-primary); border: 1px solid var(--border-color);
                       padding: 10px 20px; border-radius: 25px; outline: none; cursor: pointer;">
            <option value="default" <?php echo $order == 'default' ? 'selected' : ''; ?>>Por defecto</option>
            <option value="recent" <?php echo $order == 'recent' ? 'selected' : ''; ?>>Recién agregadas</option>
            <option value="az" <?php echo $order == 'az' ? 'selected' : ''; ?>>A-Z</option>
        </select>
    </div>
    <span id="movie-count" style="color: var(--text-muted); font-size: 13px; margin-left: auto;"></span>
</div>

<div class="grid-container" id="movie-grid">
    <?php
    foreach ($movie_api as $movie) {
        $title = $movie["name"];
        $stream_id = $movie["stream_id"];
        $poster = (!empty($movie["stream_icon"]) && $movie["stream_icon"] != "https://image.tmdb.org/t/p/w600_and_h900_bestv2")
                  ? $movie["stream_icon"] : "https://i.imgur.com/Mn7aXQD.jpg";
        $medialink = "Movie_description.php?id=" . $stream_id;
        echo "<div class='grid-item' data-title='" . htmlspecialchars(strtolower($title), ENT_QUOTES, 'UTF-8') . "'>
                <a href='$medialink'><img src='$poster' alt='" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "' loading='lazy'></a>
                <p>" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</p>
              </div>";
    }
    ?>
</div>

<div id="no-results" style="display:none; text-align:center; padding:40px; color:var(--text-muted);">
    <i class="fas fa-search" style="font-size:40px; opacity:0.3; margin-bottom:15px; display:block;"></i>
    <p>No se encontraron películas con ese nombre</p>
</div>

<script>
function sortMovies() {
    var order = document.getElementById('order-select').value;
    window.location.href = "?id=<?php echo $id; ?>&order=" + order;
}

function filterMovies() {
    var query = document.getElementById('movie-search').value.toLowerCase();
    var items = document.querySelectorAll('#movie-grid .grid-item');
    var visibleCount = 0;

    items.forEach(function(item) {
        var title = item.getAttribute('data-title') || '';
        if (title.includes(query)) {
            item.style.display = '';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });

    // Mostrar/ocultar mensaje sin resultados
    document.getElementById('no-results').style.display = (visibleCount === 0 && items.length > 0) ? '' : 'none';
    document.getElementById('movie-grid').style.display = (visibleCount === 0 && items.length > 0) ? 'none' : '';

    // Actualizar contador
    var countEl = document.getElementById('movie-count');
    if (query && items.length > 0) {
        countEl.textContent = visibleCount + ' de ' + items.length + ' películas';
    } else {
        countEl.textContent = items.length + ' películas';
    }
}

// Inicializar contador
document.addEventListener('DOMContentLoaded', function() {
    var total = document.querySelectorAll('#movie-grid .grid-item').length;
    document.getElementById('movie-count').textContent = total + ' películas';
});
</script>

<?php include "footer.php"; ?>
