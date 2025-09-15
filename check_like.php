<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
include 'db.php';

$review_id = isset($_GET['review_id']) ? (int)$_GET['review_id'] : null;
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;

if ($review_id && $user_id) {
    $stmt = $conn->prepare("SELECT id FROM review_likes WHERE review_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $review_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo json_encode([
        "isLiked" => $result->num_rows > 0
    ]);
}
?>