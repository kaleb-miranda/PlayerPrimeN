<?php
include "session.php";
include "config.php";
require_once "includes/functions.php";
include "header.php";

$recent_series = getXtreamData('get_series', ['limit' => 10]);

$channel_api = getXtreamData('get_series_categories');
$initial_sections = array_slice($channel_api, 0, 5);
$later_sections = array_slice($channel_api, 5);

$channel_api_series = getXtreamData('get_series');
shuffle($channel_api_series);

$random_series_info = [];
$max_series = 5;
$series_count = 0;

foreach ($channel_api_series as $series) {
    if ($series_count >= $max_series) break;
    $id = $series["series_id"];
    $series_api_info = getXtreamData('get_series_info', ['series_id' => $id]);
    if (isset($series_api_info["info"]["backdrop_path"][0]) && !empty($series_api_info["info"]["backdrop_path"][0])) {
        $random_series_info[] = [
            'title' => $series_api_info["info"]["name"],
            'description' => $series_api_info["info"]["plot"],
            'rating' => $series_api_info["info"]["rating"],
            'background_image' => $series_api_info["info"]["backdrop_path"][0],
            'play_link' => "seriesvideo.php?id=" . $id
        ];
        $series_count++;
    }
}
?>

<!-- Hero Banner Series -->
<div class="featured-movie-container" id="featured-series-container">
    <div class="featured-movie-info">
        <h2 id="series-title">Serie Destacada</h2>
        <p id="series-description">Descripción de la serie.</p>
        <p class="rating" id="series-rating"></p>
        <a id="play-link" class="play-button" href="#"><i class="fas fa-play"></i> Ver ahora</a>
    </div>
</div>

<h2 class="section-title">Series On Demand</h2>

<!-- Búsqueda inline rápida -->
<div style="padding: 0 20px 15px;">
    <div style="position: relative; max-width: 350px;">
        <i class="fas fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 14px;"></i>
        <input type="text" id="page-search" placeholder="Filtrar series en esta página..."
               style="width: 100%; padding: 10px 16px 10px 40px; background: var(--bg-card); color: var(--text-primary);
                      border: 1px solid var(--border-color); border-radius: 25px; outline: none; font-size: 14px;"
               oninput="filterPageItems()">
    </div>
</div>

<!-- Recently Added -->
<div class="category-section">
    <div class="section-header">
        <h3 class="section-subtitle">Agregadas Recientemente</h3>
        <div class="view-all"><a href="series.php?id=recently_added">Ver todas</a></div>
    </div>
    <div class="poster-carousel">
        <?php
        foreach ($recent_series as $series) {
            $title = $series["name"];
            $stream_id = $series["series_id"];
            $poster = !empty($series["cover"]) ? $series["cover"] : "https://i.imgur.com/Mn7aXQD.jpg";
            $medialink = "seriesvideo.php?id=" . $stream_id;
            echo "<div class='poster-item' data-title='" . htmlspecialchars(strtolower($title), ENT_QUOTES, 'UTF-8') . "'>";
            echo "<a href='$medialink'><img src='$poster' alt='" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "' loading='lazy'></a>";
            echo "<p>" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</p>";
            echo "</div>";
        }
        ?>
    </div>
</div>

<!-- Categorías iniciales -->
<?php
foreach ($initial_sections as $value) {
    $category_id = $value["category_id"];
    $category_name = $value["category_name"];

    echo "<div class='category-section'>";
    echo "<div class='section-header'>";
    echo "<h3 class='section-subtitle'>$category_name</h3>";
    echo "<div class='view-all'><a href='series.php?id=$category_id'>Ver todas</a></div>";
    echo "</div>";

    $series_api = getXtreamData('get_series', ['category_id' => $category_id, 'limit' => 16]);

    echo "<div class='poster-carousel'>";
    foreach ($series_api as $series) {
        $title = $series["name"];
        $stream_id = $series["series_id"];
        $poster = !empty($series["cover"]) ? $series["cover"] : "https://i.imgur.com/Mn7aXQD.jpg";
        $medialink = "seriesvideo.php?id=" . $stream_id;
        echo "<div class='poster-item' data-title='" . htmlspecialchars(strtolower($title), ENT_QUOTES, 'UTF-8') . "'>";
        echo "<a href='$medialink'><img src='$poster' alt='" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "' loading='lazy'></a>";
        echo "<p>" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</p>";
        echo "</div>";
    }
    echo "</div>";
    echo "</div>";
}
?>

