<?php
declare(strict_types=1);

// Same-origin bridge to the Python model service so browsers that cannot reach
// its loopback port (hosted previews, remote servers) can still verify packages.
header('Cache-Control: no-store');

$modelBase = rtrim(getenv('PHARMAVERIFY_MODEL_URL') ?: 'http://127.0.0.1:8001', '/');
$route = $_GET['route'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function modelRespond(int $status, array $payload): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

$allowed = ['health' => 'GET', 'predict' => 'POST'];
if (!isset($allowed[$route]) || $allowed[$route] !== $method) {
    modelRespond(404, ['ok' => false, 'detail' => 'Unknown model route.']);
}

$curl = curl_init("{$modelBase}/{$route}");
$options = [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT => 120,
];

if ($route === 'predict') {
    $upload = $_FILES['file'] ?? null;
    if (!$upload || $upload['error'] !== UPLOAD_ERR_OK) {
        modelRespond(400, ['detail' => 'The uploaded image is missing or too large.']);
    }
    $options[CURLOPT_POST] = true;
    $options[CURLOPT_POSTFIELDS] = [
        'file' => new CURLFile($upload['tmp_name'], $upload['type'] ?: 'application/octet-stream', $upload['name']),
    ];
}

curl_setopt_array($curl, $options);
$body = curl_exec($curl);
$status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
$failed = $body === false;
curl_close($curl);

if ($failed) {
    modelRespond(503, ['ok' => false, 'detail' => 'The model service is not running.']);
}

http_response_code($status);
header('Content-Type: application/json; charset=utf-8');
echo $body;
