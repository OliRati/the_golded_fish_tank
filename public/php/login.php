<?php
require_once '../../src/common.php';

// Init the JSON response
header('Content-Type: application/json');

$jsonResponse = [
    'message' => '',
    'success' => false
];

// Get the raw POST data
$json = file_get_contents('php://input');
if ($json === false) {
    http_response_code(400);
    $jsonResponse['message'] = 'Missing required datas';
    echo json_encode($jsonResponse);
    exit;
}

// Decode the JSON data into a PHP array
$data = json_decode($json, true);
if ($data === false) {
    http_response_code(400);
    $jsonResponse['message'] = 'Invalid JSON sent';
    echo json_encode($jsonResponse);
    exit;
}

// Check if decoding the JSON data failed
if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
    error_log('Failed to decode JSON data: ' . json_last_error_msg());
    http_response_code(400);
    $jsonResponse['message'] = "Invalid JSON sent";
    echo json_encode($jsonResponse);
    exit;
}

// Validate required fields
if (empty($data['username']) || empty($data['password'])) {
    http_response_code(400);
    $jsonResponse['message'] = 'Missing JSON required fields';
    echo json_encode($jsonResponse);
    exit;
}

if (!is_string($data['username']) || !is_string($data['password'])) {
    http_response_code(400);
    $jsonResponse['message'] = 'Bad JSON required fields';
    echo json_encode($jsonResponse);
    exit;
}

// Cleanup user transmitted datas
$username = trim(strip_tags($data['username']));
$password = $data['password'];

$pdo = getDBConnection();
if (!checkPassword($pdo, $username, $password)) {
    $jsonResponse['message'] = 'Accès refusé.';
    echo json_encode($jsonResponse);
    exit;
}

$jsonResponse['message'] = 'Vous êtes connectés';
$jsonResponse['success'] = true;
echo json_encode($jsonResponse);
