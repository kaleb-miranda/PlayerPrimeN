<?php
include "session.php";
include "header.php";
?>

<style>
    .oops-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: calc(100vh - 100px);
        padding: 20px;
    }
    .oops-content {
        text-align: center;
        max-width: 600px;
    }
    .oops-content h1 {
        font-size: 120px;
        font-weight: 900;
        background: linear-gradient(135deg, #7c3aed, #a855f7, #c084fc);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 10px;
        animation: neonPulse 3s ease-in-out infinite;
    }
    .oops-content h2 {
        color: var(--neon-purple-light);
        font-size: 28px;
        margin-bottom: 20px;
    }
    .oops-content p {
        color: var(--text-secondary);
        font-size: 16px;
        margin-bottom: 30px;
        line-height: 1.6;
    }
    .oops-content .error-icon {
        font-size: 80px;
        color: var(--neon-purple);
        margin-bottom: 20px;
        display: block;
        opacity: 0.6;
    }
</style>

<div class="oops-container">
    <div class="oops-content">
        <i class="fas fa-exclamation-triangle error-icon"></i>
        <h1>Oops!</h1>
        <h2>Error: No Valid License</h2>
        <p>Lo sentimos, ha ocurrido un error. Tu licencia no es válida o ha expirado. Por favor, contacta al administrador.</p>
        <a href="homex.php" class="play-button">
            <i class="fas fa-home"></i> Volver al Inicio
        </a>
    </div>
</div>
</body>
</html>