<div id="lazy-sections"></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>

<script>
    const series = <?php echo json_encode($random_series_info); ?>;
    let seriesIndex = 0;

    function updateFeaturedSeries() {
        if (series.length === 0) return;
        const currentSeries = series[seriesIndex];
        document.getElementById('series-title').innerText = currentSeries.title;
        document.getElementById('series-description').innerText = currentSeries.description || 'Sin descripción';
        document.getElementById('series-rating').innerHTML = '<i class="fas fa-star" style="color: #a855f7;"></i> ' + (currentSeries.rating || 'N/A') + '/10';
        document.getElementById('featured-series-container').style.backgroundImage = `url('${currentSeries.background_image}')`;
        document.getElementById('play-link').href = currentSeries.play_link;
        seriesIndex = (seriesIndex + 1) % series.length;
    }

    setInterval(updateFeaturedSeries, 5000);
    document.addEventListener("DOMContentLoaded", function() {
        updateFeaturedSeries();
    });

    // Lazy load
    document.addEventListener("DOMContentLoaded", function() {
        let laterSections = <?php echo json_encode($later_sections); ?>;
        let lazySectionsContainer = document.getElementById('lazy-sections');
        let currentIndex = 0;

        function loadMoreSections() {
            for (let i = 0; i < 2; i++) {
                if (currentIndex >= laterSections.length) return;
                let section = laterSections[currentIndex];
                let category_id = section.category_id;
                let category_name = section.category_name;

                let sectionHTML = `
                    <div class="category-section">
                        <div class="section-header">
                            <h3 class="section-subtitle">${category_name}</h3>
                            <div class="view-all"><a href="series.php?id=${category_id}">Ver todas</a></div>
                        </div>
                        <div class="poster-carousel" id="carousel_${category_id}"></div>
                    </div>
                `;
                lazySectionsContainer.insertAdjacentHTML('beforeend', sectionHTML);

                fetch('api_proxy.php?action=get_series&category_id=' + category_id + '&limit=16')
                    .then(response => response.json())
                    .then(series_api => {
                        let carousel = document.getElementById('carousel_' + category_id);
                        series_api.forEach(series => {
                            let title = series.name;
                            let stream_id = series.series_id;
                            let poster = series.cover || "https://i.imgur.com/Mn7aXQD.jpg";
                            let medialink = "seriesvideo.php?id=" + stream_id;
                            let seriesHTML = `
                                <div class="poster-item" data-title="${title.toLowerCase().replace(/"/g, '&quot;')}">
                                    <a href="${medialink}"><img src="${poster}" alt="${title.replace(/"/g, '&quot;')}" loading="lazy"></a>
                                    <p>${title}</p>
                                </div>
                            `;
                            carousel.insertAdjacentHTML('beforeend', seriesHTML);
                        });
                    });
                currentIndex++;
            }
        }

        loadMoreSections();

        window.addEventListener('scroll', function() {
            if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 100) {
                loadMoreSections();
            }
        });
    });

    // ===== FILTRO DE BÚSQUEDA INLINE =====
    function filterPageItems() {
        const query = document.getElementById('page-search').value.toLowerCase();
        const items = document.querySelectorAll('.poster-item[data-title]');
        let visibleCount = 0;

        items.forEach(function(item) {
            const title = item.getAttribute('data-title') || '';
            if (title.includes(query)) {
                item.style.display = '';
                visibleCount++;
            } else {
                item.style.display = 'none';
            }
        });

        // Mostrar/ocultar headers de categoría si no tienen items visibles
        document.querySelectorAll('.category-section').forEach(function(section) {
            const visibleItems = section.querySelectorAll('.poster-item:not([style*="display: none"])');
            if (visibleItems.length === 0 && query) {
                section.style.display = 'none';
            } else {
                section.style.display = '';
            }
        });
    }
</script>
</body>
</html>
