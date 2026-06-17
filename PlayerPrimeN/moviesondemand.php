<?php
include "session.php";
include "config.php";
require_once "includes/functions.php";
include "header.php";

// Obtener categorías
$channel_api = getXtreamData('get_vod_categories');
$initial_sections = array_slice($channel_api, 0, 5);
$later_sections = array_slice($channel_api, 5);

// Obtener películas
$channel_api_movies = getXtreamData('get_vod_streams');
shuffle($channel_api_movies);

$random_movies_info = [];
$max_movies = 5;
$movie_count = 0;

foreach ($channel_api_movies as $movie) {
    if ($movie_count >= $max_movies) break;
    $id = $movie["stream_id"];
    $channel_api_info = getXtreamData('get_vod_info', ['vod_id' => $id]);
    $channel_api_info2 = $channel_api_info["info"];
    if (isset($channel_api_info2["backdrop_path"][0]) && !empty($channel_api_info2["backdrop_path"][0])) {
        $random_movies_info[] = [
            'title' => $channel_api_info2["name"],
            'description' => $channel_api_info2["plot"],
            'rating' => $channel_api_info2["rating"],
            'background_image' => $channel_api_info2["backdrop_path"][0],
            'play_link' => "Movie_description.php?id=" . $id
        ];
        $movie_count++;
    }
}
?>

<!-- Hero Banner -->
<div class="featured-movie-container" id="featured-movie-container">
    <div class="featured-movie-info">
        <h2 id="movie-title">Película Destacada</h2>
        <p id="movie-description">Descripción de la película.</p>
        <a id="play-link" class="play-button" href="#"><i class="fas fa-play"></i> Ver Ahora</a>
    </div>
</div>

<h2 class="section-title">Películas</h2>

<!-- Búsqueda inline rápida -->
<div style="padding: 0 20px 15px;">
    <div style="position: relative; max-width: 350px;">
        <i class="fas fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 14px;"></i>
        <input type="text" id="page-search" placeholder="Filtrar películas en esta página..."
               style="width: 100%; padding: 10px 16px 10px 40px; background: var(--bg-card); color: var(--text-primary);
                      border: 1px solid var(--border-color); border-radius: 25px; outline: none; font-size: 14px;"
               oninput="filterPageItems()">
    </div>
</div>

<?php
foreach ($initial_sections as $value) {
    $category_id = $value["category_id"];
    $category_name = $value["category_name"];

    echo "<div class='category-section'>";
    echo "<div class='section-header'>";
    echo "<h3 class='section-subtitle'>$category_name</h3>";
    echo "<div class='view-all'><a href='movies.php?id=$category_id'>Ver todas</a></div>";
    echo "</div>";

    $movies_api = getXtreamData('get_vod_streams', ['category_id' => $category_id, 'limit' => 16]);

    echo "<div class='poster-carousel'>";
    foreach ($movies_api as $movie) {
        $title = $movie["name"];
        $stream_id = $movie["stream_id"];
        $poster = $movie["stream_icon"] ?: "https://i.imgur.com/Mn7aXQD.jpg";
        $medialink = "Movie_description.php?id=" . $stream_id;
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
    const movies = <?php echo json_encode($random_movies_info); ?>;
    let movieIndex = 0;

    function updateFeaturedMovie() {
        if (movies.length === 0) return;
        const movie = movies[movieIndex];
        document.getElementById('movie-title').innerText = movie.title;
        document.getElementById('movie-description').innerText = movie.description || 'Sin descripción';
        document.getElementById('featured-movie-container').style.backgroundImage = `url('${movie.background_image}')`;
        document.getElementById('play-link').href = movie.play_link;
        movieIndex = (movieIndex + 1) % movies.length;
    }

    setInterval(updateFeaturedMovie, 5000);
    document.addEventListener("DOMContentLoaded", function() {
        updateFeaturedMovie();
    });

    // Lazy load sections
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
                            <div class="view-all"><a href="movies.php?id=${category_id}">Ver todas</a></div>
                        </div>
                        <div class="poster-carousel" id="carousel_${category_id}"></div>
                    </div>
                `;
                lazySectionsContainer.insertAdjacentHTML('beforeend', sectionHTML);

                fetch('api_proxy.php?action=get_vod_streams&category_id=' + category_id + '&limit=16')
                    .then(response => response.json())
                    .then(movies_api => {
                        let carousel = document.getElementById('carousel_' + category_id);
                        movies_api.forEach(movie => {
                            let title = movie.name;
                            let stream_id = movie.stream_id;
                            let poster = movie.stream_icon || "https://i.imgur.com/Mn7aXQD.jpg";
                            let medialink = "Movie_description.php?id=" + stream_id;
                            let movieHTML = `
                                <div class="poster-item" data-title="${title.toLowerCase().replace(/"/g, '&quot;')}">
                                    <a href="${medialink}"><img src="${poster}" alt="${title.replace(/"/g, '&quot;')}" loading="lazy"></a>
                                    <p>${title}</p>
                                </div>
                            `;
                            carousel.insertAdjacentHTML('beforeend', movieHTML);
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
