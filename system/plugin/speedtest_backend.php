<?php

// init.php automatically includes all top-level plugin PHP files. This is an
// HTTP endpoint, not a registration plugin: never run it during app bootstrap.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== realpath(__FILE__)) {
    return;
}

// Standalone, bounded test traffic: no application bootstrap, database or
// session lock, which would serialize the concurrent measurement streams.
ini_set('zlib.output_compression', '0');
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Cache-Control: no-store, no-cache, must-revalidate, no-transform');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$action = $_GET['action'] ?? 'empty';
if ($action === 'empty') {
    // POST bodies are deliberately discarded; nothing is stored.
    header('Content-Type: text/plain');
    header('Content-Length: 0');
    exit;
}

if ($action === 'ip') {
    header('Content-Type: text/plain');
    // Do not trust caller-supplied proxy headers.
    echo $_SERVER['REMOTE_ADDR'] ?? '';
    exit;
}

if ($action === 'download') {
    // ckSize is in MiB. Cap each response to avoid unbounded resource use.
    $requested = filter_input(INPUT_GET, 'ckSize', FILTER_VALIDATE_INT);
    $size = max(1, min(32, $requested === false || $requested === null ? 16 : $requested));
    $chunk = random_bytes(1048576);
    header('Content-Type: application/octet-stream');
    header('Content-Encoding: identity');
    header('Content-Length: ' . ($size * strlen($chunk)));
    for ($i = 0; $i < $size && !connection_aborted(); $i++) {
        echo $chunk;
        flush();
    }
    exit;
}

http_response_code(400);
header('Content-Type: text/plain');
echo 'Unknown speed test action';