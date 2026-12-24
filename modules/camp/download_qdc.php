<?php
/*
 * GAzie - Download documenti Quaderno di campagna
 * Antonio Germani
 */

require("../../library/include/datlib.inc.php");
$admin_aziend = checkAdmin();

$token = isset($_GET['token']) ? $_GET['token'] : '';
$fileType = isset($_GET['file']) ? $_GET['file'] : '';

if (!preg_match('/^[a-f0-9]{32}$/', $token) ||
    !in_array($fileType, array('csv', 'json', 'pdf'), true)) {
    http_response_code(404);
    exit('Documento non disponibile.');
}

if (!isset($_SESSION['qdc_exports'][$token])) {
    http_response_code(404);
    exit('Esportazione non trovata.');
}

$export = $_SESSION['qdc_exports'][$token];

// Controllo scadenza
if (!isset($export['expires']) || $export['expires'] < time()) {

    foreach (array('csv_path', 'json_path', 'pdf_path') as $key) {
        if (!empty($export[$key]) && is_file($export[$key])) {
            @unlink($export[$key]);
        }
    }

    unset($_SESSION['qdc_exports'][$token]);

    http_response_code(410);
    exit('Esportazione scaduta. Generare nuovamente il quaderno.');
}

// Selezione e verifica del documento
$pathKey = $fileType . '_path';
$nameKey = $fileType . '_name';

// Cartella privata dedicata a questa installazione GAzie
$exportDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) .
             DIRECTORY_SEPARATOR .
             'gazie_qdc_' . substr(sha1(__DIR__), 0, 16);

$realExportDir = realpath($exportDir);

// Percorso atteso: non accettiamo percorsi diversi
$expectedPath = $exportDir . DIRECTORY_SEPARATOR .
                'gazie_qdc_' . $token . '.' . $fileType;

if (
    empty($export[$pathKey]) ||
    $export[$pathKey] !== $expectedPath ||
    empty($export[$nameKey]) ||
    !preg_match(
        '/^quaderno_campagna_[0-9]{8}_[0-9]{8}\.(csv|json|pdf)$/',
        $export[$nameKey]
    ) ||
    substr($export[$nameKey], -strlen('.' . $fileType)) !== '.' . $fileType ||
    $realExportDir === false ||
    !is_file($expectedPath) ||
    is_link($expectedPath) ||
    !is_readable($expectedPath)
) {
    http_response_code(404);
    exit('File non disponibile.');
}

// Verifica che il file reale sia contenuto nella cartella autorizzata
$realPath = realpath($expectedPath);

if ($realPath === false ||
    dirname($realPath) !== $realExportDir) {

    http_response_code(404);
    exit('Percorso del file non autorizzato.');
}

$path = $realPath;
$filename = $export[$nameKey];

// Tipo MIME e modalità di apertura
switch ($fileType) {

    case 'csv':
        $mime = 'text/csv; charset=UTF-8';
        $disposition = 'attachment';
        break;

    case 'json':
        $mime = 'application/json; charset=UTF-8';
        $disposition = 'attachment';
        break;

    case 'pdf':
        $mime = 'application/pdf';
        $disposition = 'inline';
        break;
}

// Invio del documento
header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . $mime);
header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, no-store');

readfile($path);
exit;
?>
