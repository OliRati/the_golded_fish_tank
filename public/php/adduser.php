<?php
require_once '../../src/common.php';

$jsonResponse = [
    'message' => '',
    'success' => false
];

header('Content-Type: application/json');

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
    http_response_code(400);
    $jsonResponse['message'] = 'Invalid JSON sent';
    echo json_encode($jsonResponse);
    exit;
}

if (!isset($data['email']) || !isset($data['name']) || !isset($data['password'])) {
    http_response_code(400);
    $jsonResponse['message'] = 'Missing JSON required fields';
    echo json_encode($jsonResponse);
    exit;
}

if (!is_string($data['email']) || !is_string($data['name']) || !isset($data['password'])) {
    http_response_code(400);
    $jsonResponse['message'] = 'Bad JSON required fields type';
    echo json_encode($jsonResponse);
    exit;
}

$email = trim(strip_tags($data['email']));
$name = trim(strip_tags($data['name']));
$password = trim(strip_tags($data['password']));

$newUser = [
    'email' => $email,
    'name' => $name,
    'password' => $password
];

$pdo = getDBConnection();
if (!addUser($pdo, $newUser)) {
    error_log("Error: Failed to add new user " . $data['name']);
    $jsonResponse['message'] = 'Erreur du serveur. Votre compte n\'a pas été créé.';
    echo json_encode($jsonResponse);
    exit;
}

error_log('Success: Added new user ' . $data['name']);

$jsonResponse['message'] = "Votre compte a été créé.";
$jsonResponse['success'] = true;
echo json_encode($jsonResponse);
