<?php
include "session.php";
include "config.php";
require_once "includes/functions.php";
include "header.php";

$order = isset($_GET['order']) ? $_GET['order'] : 'default';
$id = $_GET["id"];

// Obtener nombre de categoría
$categories_api = getXtreamData('get_series_categories');
$category_name = "Series";
if (is_array($categories_api)) {
    foreach ($categories_api as $category) {
        if ($category['category_id'] == $id) {
            $category_name = $category['category_name'];
            break;
        }
    }
}

// Obtener series
$series_api = getXtreamData('get_series', ['category_id' => $id]);

if ($order == 'recent') {
    usort($series_api, function($a, $b) {
        return strtotime($b['added']) - strtotime($a['added']);
    });
} elseif ($order == 'az') {
    usort($series_api, function($a, $b) {
        return strcmp($a['name'], $b['name']);
    });
}
?>

<h1 class="section-title"><?php echo htmlspecialchars($category_name); ?></h1>

<div style="display: flex; align-items: center; gap: 15px; padding: 0 20px 20px; flex-wrap: wrap;">
    <div style="flex: 1; min-width: 200px; max-width: 350px; position: relative;">
        <i class="fas fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 14px;"></i>
        <input type="text" id="series-search" placeholder="Filtrar series..."
               style="width: 100%; padding: 10px 16px 10px 40px; background: var(--bg-card); color: var(--text-primary);
                      border: 1px solid var(--border-color); border-radius: 25px; outline: none; font-size: 14px;
                      transition: all 0.3s ease;"
               oninput="filterSeries()">
    </div>
    <span style="color: var(--text-muted); font-size: 14px;">Ordenar:</span>
    <select id="order-select" onchange="sortSeries()"
            style="background: var(--bg-card); color: var(--text-primary); border: 1px solid var(--border-color);
                   padding: 10px 20px; border-radius: 25px; outline: none; cursor: pointer;">
        <option value="default" <?php echo $order == 'default' ? 'selected' : ''; ?>>Por defecto</option>
        <option value="recent" <?php echo $order == 'recent' ? 'selected' : ''; ?>>Recién agregadas</option>
        <option value="az" <?php echo $order == 'az' ? 'selected' : ''; ?>>A-Z</option>
    </select>
    <span id="series-count" style="color: var(--text-muted); font-size: 13px; margin-left: 10px;"></span>
</div>

<div class="grid-container" id="series-grid">
    <?php
    foreach ($series_api as $series) {
        $title = $series["name"];
        $stream_id = $series["series_id"];
        $img = $series["cover"];
        $poster = (!empty($img) && $img != "https://image.tmdb.org/t/p/w600_and_h900_bestv2") ? $img : "https://i.imgur.com/Mn7aXQD.jpg";
        $medialink = "seriesvideo.php?id=" . $stream_id;
        echo "<div class='grid-item' data-title='" . htmlspecialchars(strtolower($title), ENT_QUOTES, 'UTF-8') . "'>
                <a href='$medialink'><img src='$poster' alt='" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "' loading='lazy'></a>
                <p>" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</p>
              </div>";
    }
    ?>
</div>

<div id="no-results" style="display:none; text-align:center; padding:40px; color:var(--text-muted);">
    <i class="fas fa-search" style="font-size:40px; opacity:0.3; margin-bottom:15px; display:block;"></i>
    <p>No se encontraron series con ese nombre</p>
</div>

<script>
function sortSeries() {
    var order = document.getElementById('order-select').value;
    window.location.href = "?id=<?php echo $id; ?>&order=" + order;
}

function filterSeries() {
    var query = document.getElementById('series-search').value.toLowerCase();
    var items = document.querySelectorAll('#series-grid .grid-item');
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

    document.getElementById('no-results').style.display = (visibleCount === 0 && items.length > 0) ? '' : 'none';
    document.getElementById('series-grid').style.display = (visibleCount === 0 && items.length > 0) ? 'none' : '';

    var countEl = document.getElementById('series-count');
    if (query && items.length > 0) {
        countEl.textContent = visibleCount + ' de ' + items.length + ' series';
    } else {
        countEl.textContent = items.length + ' series';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var total = document.querySelectorAll('#series-grid .grid-item').length;
    document.getElementById('series-count').textContent = total + ' series';
});
</script>

<?php include "footer.php"; ?>
