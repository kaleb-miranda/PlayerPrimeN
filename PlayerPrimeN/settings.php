<?php
include "session.php";
include "header.php";
include "config.php";

if (isset($_COOKIE["settings_array"])) {
    $SettingArray = json_decode($_COOKIE["settings_array"], true);
    $stream_type = $SettingArray["stream_type"];
} else {
    $stream_type = "m3u8";
}
?>

<h1 class="section-title">Ajustes</h1>

<div style="display: flex; justify-content: center; padding: 30px 20px;">
    <div style="background: var(--bg-card); border-radius: 20px; padding: 40px; 
                border: 1px solid var(--border-color); box-shadow: var(--shadow-card); 
                max-width: 500px; width: 100%;">
        
        <h3 class="section-subtitle" style="margin: 0 0 30px;">
            <i class="fas fa-play-circle" style="margin-right: 10px; color: var(--neon-purple);"></i> 
            Formato de Stream
        </h3>

        <form action="setting/save.php" method="POST">
            <?php echo csrfField(); ?>
            <div style="display: flex; flex-direction: column; gap: 20px; margin-bottom: 30px;">
                <label style="display: flex; align-items: center; gap: 15px; padding: 15px 20px;
                            background: var(--bg-sidebar-hover); border-radius: 12px; cursor: pointer;
                            border: 2px solid <?php echo ($stream_type == "ts") ? 'var(--neon-purple)' : 'transparent'; ?>;
                            transition: all 0.3s ease;">
                    <input type="radio" name="stream_format" value="ts" <?php echo ($stream_type == "ts") ? 'checked' : ''; ?>
                           style="appearance: none; width: 20px; height: 20px; border: 2px solid var(--neon-purple);
                                  border-radius: 50%; position: relative; cursor: pointer;">
                    <div>
                        <div style="color: var(--text-primary); font-weight: 600; font-size: 16px;">MPEG (TS)</div>
                        <div style="color: var(--text-muted); font-size: 13px;">Formato de transmisión MPEG Transport Stream</div>
                    </div>
                </label>

                <label style="display: flex; align-items: center; gap: 15px; padding: 15px 20px;
                            background: var(--bg-sidebar-hover); border-radius: 12px; cursor: pointer;
                            border: 2px solid <?php echo ($stream_type == "m3u8") ? 'var(--neon-purple)' : 'transparent'; ?>;
                            transition: all 0.3s ease;">
                    <input type="radio" name="stream_format" value="m3u8" <?php echo ($stream_type == "m3u8") ? 'checked' : ''; ?>
                           style="appearance: none; width: 20px; height: 20px; border: 2px solid var(--neon-purple);
                                  border-radius: 50%; position: relative; cursor: pointer;">
                    <div>
                        <div style="color: var(--text-primary); font-weight: 600; font-size: 16px;">HLS (m3u8)</div>
                        <div style="color: var(--text-muted); font-size: 13px;">Formato HTTP Live Streaming (Recomendado)</div>
                    </div>
                </label>
            </div>

            <button type="submit" name="submit" class="btn-primary" style="width: 100%; justify-content: center;">
                <i class="fas fa-save"></i> Guardar Cambios
            </button>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('input[name="stream_format"]').forEach(radio => {
    radio.addEventListener('change', function() {
        document.querySelectorAll('label').forEach(label => {
            label.style.borderColor = 'transparent';
        });
        if (this.checked) {
            this.closest('label').style.borderColor = 'var(--neon-purple)';
        }
    });
});
</script>
</body>
</html>
