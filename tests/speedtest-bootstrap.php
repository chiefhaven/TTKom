<?php

// Offline regression: including a standalone plugin endpoint must be inert.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$_SERVER['SCRIPT_FILENAME'] = __FILE__;
$endpoint = dirname(__DIR__) . '/system/plugin/speedtest_backend.php';
$initialCompression = ini_get('zlib.output_compression');
$initialHeaders = headers_list();

foreach (['empty', 'download', 'ip'] as $requestAction) {
    $_GET['action'] = $requestAction;
    $action = 'application-route';
    ob_start();
    echo 'Application output must survive.';
    $level = ob_get_level();
    include $endpoint;
    if (ob_get_level() !== $level || $action !== 'application-route'
        || ini_get('zlib.output_compression') !== $initialCompression
        || headers_list() !== $initialHeaders) {
        fwrite(STDERR, "FAIL: endpoint changed bootstrap state\n");
        exit(1);
    }
    if (ob_get_clean() !== 'Application output must survive.') {
        fwrite(STDERR, "FAIL: endpoint changed application output\n");
        exit(1);
    }
}

echo "PASS: speed test endpoint does not interrupt application bootstrap\n";