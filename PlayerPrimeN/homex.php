<?php
include "session.php";
include "config.php";
require_once "includes/functions.php";
include "header.php";

// Obtener categorías de películas
$movie_categories = getApiDataWithCache(
    $get_dns . "/player_api.php?username=" . urlencode($username) . "&password=" . urlencode($password) . "&action=get_vod_categories",
    'movie_categories_cache'
);

// Función para buscar enlaces de categorías por palabras clave
function getCategoryLink($categories, $keywords) {
    foreach ($categories as $category) {
        $category_name = strtolower($category["category_name"]);
        foreach ($keywords as $keyword) {
            if (strpos($category_name, $keyword) !== false) {
                return "movies.php?id=" . $category["category_id"];
            }
        }
    }
    return "#";
}

// Configuración de los enlaces de categorías por palabras clave en español e inglés
$links = [
    'max' => getCategoryLink($movie_categories, ['hbo', 'max']),
    'disney' => getCategoryLink($movie_categories, ['disney']),
    'netflix' => getCategoryLink($movie_categories, ['netflix']),
    'amazon' => getCategoryLink($movie_categories, ['amazon', 'prime']),
    'marvel' => getCategoryLink($movie_categories, ['marvel']),
    'xmas' => getCategoryLink($movie_categories, ['navidad', 'xmas']),
    'halloween' => getCategoryLink($movie_categories, ['terror', 'horror'])
];

// Obtener películas
$channel_api = getApiDataWithCache(
    $get_dns . "/player_api.php?username=" . urlencode($username) . "&password=" . urlencode($password) . "&action=get_vod_streams",
    'vod_streams_cache'
);
shuffle($channel_api);

// Preparar datos para las películas destacadas
$random_movies_info = [];
$max_movies = 5;
$movie_count = 0;

foreach ($channel_api as $movie) {
    if ($movie_count >= $max_movies) break;

    $id = $movie["stream_id"];
    $channel_api_info = getApiDataWithCache(
        $get_dns . "/player_api.php?username=" . urlencode($username) . "&password=" . urlencode($password) . "&action=get_vod_info&vod_id=" . intval($id),
        'vod_info_cache_' . $id,
        3600
    );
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

// Obtener series
$channel_api1 = getApiDataWithCache(
    $get_dns . "/player_api.php?username=" . urlencode($username) . "&password=" . urlencode($password) . "&action=get_series",
    'series_cache'
);
shuffle($channel_api1);
?>

<!-- Hero Banner -->
<div class="featured-movie-container" id="featured-movie-container">
    <div class="featured-movie-info">
        <h2 id="movie-title">Cargando...</h2>
        <p id="movie-description"></p>
        <p class="rating" id="movie-rating"></p>
        <a id="play-link" class="play-button" href="#">
            <i class="fas fa-play"></i> Ver ahora
        </a>
    </div>
</div>

<!-- Botones de categorías debajo de películas destacadas -->
<h2 class="section-title">Categorías</h2>
<div class="banner-buttons">
    <a href="<?php echo $links['max']; ?>"><img src="img/max.webp" alt="HBO Max"></a>
    <a href="<?php echo $links['disney']; ?>"><img src="img/disney.webp" alt="Disney"></a>
    <a href="<?php echo $links['netflix']; ?>"><img src="img/netflix.webp" alt="Netflix"></a>
    <a href="<?php echo $links['amazon']; ?>"><img src="img/prime.webp" alt="Amazon"></a>
    <a href="<?php echo $links['marvel']; ?>"><img src="img/marvel.webp" alt="Marvel"></a>
    <a href="<?php echo $links['xmas']; ?>"><img src="img/xmas.webp" alt="Navidad"></a>
    <a href="<?php echo $links['halloween']; ?>"><img src="img/halloween.webp" alt="Halloween"></a>
</div>

<h2 class="section-title">Series</h2>
<div class="grid-container">
    <?php
    $i = 0;
    foreach ($channel_api1 as $value) {
        if ($i < 16) {
            $title = $value["name"];
            $series_id = $value["series_id"];
            $medialink = "seriesvideo.php?id=" . $series_id;
            $poster = $value["cover"] ?? "https://i.imgur.com/Mn7aXQD.jpg";
            echo "<div class='grid-item'>
                    <a href='$medialink'><img src='$poster' alt='$title' loading='lazy'></a>
                    <p>$title</p>
                  </div>";
            $i++;
        }
    }
    ?>
</div>

<h2 class="section-title">Películas</h2>
<div class="grid-container">
    <?php
    $i = 0;
    foreach ($channel_api as $value) {
        if ($i < 16) {
            $title = $value["name"];
            $stream_id = $value["stream_id"];
            $medialink = "Movie_description.php?id=" . $stream_id;
            $poster = $value["stream_icon"] ?? "https://i.imgur.com/Mn7aXQD.jpg";
            echo "<div class='grid-item'>
                    <a href='$medialink'><img src='$poster' alt='$title' loading='lazy'></a>
                    <p>$title</p>
                  </div>";
            $i++;
        }
    }
    ?>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const movies = <?php echo json_encode($random_movies_info); ?>;
        if (movies.length === 0) return;
        
        let movieIndex = 0;

        function updateFeaturedMovie() {
            const movie = movies[movieIndex];
            document.getElementById('movie-title').innerText = movie.title;
            document.getElementById('movie-description').innerText = movie.description || 'Sin descripción disponible';
            document.getElementById('movie-rating').innerHTML = '<i class="fas fa-star" style="color: #a855f7;"></i> ' + (movie.rating || 'N/A') + '/10';
            document.getElementById('featured-movie-container').style.backgroundImage = `url('${movie.background_image}')`;
            document.getElementById('play-link').href = movie.play_link;

            movieIndex = (movieIndex + 1) % movies.length;
        }

        setInterval(updateFeaturedMovie, 5000);
        updateFeaturedMovie();
    });
</script>

<?php include "footer.php"; ?>
