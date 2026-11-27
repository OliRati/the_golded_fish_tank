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
if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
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
$databaseFile = '../../data/contacts.json';
$database = [];

if (file_exists($databaseFile)) {
    $database = json_decode(file_get_contents($databaseFile), true);
}

// Cleanup user transmitted datas
$name = trim(strip_tags($data['name']));
$email = trim(strip_tags($data['email']));
$phone = trim(strip_tags($data['phone']));
$message = trim(strip_tags($data['message']));
$puballowed = $data['puballowed'] ?? 'false';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    $jsonResponse['message'] = 'Veuillez saisir une adresse email valide.';
    echo json_encode($jsonResponse);
    exit;
}

$phoneDigits = preg_replace('/[^0-9]/', '', $phone);

if (substr($phoneDigits, 0, 4) === '0033') {
    $phoneDigits = '0' . substr($phoneDigits, 4);
} elseif (substr($phoneDigits, 0, 2) === '33' && strlen($phoneDigits) === 11) {
    $phoneDigits = '0' . substr($phoneDigits, 2);
}

$phoneIsValid = preg_match('/^0[1-9][0-9]{8}$/', $phoneDigits) === 1
    && preg_match('/^[0-9\s().+-]+$/', $phone) === 1;

if (!$phoneIsValid) {
    http_response_code(400);
    $jsonResponse['message'] = 'Veuillez saisir un numéro de téléphone valide.';
    echo json_encode($jsonResponse);
    exit;
}


// Add contact data with timestamp
$contact = [
    'date' => date('d/m/Y'),
    'name' => $name,
    'email' => $email,
    'phone' => $phone,
    'message' => $message,
    'puballowed' => $puballowed 
];

if (!isset($database['contacts'])) {
    $database['contacts'] = [];
}

$database['contacts'][] = $contact;

// Save back to file
if (!file_put_contents($databaseFile, json_encode($database, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
    error_log("Contact form received : Unable to save for " . $data['name']);
    $jsonResponse['message'] = 'Erreur du serveur. Votre message n\'a pas été transmis.';
    echo json_encode($jsonResponse);
    exit;
}

error_log("Contact form received : Saved for " . $data['name']);
$jsonResponse['message'] = 'Votre message à bien été transmis.';
$jsonResponse['success'] = true;

// Return json response
echo json_encode($jsonResponse);
