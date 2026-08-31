<?php
/**
 * Standard JSON response helpers.
 * Keeps every API endpoint returning data in the same shape,
 * so the frontend JS can handle responses consistently.
 */

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *"); // adjust for production
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function send_success($data = [], $message = "Success") {
    echo json_encode([
        "success" => true,
        "message" => $message,
        "data" => $data
    ]);
    exit;
}

function send_error($message = "Something went wrong", $code = 400) {
    http_response_code($code);
    echo json_encode([
        "success" => false,
        "error" => $message
    ]);
    exit;
}

/**
 * Reads JSON body sent from frontend fetch() calls (POST/PUT requests)
 */
function get_json_input() {
    $data = json_decode(file_get_contents("php://input"), true);
    return $data ?? [];
}

/**
 * Oracle's OCI8 driver returns column names in UPPERCASE by default
 * (e.g. FARMER_ID, NAME) while our frontend expects lowercase keys
 * (farmer_id, name) to match the MongoDB side. This normalizes any
 * row fetched from Oracle before sending it to the frontend.
 */
function lower_keys($row) {
    return array_change_key_case($row, CASE_LOWER);
}
