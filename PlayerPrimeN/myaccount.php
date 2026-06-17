<?php
include "session.php";
include "header.php";
include "config.php";

$panel_api = getXtreamData('', []); // Obtiene info de la cuenta
// La acción vacía devuelve los datos de user_info
$api_url = $get_dns . "/player_api.php?username=" . urlencode($username) . "&password=" . urlencode($password);
$data = getApiData($api_url);
$channel_api2 = $data["user_info"] ?? [];
$exp = $channel_api2["exp_date"];
$acc_active = $channel_api2["status"];
$acc_user = $channel_api2["username"];

if ($exp == NULL) {
    $expire = "ILIMITADO";
} else {
    $expire = gmdate("d/m/Y", $exp);
}
?>

<h1 class="section-title">Mi Cuenta</h1>

<div style="display: flex; justify-content: center; padding: 40px 20px;">
    <div style="background: var(--bg-card); border-radius: 20px; padding: 40px; 
                border: 1px solid var(--border-color); box-shadow: var(--shadow-card); 
                max-width: 500px; width: 100%; text-align: center;">
        
        <div style="width: 100px; height: 100px; border-radius: 50%; 
                    background: var(--gradient-btn); margin: 0 auto 25px;
                    display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-user" style="font-size: 40px; color: white;"></i>
        </div>
        
        <h2 style="color: var(--neon-purple-light); font-size: 28px; margin-bottom: 30px;"><?php echo $acc_user; ?></h2>
        
        <div style="text-align: left;">
            <div style="display: flex; justify-content: space-between; padding: 15px 0; 
                        border-bottom: 1px solid var(--border-color);">
                <span style="color: var(--text-muted);">ID de Cuenta</span>
                <span style="color: var(--text-primary); font-weight: 600;"><?php echo $acc_user; ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 15px 0; 
                        border-bottom: 1px solid var(--border-color);">
                <span style="color: var(--text-muted);">Fecha de Expiración</span>
                <span style="color: var(--neon-purple-light); font-weight: 600;"><?php echo $expire; ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 15px 0;">
                <span style="color: var(--text-muted);">Estado</span>
                <span style="color: <?php echo ($acc_active === 'Active') ? '#4ade80' : '#f87171'; ?>; font-weight: 600;">
                    <?php echo ($acc_active === 'Active') ? '✓ Activo' : '✗ Inactivo'; ?>
                </span>
            </div>
        </div>
    </div>
</div>
</body>
</html>
