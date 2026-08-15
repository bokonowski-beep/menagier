<?php
/* ============================================================
   RAND — Serwis Menedżer : wspólny ranking (backend)
   Wgraj ten plik do TEGO SAMEGO katalogu co serwis-menedzer.html
   (np. public_html/gra/). Nic nie trzeba konfigurować.
   Wyniki zapisują się w pliku wyniki.json obok tego skryptu.
   ============================================================ */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$FILE = __DIR__ . '/wyniki.json';
$MAX_KEEP = 200;   // ile wpisów trzymamy na serwerze
$RETURN   = 20;    // ile odsyłamy do gry (tabela pokazuje top 12)

function load_scores($file) {
    if (!file_exists($file)) return array();
    $raw = @file_get_contents($file);
    if ($raw === false || $raw === '') return array();
    $data = json_decode($raw, true);
    return is_array($data) ? $data : array();
}

function save_scores($file, $data) {
    @file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function clean_name($name) {
    $name = trim((string)$name);
    $name = preg_replace('/[<>"\\\\\/\r\n\t]/', '', $name);   // bez znaczników i łamań linii
    if (function_exists('mb_substr')) $name = mb_substr($name, 0, 34, 'UTF-8');
    else $name = substr($name, 0, 34);
    if ($name === '') $name = 'Anonim z RAND';
    return $name;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) $in = array();

    $name  = clean_name(isset($in['name'])  ? $in['name']  : '');
    $score = isset($in['score']) ? (int)$in['score'] : 0;
    if ($score < 0) $score = 0;
    if ($score > 100000) $score = 100000; // zabezpieczenie przed absurdami

    $data = load_scores($FILE);

    $found = false;
    foreach ($data as $k => $e) {
        if (isset($e['name']) && $e['name'] === $name) {
            if ($score > (int)$e['score']) {
                $data[$k]['score'] = $score;
                $data[$k]['ts']    = time();
            }
            $found = true;
            break;
        }
    }
    if (!$found) {
        $data[] = array('name' => $name, 'score' => $score, 'ts' => time());
    }

    usort($data, function ($a, $b) { return $b['score'] - $a['score']; });
    if (count($data) > $MAX_KEEP) $data = array_slice($data, 0, $MAX_KEEP);

    save_scores($FILE, $data);

    echo json_encode(array('ok' => true, 'scores' => array_slice($data, 0, $RETURN)), JSON_UNESCAPED_UNICODE);
    exit;
}

/* GET — zwróć aktualną tabelę */
$data = load_scores($FILE);
usort($data, function ($a, $b) { return $b['score'] - $a['score']; });
echo json_encode(array('ok' => true, 'scores' => array_slice($data, 0, $RETURN)), JSON_UNESCAPED_UNICODE);
