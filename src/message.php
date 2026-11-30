<?php
if (!isset($message_type)) {
    error_log("Fatal error: Trying to send message without a message_type");
    die;
}

if (!in_array($message_type, [ 'forum', 'review'])) {
    error_log("Fatal error: Trying to send message with a bad message_type");
    die;
}

// Init the JSON response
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

if (!isset($data['message']) || !is_string($data['message'])) {
    http_response_code(400);
    $jsonResponse['message'] = 'Missing required field';
    echo json_encode($jsonResponse);
    exit;
}

// Clean up message string
$message = trim(strip_tags($data['message']));

// Validate required fields
if (empty($message)) {
    http_response_code(400);
    $jsonResponse['message'] = 'Missing required field content';
    echo json_encode($jsonResponse);
    exit;
}

if (strlen($message) < 50) {
    http_response_code(400);
    $jsonResponse['message'] = 'Message fields too short (min 50)';
    echo json_encode($jsonResponse);
    exit;
}

if (strlen($message) > 512) {
    http_response_code(400);
    $jsonResponse['message'] = 'Message fields too long (max 512)';
    echo json_encode($jsonResponse);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    error_log("Trying to send message without user_id defined !!!");
    $jsonResponse['message'] = 'Authentification requise';
    echo json_encode($jsonResponse);
    exit;
}

$id_user = $_SESSION['user_id'];
$pdo = getDBConnection();

$result = false;

if ($message_type == 'forum') {
    $result = addForumMessage($pdo, $id_user, $message);
} else {
    $result = addReviewMessage($pdo, $id_user, $message);
}


if (!$result) {
    $jsonResponse['message'] = 'Erreur du serveur. Votre message n\'a pas été transmis.';
    echo json_encode($jsonResponse);
    exit;
}

$jsonResponse['message'] = 'Votre message à bien été transmis.';
$jsonResponse['success'] = true;

// Return JSON response
echo json_encode($jsonResponse);
