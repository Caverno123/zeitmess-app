<?php
// Liefert der App die Liste der hochgeladenen Videos (neueste zuerst)
// und löscht dabei Videos, die älter als AUFBEWAHRUNG_TAGE sind.
if (!is_file(__DIR__ . '/config.php')) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode(['ok' => false, 'fehler' => 'config.php fehlt – bitte aus config.beispiel.php anlegen.'], JSON_UNESCAPED_UNICODE);
    exit;
}
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!hash_equals(SCHLUESSEL, (string)($_GET['schluessel'] ?? '')) || SCHLUESSEL === 'HIER-EIGENEN-SCHLUESSEL-EINTRAGEN') {
    echo json_encode(['ok' => false, 'fehler' => 'Bitte Team-Schlüssel eingeben.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$ordner = __DIR__ . '/videos';
$grenze = time() - AUFBEWAHRUNG_TAGE * 86400;
$liste = [];
foreach (glob($ordner . '/*.json') ?: [] as $metaDatei) {
    $m = json_decode((string)file_get_contents($metaDatei), true);
    if (!$m) continue;
    if ($m['zeit'] < $grenze) {
        @unlink($ordner . '/' . $m['datei']);
        @unlink($metaDatei);
        continue;
    }
    $m['url'] = 'videos/' . rawurlencode($m['datei']);
    $liste[] = $m;
}
usort($liste, fn($a, $b) => $b['zeit'] <=> $a['zeit']);
echo json_encode(['ok' => true, 'videos' => $liste], JSON_UNESCAPED_UNICODE);
