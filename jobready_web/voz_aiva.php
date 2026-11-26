<?php
ini_set('display_errors', '0');
error_reporting(0);

$texto = trim($_GET['texto'] ?? '');
if ($texto === '') {
    http_response_code(400);
    exit();
}

// Recorte seguro sin depender de extensiones externas de PHP
if (strlen($texto) > 250) {
    $texto = substr($texto, 0, 250);
}

function descargarAudioTTS($url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36');
    curl_setopt($ch, CURLOPT_REFERER, 'https://translate.google.com.mx/');

    $audio = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($audio !== false && $httpCode === 200 && strlen($audio) > 100) {
        return $audio;
    }
    return false;
}

$q = urlencode($texto);

// 1. Voz femenina latinoamericana natural (español Latinoamérica / México)
$audio = descargarAudioTTS("https://translate.google.com.mx/translate_tts?ie=UTF-8&client=tw-ob&tl=es&q={$q}");

// 2. Servidor alternativo en español latinoamericano
if ($audio === false) {
    $audio = descargarAudioTTS("https://translate.googleapis.com/translate_tts?ie=UTF-8&client=gtx&tl=es-US&q={$q}");
}

if ($audio !== false) {
    header('Content-Type: audio/mpeg');
    header('Content-Length: ' . strlen($audio));
    header('Cache-Control: no-cache, no-store, must-revalidate');
    echo $audio;
} else {
    http_response_code(502);
}
?>