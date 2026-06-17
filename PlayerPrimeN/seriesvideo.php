<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

include "session.php";
include "config.php";
include "header.php";
require_once "includes/functions.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$selected_season = isset($_GET['season']) ? (int)$_GET['season'] : null;
if (!$id) { die("No se proporcionó ID de la serie."); }

$series_data = getXtreamData('get_series_info', ['series_id' => $id]);

if (!isset($series_data['info'])) { die("No se pudo obtener información de la serie."); }

$series_info = $series_data['info'];
$title = $series_info['name'];
$description = $series_info['plot'];
$backdrop = isset($series_info['backdrop_path'][0]) ? $series_info['backdrop_path'][0] : "https://i.imgur.com/5rF4SnC.jpg";
$poster = isset($series_info['cover']) ? $series_info['cover'] : "https://i.imgur.com/Mn7aXQD.jpg";

// TMDb search for trailer and cast
$tmdb_url = "https://api.themoviedb.org/3/search/tv?api_key=" . TMDB_API_KEY . "&query=" . urlencode($title);
$tmdb_data = getApiData($tmdb_url);
$tmdb_id = $tmdb_data['results'][0]['id'] ?? null;

$youtube_trailer = '';
if ($tmdb_id) {
    $tmdb_trailer_url = "https://api.themoviedb.org/3/tv/{$tmdb_id}/videos?api_key=" . TMDB_API_KEY . "";
    $tmdb_trailer_data = getApiData($tmdb_trailer_url);
    foreach ($tmdb_trailer_data['results'] as $video) {
        if ($video['site'] === 'YouTube' && $video['type'] === 'Trailer') {
            $youtube_trailer = $video['key'];
            break;
        }
    }
}

// Cast
$cast_list = '';
if ($tmdb_id) {
    $tmdb_cast_url = "https://api.themoviedb.org/3/tv/{$tmdb_id}/credits?api_key=" . TMDB_API_KEY . "";
    $tmdb_cast_data = getApiData($tmdb_cast_url);
    $cast = $tmdb_cast_data['cast'] ?? [];
    foreach (array_slice($cast, 0, 5) as $actor) {
        $actor_img = "https://image.tmdb.org/t/p/w200" . ($actor['profile_path'] ?? '');
        $actor_name = $actor['name'];
        $character = $actor['character'];
        if (empty($actor['profile_path'])) { $actor_img = "https://i.imgur.com/placeholder.png"; }
        $cast_list .= "
            <div style='display: inline-block; text-align: center; margin: 10px;'>
                <img src='{$actor_img}' alt='{$actor_name}' style='width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 2px solid var(--neon-purple);'>
                <div style='color: var(--text-primary); font-size: 13px; margin-top: 5px;'>{$actor_name}</div>
                <div style='color: var(--text-muted); font-size: 11px;'>$character</div>
            </div>
        ";
    }
}

// Temporadas y episodios
$seasons = isset($series_data['episodes']) ? $series_data['episodes'] : [];
if ($selected_season === null && !empty($seasons)) {
    reset($seasons);
    $selected_season = key($seasons);
}
$episodes = isset($seasons[$selected_season]) ? $seasons[$selected_season] : [];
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
            <img src="<?php echo $poster; ?>" alt="<?php echo $title; ?>" style="width: 100%; border-radius: 16px; box-shadow: 0 10px 40px rgba(168, 85, 247, 0.3); border: 2px solid var(--border-color);">
        </div>
        
        <!-- Details -->
        <div style="flex: 2; min-width: 250px;">
            <h1 style="font-size: 42px; font-weight: 800; margin-bottom: 10px;
                       background: linear-gradient(135deg, #fff 30%, var(--neon-purple-light) 100%);
                       -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">
                <?php echo $title; ?>
            </h1>
            
            <p style="font-size: 16px; line-height: 1.8; color: var(--text-secondary); margin-bottom: 25px;">
                <?php echo $description; ?>
            </p>
            
            <!-- Season Buttons -->
            <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 20px;">
                <?php foreach ($seasons as $season_number => $season_episodes): ?>
                    <a href="?id=<?php echo $id; ?>&season=<?php echo $season_number; ?>" 
                       style="padding: 8px 18px; border-radius: 20px; text-decoration: none; font-size: 14px; font-weight: 600;
                              <?php echo ($season_number == $selected_season) 
                                  ? 'background: var(--gradient-btn); color: white; box-shadow: 0 4px 15px rgba(168,85,247,0.3);' 
                                  : 'background: rgba(168,85,247,0.1); color: var(--neon-purple-light); border: 1px solid var(--border-color);'; ?>">
                        T<?php echo $season_number; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <!-- Action Buttons -->
            <div style="display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 30px;">
                <button onclick="openEpisodes()" class="play-button">
                    <i class="fas fa-list"></i> Episodios
                </button>
                <?php if ($youtube_trailer): ?>
                <button onclick="openTrailer()" class="btn-secondary">
                    <i class="fas fa-film"></i> Trailer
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

<!-- Episodes Modal -->
<div id="episodesModal" style="display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); justify-content: center; align-items: center;">
    <div style="background: var(--bg-card); border-radius: 20px; padding: 25px; width: 90%; max-width: 900px; max-height: 85vh; overflow-y: auto; border: 1px solid var(--border-color);">
        <span onclick="closeEpisodes()" style="float: right; color: white; font-size: 28px; cursor: pointer; font-weight: bold;">&times;</span>
        <h3 style="color: var(--neon-purple-light); margin-bottom: 20px;">Episodios - Temporada <?php echo $selected_season; ?></h3>
        <div style="display: flex; overflow-x: auto; gap: 15px; padding: 10px 0;">
            <?php foreach ($episodes as $episode): 
                $playUrl = "video_player.php?id={$episode['id']}&slug=series&ext={$episode['container_extension']}&series_id={$id}";
                $ep_poster = $episode['info']['movie_image'] ?? "https://i.imgur.com/Mn7aXQD.jpg";
                $ep_title = $episode['title'] ?? 'Sin título';
            ?>
            <a href="<?php echo $playUrl; ?>" style="flex: 0 0 200px; text-decoration: none;">
                <div style="background: var(--bg-card-hover); border-radius: 12px; overflow: hidden; transition: all 0.3s ease; border: 1px solid transparent;">
                    <img src="<?php echo $ep_poster; ?>" alt="<?php echo $ep_title; ?>" style="width: 100%; height: 150px; object-fit: cover;">
                    <div style="padding: 10px; text-align: center; color: var(--text-secondary); font-size: 13px;"><?php echo $ep_title; ?></div>
                </div>
            </a>
            <?php endforeach; ?>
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
function openEpisodes() { document.getElementById('episodesModal').style.display = 'flex'; }
function closeEpisodes() { document.getElementById('episodesModal').style.display = 'none'; }
function openTrailer() { document.getElementById('trailerModal').style.display = 'flex'; }
function closeTrailer() { document.getElementById('trailerModal').style.display = 'none'; }
window.onclick = function(event) {
    if (event.target == document.getElementById('episodesModal')) document.getElementById('episodesModal').style.display = 'none';
    if (event.target == document.getElementById('trailerModal')) document.getElementById('trailerModal').style.display = 'none';
}
</script>
</body>
</html>
