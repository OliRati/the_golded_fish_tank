<?php
require_once '../../src/common.php';

// Get the raw POST data
$json = file_get_contents('php://input');

// Decode the JSON data into a PHP array
$data = json_decode($json, true);

$jsonResponse = [
    'message' => '',
    'success' => false
];

header('Content-Type: application/json');

// Check if decoding the JSON data failed
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    $jsonResponse['message'] = 'Invalid JSON';
    echo json_encode($jsonResponse);
    exit;
}

// Validate required fields
if (empty($data['name']) || empty($data['email']) || empty($data['phone']) || empty($data['message'])) {
    http_response_code(400);
    $jsonResponse['message'] = 'Missing required fields';
    echo json_encode($jsonResponse);
    exit;
}

// Load existing database
$databaseFile = '../assets/json/contacts.json';
$database = [];

if (file_exists($databaseFile)) {
    $database = json_decode(file_get_contents($databaseFile), true);
}

// Add contact data with timestamp
$contact = [
    'date' => date('d/m/Y'),
    'name' => $data['name'],
    'email' => $data['email'],
    'phone' => $data['phone'],
    'message' => $data['message'],
    'puballowed' => $data['puballowed'] ?? 'false'
];

if (!isset($database['contacts'])) {
    $database['contacts'] = [];
}

$database['contacts'][] = $contact;

// Save back to file
if (file_put_contents($databaseFile, json_encode($database, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
    error_log("Contact form received : Saved from " . $data['name']);
    $jsonResponse['message'] = 'Votre message à bien été transmis.';
    $jsonResponse['success'] = true;
} else {
    error_log("Contact form received : Unable to save from " . $data['name']);
    $jsonResponse['message'] = 'Erreur du serveur. Votre message n\'a pas été transmis.';
    $jsonResponse['success'] = false;
}

// Return json response
echo json_encode($jsonResponse);
