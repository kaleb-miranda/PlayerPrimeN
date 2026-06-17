<?php
include "session.php";
include "header.php";
include "config.php";

function fetchAndProcessContent($target_url) {
    $content = @file_get_contents($target_url);
    if (!$content) return "<p style='color: var(--text-muted);'>No se pudieron cargar los datos de deportes.</p>";

    $text_replacements = array(
        "../" => "https://www.thesportsdb.com/",
        "/images/icons/flags/" => "https://www.thesportsdb.com/images/icons/flags/",
        "/images/icons/calendar.png" => "https://www.thesportsdb.com/images/icons/calendar.png",
        "/images/icons/time.png" => "https://www.thesportsdb.com/images/icons/time.png"
    );
    $content = str_replace(array_keys($text_replacements), array_values($text_replacements), $content);
    $content = preg_replace('/(<img[^>]+)(>)/i', '$1 style="border-radius: 10px; max-width: 70%;"$2', $content);
    
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML($content);
    libxml_use_internal_errors(false);
    
    $xpath = new DOMXPath($dom);
    $linkElements = $xpath->query('//a');
    foreach ($linkElements as $linkElement) { $linkElement->removeAttribute('href'); }
    
    $tdElements = $xpath->query('//td');
    foreach ($tdElements as $tdElement) {
        $tdElement->setAttribute('style', 'text-align: left; vertical-align: top; width: 20%; color: var(--text-primary); padding: 10px;');
    }
    
    return $dom;
}

$dom1 = fetchAndProcessContent("https://www.thesportsdb.com/browse_tv");
$xpath1 = new DOMXPath($dom1);
$table1 = $xpath1->query('//table')->item(0);

$output = "";
if ($table1) {
    $output .= '<div class="sports-table">' . $dom1->saveXML($table1) . '</div>';
} else {
    $output .= "<p style='color: var(--text-muted);'>No se encontraron eventos deportivos.</p>";
}

$dom2 = fetchAndProcessContent("https://www.thesportsdb.com/");
$xpath2 = new DOMXPath($dom2);
$table2 = $xpath2->query('//table')->item(4);

if ($table2) {
    $output .= '<div class="sports-table" style="margin-top: 30px;">' . $dom2->saveXML($table2) . '</div>';
}
?>

<style>
    .sports-container { padding: 20px; }
    .sports-table { background: var(--bg-card); border-radius: 16px; padding: 20px; border: 1px solid var(--border-color); overflow-x: auto; }
    .sports-table table { width: 100%; border-collapse: collapse; }
    .sports-table td { padding: 12px !important; border-bottom: 1px solid var(--border-color); }
    .sports-table tr:hover td { background: var(--bg-sidebar-hover); }
    .sports-table img { border-radius: 8px; }
</style>

<h1 class="section-title"><i class="fas fa-futbol" style="color: var(--neon-purple);"></i> Deportes y Horarios</h1>

<div class="sports-container">
    <?php echo $output; ?>
</div>
</body>
</html>
