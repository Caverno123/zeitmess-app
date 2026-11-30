<?php
// Nimmt ein Video an – vom iPhone-Kurzbefehl (PUT mit der Datei als Inhalt)
// oder als Formular-Upload (POST, Feld "video").
// Aufruf: upload.php?schluessel=…&name=IMG_1234.MOV&geraet=Hendriks iPhone
if (!is_file(__DIR__ . '/config.php')) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode(['ok' => false, 'fehler' => 'config.php fehlt – bitte aus config.beispiel.php anlegen.'], JSON_UNESCAPED_UNICODE);
    exit;
}
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

function antwort(int $code, array $daten): void {
    http_response_code($code);
    echo json_encode($daten, JSON_UNESCAPED_UNICODE);
    exit;
}

if (SCHLUESSEL === 'HIER-EIGENEN-SCHLUESSEL-EINTRAGEN') antwort(500, ['ok' => false, 'fehler' => 'Bitte in config.php einen Team-Schlüssel eintragen.']);
if (!hash_equals(SCHLUESSEL, (string)($_GET['schluessel'] ?? ''))) antwort(403, ['ok' => false, 'fehler' => 'Falscher Team-Schlüssel.']);

$ordner = __DIR__ . '/videos';
if (!is_dir($ordner) && !mkdir($ordner, 0755, true)) antwort(500, ['ok' => false, 'fehler' => 'Ordner videos fehlt.']);

$original = (string)($_GET['name'] ?? ($_FILES['video']['name'] ?? 'video.mov'));
$endung = strtolower(pathinfo($original, PATHINFO_EXTENSION));
if (!in_array($endung, ['mov', 'mp4', 'm4v'], true)) $endung = 'mov';
$original = substr(preg_replace('/[^A-Za-z0-9_.-]/', '_', $original), 0, 80);
$geraet = substr(trim(preg_replace('/[^\p{L}\p{N} _.\'-]/u', '', (string)($_GET['geraet'] ?? ''))), 0, 40);

// Datei entgegennehmen (gestreamt, damit auch große Videos gehen)
$tmp = tempnam($ordner, 'up_');
if (!empty($_FILES['video']['tmp_name']) && is_uploaded_file($_FILES['video']['tmp_name'])) {
    move_uploaded_file($_FILES['video']['tmp_name'], $tmp);
} else {
    $ein = fopen('php://input', 'rb');
    $aus = fopen($tmp, 'wb');
    stream_copy_to_stream($ein, $aus);
    fclose($ein);
    fclose($aus);
}
clearstatcache();
$groesse = filesize($tmp);
if ($groesse < 10000) {
    unlink($tmp);
    antwort(400, ['ok' => false, 'fehler' => 'Keine Videodaten angekommen (Upload-Grenze des Servers?).']);
}

// Schon vorhanden? (gleicher Name und gleiche Größe) – dann nicht doppelt speichern
foreach (glob($ordner . '/*.json') as $metaDatei) {
    $m = json_decode((string)file_get_contents($metaDatei), true);
    if ($m && $m['original'] === $original && $m['groesse'] === $groesse) {
        unlink($tmp);
        antwort(200, ['ok' => true, 'doppelt' => true, 'id' => $m['id']]);
    }
}

$id = date('Y-m-d_H-i-s') . '_' . bin2hex(random_bytes(4));
$ziel = $ordner . '/' . $id . '.' . $endung;
rename($tmp, $ziel);
chmod($ziel, 0644);
file_put_contents($ordner . '/' . $id . '.json', json_encode([
    'id' => $id,
    'datei' => $id . '.' . $endung,
    'original' => $original,
    'geraet' => $geraet,
    'groesse' => $groesse,
    'zeit' => time(),
], JSON_UNESCAPED_UNICODE));

antwort(200, ['ok' => true, 'id' => $id, 'groesse' => $groesse]);
