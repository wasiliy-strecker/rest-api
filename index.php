<?php

declare(strict_types=1);

/**
 * Dependency-free REST API playground.
 *
 * Required environment variable:
 *   API_KEY=replace-with-a-local-development-key
 *
 * Optional environment variable:
 *   CORS_ALLOW_ORIGIN=http://localhost:3000
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: ' . (getenv('CORS_ALLOW_ORIGIN') ?: 'http://localhost:3000'));
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');
header('Vary: Origin');

$requestId = 'req_' . bin2hex(random_bytes(8));
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

authenticateRequest($requestId);

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = trim((string) parse_url($requestUri, PHP_URL_PATH), '/');
$pathParts = $path === '' ? [] : explode('/', $path);
$apiVersion = $pathParts[0] ?? '';
$endpoint = $pathParts[1] ?? '';

if ($apiVersion !== 'v1') {
    sendJson([
        'api_version' => $apiVersion,
        'status_code' => 400,
        'request_id' => $requestId,
        'error' => 'Invalid API version',
    ], 400);
}

if ($endpoint !== 'status' || count($pathParts) !== 2) {
    sendJson([
        'api_version' => $apiVersion,
        'status_code' => 404,
        'request_id' => $requestId,
        'error' => 'Endpoint not found',
    ], 404);
}

if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST, OPTIONS');
    sendJson([
        'api_version' => $apiVersion,
        'status_code' => 405,
        'request_id' => $requestId,
        'error' => 'Method not allowed',
    ], 405);
}

$data = readRequestData($requestId);
$response = [
    'api_version' => $apiVersion,
    'status_code' => 200,
    'request_id' => $requestId,
    'message' => 'API is online',
    'received_method' => $method,
];

if ($data !== []) {
    $response['payload'] = $data;
}

sendJson($response, 200);

function authenticateRequest(string $requestId): void
{
    $expectedKey = getenv('API_KEY');

    if ($expectedKey === false || $expectedKey === '') {
        sendJson([
            'status_code' => 500,
            'request_id' => $requestId,
            'error' => 'Server API key is not configured',
        ], 500);
    }

    $providedKey = $_SERVER['HTTP_X_API_KEY'] ?? '';

    if ($providedKey === '' || !hash_equals($expectedKey, $providedKey)) {
        sendJson([
            'status_code' => 401,
            'request_id' => $requestId,
            'error' => 'Invalid or missing API key',
        ], 401);
    }
}

/**
 * @return array<string, mixed>
 */
function readRequestData(string $requestId): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') === false) {
        return $_POST;
    }

    $body = file_get_contents('php://input');

    if ($body === false || trim($body) === '') {
        return [];
    }

    try {
        $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        sendJson([
            'status_code' => 400,
            'request_id' => $requestId,
            'error' => 'Request body contains invalid JSON',
        ], 400);
    }

    if (!is_array($data)) {
        sendJson([
            'status_code' => 400,
            'request_id' => $requestId,
            'error' => 'JSON request body must be an object or array',
        ], 400);
    }

    return $data;
}

/**
 * @param array<string, mixed> $payload
 */
function sendJson(array $payload, int $statusCode): never
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit;
}
