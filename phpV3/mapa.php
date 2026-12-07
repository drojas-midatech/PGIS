<?php
declare(strict_types=1);
function fallo(string $texto): never {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    exit($texto);
}
function entero($v): bool { return is_int($v) && $v >= 0; }
function porcentaje($v): bool { return $v === null || ((is_float($v) || is_int($v)) && $v >= 0 && $v <= 100); }
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    $clave = $_GET['clave'] ?? '';
    if (!is_string($clave) || !preg_match('/^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/iD', $clave)) fallo('Clave de mapa inválida.');
    $dir = __DIR__.'/temp';
    $ruta = $dir.'/'.strtolower($clave).'.json';
    $enlace = is_link($ruta);
    error_clear_last();
    $f = $enlace ? false : @fopen($ruta, 'rb');
    if ($f === false) {
        $aviso = error_get_last()['message'] ?? '';
        $causa = match (true) {
            $enlace => 'enlace_simbolico',
            str_contains($aviso, 'open_basedir') => 'restriccion_open_basedir',
            str_contains($aviso, 'Permission denied') => 'permiso_denegado',
            !is_dir($dir) => 'directorio_no_visible',
            str_contains($aviso, 'No such file') => 'archivo_no_encontrado',
            default => 'apertura_fallida',
        };
        error_log(sprintf('[CCU mapa] causa=%s script=%s directorio=%s host=%s pid=%d ref=%s',
            $causa, __FILE__, $dir, gethostname(), getmypid(), substr(hash('sha256', strtolower($clave)), 0, 12)));
        http_response_code(410);
        exit('Selección no disponible. Abra el mapa de nuevo desde la matriz.');
    }
    try {
        $info = fstat($f);
        if (!$info || ($info['mode'] & 0170000) !== 0100000 || $info['mtime'] < time() - 600) {
            http_response_code(410);
            exit('La selección ha vencido. Abra el mapa de nuevo desde la matriz.');
        }
        $raw = stream_get_contents($f);
    } finally {
        fclose($f);
    }
    if (is_string($raw) && str_starts_with($raw, "\xEF\xBB\xBF")) $raw = substr($raw, 3);
} elseif ($method === 'POST') {
    $raw = $_POST['resultado'] ?? null;
} else {
    header('Allow: GET, POST'); http_response_code(405); exit;
}
if (!is_string($raw)) fallo('Falta el campo resultado.');
try { $data = json_decode($raw, false, 64, JSON_THROW_ON_ERROR); }
catch (JsonException $e) { fallo('JSON inválido.'); }
if (!is_object($data) || ($data->Version ?? null) !== 3 || ($data->EmpRut ?? null) !== (int)(getenv('MAPA_EMP_RUT') ?: '1')) fallo('Se requiere el resultado V3 de CCU.');
foreach (['RegionId','LocalId','Mes','Anio','TotalLocales','Incumplimiento'] as $k)
    if (!entero($data->$k ?? null)) fallo("Campo inválido: $k.");
foreach (['PlantaL','Frecuencia'] as $k)
    if (!is_int($data->$k ?? null) && !is_string($data->$k ?? null)) fallo("Filtro inválido: $k.");
if ($data->Mes < 1 || $data->Mes > 12 || $data->Incumplimiento > 1 || !is_array($data->Locales ?? null) || count($data->Locales) !== $data->TotalLocales || !property_exists($data,'PorcentajeCumplimiento') || !porcentaje($data->PorcentajeCumplimiento)) fallo('Cabecera V3 incoherente.');
$ids = [];
foreach ($data->Locales as $l) {
    if (!is_object($l)) fallo('Local inválido.');
    foreach (['LocalId','RegionId','ComunaCodId','Cumplidos','Aplicables','TotalIncumplimientos','NoAplica'] as $k)
        if (!entero($l->$k ?? null)) fallo("Campo de local inválido: $k.");
    if (isset($ids[$l->LocalId]) || !is_string($l->LocalNombre ?? null) || !property_exists($l,'Porcentaje') || !porcentaje($l->Porcentaje) || ($l->Aplicables === 0) !== ($l->Porcentaje === null) || $l->Cumplidos > $l->Aplicables || !is_array($l->RequisitosIncumplidos ?? null) || count($l->RequisitosIncumplidos) !== $l->TotalIncumplimientos || ($l->TieneIncumplimiento ?? null) !== ($l->TotalIncumplimientos > 0)) fallo('Ficha de local incoherente.');
    $ids[$l->LocalId] = true;
    foreach ($l->RequisitosIncumplidos as $r) {
        foreach (['Codigo','Descripcion','Frecuencia','Estado'] as $k)
            if (!is_string($r->$k ?? null)) fallo("Requisito inválido: $k.");
    }
}
$config = require __DIR__.'/territorio.php';
?>
<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mapa CCU · Cumplimiento</title><link rel="stylesheet" href="mapa.css">
<main><aside><svg id="map" viewBox="-49 -38 374 1250" aria-label="Regiones y locales de Chile"><g id="limites"></g><g id="puntos"></g></svg><small>Rojo · menor <i></i> Verde · mayor</small></aside><section><header><button id="volver" aria-label="Volver">‹</button><h1 id="titulo"></h1></header><div id="panel"></div></section></main>
<script id="datos" type="application/json"><?= json_encode([$data,$config], JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?></script><script src="regiones.php"></script><script src="mapa.js"></script></html>
