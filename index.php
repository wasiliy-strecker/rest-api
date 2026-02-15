<?php
/**
 * Name: Wasiliy Strecker Rest API experimental
 * Description: Experimental REST API playground by Wasiliy Strecker
 * Main API Entry Point
 * Location: /var/www/html/index.php
 */

// Ganz oben im Skript aufrufen
checkApiAccess();

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Handle Preflight Requests (CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

$requestUri = $_SERVER['REQUEST_URI'];
$method = $_SERVER['REQUEST_METHOD'];

// Parse the path (e.g., /v1/status)
$path = trim(parse_url($requestUri, PHP_URL_PATH), '/');
$pathParts = explode('/', $path);

$apiVersion = $pathParts[0] ?? '';
$endpoint = $pathParts[1] ?? '';

/**
 * Helper: Camel Case naming for function
 * Extracts data from JSON body or $_POST
 */
function getRequestData() {
    $contentType = $_SERVER["CONTENT_TYPE"] ?? '';

    if (stripos($contentType, 'application/json') !== false) {
        $json = file_get_contents('php://input');
        return json_decode($json, true) ?? [];
    }

    return $_POST;
}

function checkApiAccess() {
    $validKey = 'mein_geheimer_schluessel_123'; // Dein definierter Key
    $headers = getallheaders();

    // Prüfen, ob der Header 'X-API-Key' existiert und korrekt ist
    if (!isset($headers['X-API-Key']) || $headers['X-API-Key'] !== $validKey) {
        http_response_code(401); // Unauthorized
        echo json_encode(['error' => 'Unauthorized: Invalid or missing API Key']);
        exit;
    }
}

// Global response structure
$response = [
    'api_version' => $apiVersion,
    'status_code' => 200,
    'request_id' => 'req_' . uniqid() // Underscore in ID
];

// Simple Router
if ($apiVersion === 'v1') {
    switch ($endpoint) {
        case 'status':
            $data = getRequestData();
            $response['message'] = 'API is online';
            $response['received_method'] = $method;
            if (!empty($data)) {
                $response['payload'] = $data;
            }
            break;

        default:
            http_response_code(404);
            $response['status_code'] = 404;
            $response['error'] = 'Endpoint not found';
            break;
    }
} else {
    http_response_code(400);
    $response['status_code'] = 400;
    $response['error'] = 'Invalid API version';
}

echo json_encode($response, JSON_PRETTY_PRINT);