<?php
ob_start();

include __DIR__ . '/vendor/autoload.php';
include __DIR__ . '/libraries/Constants/GlobalFunctions.php';

$url = $_SERVER['REQUEST_URI'];
$path = parse_url($url, PHP_URL_PATH);
$file = __DIR__ . $path;
$extension = pathinfo($url, PATHINFO_EXTENSION);

// disable this if your php settings have automatic session start on
session_start();

if (isset($_SERVER['HTTP_REFERER']) && isset($extension)) {
    set_header($extension);

    $file_path = '/public';
    $file_path .= ($file[0] == '/') ? '/' : '';
    $file_path .= $file;

    if (is_file('/public' . $file)) {
        readfile('/public' . $file);
        exit();
    }

    http_response_code(404);
} else {
    // Whitelist: only allow safe URL characters (alphanumeric, slashes, hyphens, underscores, dots, query strings)
    $decoded_url = urldecode($url);
    if ($decoded_url !== $url || preg_match('/[<>\'";\x00]/', $decoded_url) || !preg_match('#^[a-zA-Z0-9/_\-\.~:?&=%+,@]+$#', $url)) {
        http_response_code(403);
        exit();
    }

    $max_tokens = 100;
    $refill_rate = 1; // rate = tokens per second

    if (!isset($_SESSION['last_request_time'])) {
        $_SESSION['last_request_time'] = time();
        $_SESSION['remaining_tokens'] = $max_tokens;
    }

    $tokens_to_add = (time() - $_SESSION['last_request_time']) * $refill_rate;
    $_SESSION['remaining_tokens'] = min($_SESSION['remaining_tokens'] + $tokens_to_add, $max_tokens);
    $_SESSION['last_request_time'] = time();

    if ($_SESSION['remaining_tokens'] < 1) {
        http_response_code(429);
        exit('Too Many Requests');
    }

    $_SESSION['remaining_tokens']--;
}

require __DIR__ . '/app/index.php';
ob_end_flush();


function set_header(string $extension)
{
    if (!isset($extension)) {
        header('Content-Type: text/html');
        return;
    }

    switch ($extension) {
        case 'css':
            header('Content-Type: text/css');
            break;
        case 'js':
            header('Content-Type: application/javascript');
            break;
        case 'jpg':
        case 'jpeg':
            header('Content-Type: image/jpeg');
            break;
        case 'png':
            header('Content-Type: image/png');
            break;
        case 'svg':
            header('Content-Type: image/svg+xml');
            break;
        case 'gif':
            header('Content-Type: image/gif');
            break;
        case 'ico':
            header('Content-Type: image/x-icon');
            break;
        default:
            header('Content-Type: text/html');
            break;
    }
}
