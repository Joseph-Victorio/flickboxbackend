<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type");

include 'db.php'; 

$list_id = isset($_GET['list_id']) ? intval($_GET['list_id']) : 0;

if ($list_id <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid list_id"]);
    exit;
}

$list_sql = "SELECT id, name, description, created_at, updated_at FROM movie_lists WHERE id = ?";
$list_stmt = $conn->prepare($list_sql);
$list_stmt->bind_param("i", $list_id);
$list_stmt->execute();
$list_result = $list_stmt->get_result();
$list = $list_result->fetch_assoc();

if (!$list) {
    http_response_code(404);
    echo json_encode(["error" => "List not found"]);
    exit;
}

$item_sql = "SELECT id, list_id, tmdb_id, title, year, poster, rating 
             FROM movie_list_items 
             WHERE list_id = ? 
             ORDER BY id ASC";
$item_stmt = $conn->prepare($item_sql);
$item_stmt->bind_param("i", $list_id);
$item_stmt->execute();
$item_result = $item_stmt->get_result();

$movies = [];
while ($row = $item_result->fetch_assoc()) {
    $movies[] = $row;
}

$list['films'] = $movies;

echo json_encode($list);
