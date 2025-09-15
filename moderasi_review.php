<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_log("PHP error occurred");

header('Content-Type: application/json');
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {

    
    $sql = "SELECT reviews.id, reviews.user_id, reviews.api_movie_id, reviews.movie_title,
                   reviews.rating, reviews.review_text, reviews.poster, reviews.likes,
                   reviews.status, reviews.created_at,
                   users.username
            FROM reviews
            JOIN users ON reviews.user_id = users.id
            ORDER BY reviews.created_at DESC";

    $result = $conn->query($sql);
    $reviews = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $reviews[] = $row;
        }
        echo json_encode(["success" => true, "data" => $reviews]);
    } else {
        echo json_encode(["success" => false, "error" => $conn->error]);
    }
}

if ($method === 'POST') {

    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['id']) || !isset($data['status'])) {
        echo json_encode(["success" => false, "error" => "Missing required fields"]);
        exit;
    }

    $id = intval($data['id']);
    $status = $conn->real_escape_string($data['status']);

    $update = "UPDATE reviews SET status='$status' WHERE id=$id";

    if ($conn->query($update)) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "error" => $conn->error]);
    }
}

if ($method === 'DELETE') {

    parse_str(file_get_contents("php://input"), $data);

    if (!isset($data['id'])) {
        echo json_encode(["success" => false, "error" => "Missing review ID"]);
        exit;
    }

    $id = intval($data['id']);
    $delete = "DELETE FROM reviews WHERE id=$id";

    if ($conn->query($delete)) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "error" => $conn->error]);
    }
}

$conn->close();
