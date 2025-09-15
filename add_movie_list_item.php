<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");


if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
include 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

$list_id = intval($data['list_id'] ?? 0);
$tmdb_id = intval($data['tmdb_id'] ?? 0);
$title = $data['title'] ?? '';
$year = $data['year'] ?? '';
$poster = $data['poster'] ?? '';
$rating = floatval($data['rating'] ?? 0);

if ($list_id <= 0 || !$tmdb_id || !$title) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid data"]);
    exit;
}

$sql = "INSERT INTO movie_list_items (list_id, tmdb_id, title, year, poster, rating) VALUES (?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iisssd", $list_id, $tmdb_id, $title, $year, $poster, $rating);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "id" => $stmt->insert_id]);
} else {
    http_response_code(500);
    echo json_encode(["error" => $stmt->error]);
}
