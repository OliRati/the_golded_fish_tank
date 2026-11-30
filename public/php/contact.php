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

// Validate required fields
if (
    empty($data['name'])
    || empty($data['email'])
    || empty($data['phone'])
    || empty($data['message'])
    || empty($data['puballowed'])
) {
    http_response_code(400);
    $jsonResponse['message'] = 'Missing JSON required fields';
    echo json_encode($jsonResponse);
    exit;
}

if (
    !is_string($data['name'])
    || !is_string($data['email'])
    || !is_string($data['phone'])
    || !is_string($data['message'])
    || !is_string($data['puballowed'])
) {
    http_response_code(400);
    $jsonResponse['message'] = 'Bad JSON required fields type';
    echo json_encode($jsonResponse);
    exit;
}

if (!in_array($data['puballowed'], [ 'true', 'false' ])) {
    http_response_code(400);
    $jsonResponse['message'] = 'Bad JSON required field value';
    echo json_encode($jsonResponse);
    exit;
}

// Cleanup user transmitted datas
$name = trim(strip_tags($data['name']));
$email = trim(strip_tags($data['email']));
$phone = trim(strip_tags($data['phone']));
$message = trim(strip_tags($data['message']));
$puballowed = $data['puballowed'];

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

if (strlen($message) < 20 || strlen($message) > 512) {
    http_response_code(400);
    $jsonResponse['message'] = 'Votre message doit faire entre 20 et 512 caractères.';
    echo json_encode($jsonResponse);
    exit;
}

// Add contact data with timestamp
$contact = [
    'name' => $name,
    'email' => $email,
    'phone' => $phone,
    'message' => $message,
    'puballowed' => $puballowed
];

$pdo = getDBConnection();
if (!addContactForm($pdo, $contact)) {
    error_log("Error: Failed to add contact form for " . $data['name']);
    $jsonResponse['message'] = 'Erreur du serveur. Votre message n\'a pas été transmis.';
    echo json_encode($jsonResponse);
    exit;
}

error_log("Contact form received : Saved for " . $data['name']);
$jsonResponse['message'] = 'Votre message à bien été transmis.';
$jsonResponse['success'] = true;

// Return json response
echo json_encode($jsonResponse);
