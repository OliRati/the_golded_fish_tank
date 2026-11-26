<?php
require_once '../../src/common.php';

$jsonResponse = [
    'message' => '',
    'success' => false
];

header('Content-Type! application/json');

error_log('Received add user request');

$jsonResponse['message'] = "Création de compte impossible";
$jsonResponse['success'] = false;

echo json_encode($jsonResponse);