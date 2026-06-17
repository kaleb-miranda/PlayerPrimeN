<?php
include "session.php";
include "config.php";
require_once "includes/functions.php";
include "header.php";

$id = $_GET["id"];

// Obtener info desde Xtream
$channel_api = getXtreamData('get_vod_info', ['vod_id' => $id]);
$channel_api2 = $channel_api["info"];
$channel_api3 = $channel_api["movie_data"];

$title = $channel_api2["name"];
$description = $channel_api2["plot"];
$youtube_trailer = $channel_api2["youtube_trailer"];
$movie_genre = $channel_api2["genre"];
$releasedate = $channel_api2["releasedate"];
$movie_rating = $channel_api2["rating"];
$container_extension = $channel_api3["container_extension"];
$backdrop = $channel_api2["backdrop_path"][0] ?? '';

$img = isset($channel_api2["movie_image"]) && !empty($channel_api2["movie_image"]) 
    ? $channel_api2["movie_image"] 
    : "https://i.imgur.com/Mn7aXQD.jpg";

// Obtener info de TMDb
$tmdb_url = "https://api.themoviedb.org/3/search/movie?api_key=" . TMDB_API_KEY . "&query=" . urlencode($title);
$tmdb_movie_data = getApiData($tmdb_url);
$tmdb_movie_id = $tmdb_movie_data['results'][0]['id'] ?? null;

// Obtener reparto
$cast_list = '';
if ($tmdb_movie_id) {
    $tmdb_cast_url = "https://api.themoviedb.org/3/movie/{$tmdb_movie_id}/credits?api_key=" . TMDB_API_KEY;
    $cast_data = getApiData($tmdb_cast_url);
    $cast = $cast_data['cast'] ?? [];
    foreach (array_slice($cast, 0, 5) as $actor) {
        $actor_img = "https://image.tmdb.org/t/p/w200" . ($actor["profile_path"] ?? '');
        $actor_name = $actor["name"];
        $character = $actor["character"];
        if (empty($actor["profile_path"])) {
            $actor_img = "https://i.imgur.com/placeholder.png";
        }
        $cast_list .= "
            <div style='display: inline-block; text-align: center; margin: 10px;'>
                <img src='{$actor_img}' alt='{$actor_name}' style='width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 2px solid var(--neon-purple);'>
                <div style='color: var(--text-primary); font-size: 13px; margin-top: 5px;'>{$actor_name}</div>
                <div style='color: var(--text-muted); font-size: 11px;'>$character</div>
            </div>
        ";
    }
}
?>

<style>
body::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: url('<?php echo $backdrop; ?>') no-repeat center center fixed;
    background-size: cover;
    z-index: -1;
}
body::after {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, rgba(10, 10, 26, 0.9) 0%, rgba(10, 10, 26, 0.7) 100%);
    z-index: -1;
}
</style>

<div style="display: flex; justify-content: center; align-items: center; min-height: calc(100vh - 100px); padding: 30px;">
    <div style="display: flex; align-items: flex-start; max-width: 1000px; width: 100%; gap: 50px; flex-wrap: wrap;">
        <!-- Poster -->
        <div style="flex: 1; max-width: 300px;">
            <img src="<?php echo $img; ?>" alt="<?php echo $title; ?>" style="width: 100%; border-radius: 16px; box-shadow: 0 10px 40px rgba(168, 85, 247, 0.3); border: 2px solid var(--border-color);">
        </div>
        
        <!-- Detalles -->
        <div style="flex: 2; min-width: 250px;">
            <h1 style="font-size: 42px; font-weight: 800; margin-bottom: 10px; 
                       background: linear-gradient(135deg, #fff 30%, var(--neon-purple-light) 100%);
                       -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">
                <?php echo $title; ?>
            </h1>
            
            <div style="color: var(--text-secondary); font-size: 16px; margin-bottom: 15px;">
                <?php echo $movie_genre; ?> | <?php echo $releasedate; ?>
            </div>
            
            <div style="color: var(--neon-purple-light); font-size: 18px; margin-bottom: 20px;">
                <i class="fas fa-star" style="color: var(--neon-purple);"></i> <?php echo $movie_rating; ?>/10
            </div>
            
            <p style="font-size: 16px; line-height: 1.8; color: var(--text-secondary); margin-bottom: 25px;">
                <?php echo $description; ?>
            </p>
            
            <div style="display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 30px;">
                <a href="video_player.php?id=<?php echo $id; ?>&slug=movie&ext=<?php echo $container_extension; ?>" class="play-button">
                    <i class="fas fa-play"></i> Ver Ahora
                </a>
                <?php if ($youtube_trailer): ?>
                <button onclick="openTrailer()" class="btn-secondary">
                    <i class="fas fa-film"></i> Ver Trailer
                </button>
                <?php endif; ?>
            </div>
            
            <!-- Cast -->
            <?php if ($cast_list): ?>
            <div>
                <h3 style="color: var(--neon-purple-light); font-size: 18px; margin-bottom: 10px;">Reparto Principal</h3>
                <?php echo $cast_list; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Trailer Modal -->
<div id="trailerModal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); justify-content: center; align-items: center;">
    <div style="background: var(--bg-card); border-radius: 20px; padding: 20px; width: 90%; max-width: 800px; border: 1px solid var(--border-color);">
        <span onclick="closeTrailer()" style="float: right; color: white; font-size: 28px; cursor: pointer; font-weight: bold;">&times;</span>
        <iframe width='100%' height='450px' src='https://www.youtube.com/embed/<?php echo $youtube_trailer; ?>' frameborder='0' allow='autoplay; encrypted-media' allowfullscreen style="border-radius: 12px;"></iframe>
    </div>
</div>

<script>
function openTrailer() {
    document.getElementById('trailerModal').style.display = 'flex';
}
function closeTrailer() {
    document.getElementById('trailerModal').style.display = 'none';
}
window.onclick = function(event) {
    const modal = document.getElementById('trailerModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>
</body>
</html>
