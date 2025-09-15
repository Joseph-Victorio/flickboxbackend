<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

header("Content-Type: application/json");
include 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

$list_id = intval($data['list_id'] ?? 0);
$tmdb_id = intval($data['tmdb_id'] ?? 0);

if ($list_id <= 0 || !$tmdb_id) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid data"]);
    exit;
}

$sql = "DELETE FROM movie_list_items WHERE list_id = ? AND tmdb_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $list_id, $tmdb_id);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    http_response_code(500);
    echo json_encode(["error" => $stmt->error]);
}
