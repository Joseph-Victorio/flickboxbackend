<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");
include 'db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $review_id = isset($data['review_id']) ? (int)$data['review_id'] : null;
    $user_id = isset($data['user_id']) ? (int)$data['user_id'] : null;
    $action = isset($data['action']) ? $data['action'] : null; // 'like' atau 'unlike'

    if (!$review_id || !$user_id || !$action) {
        echo json_encode(["error" => "Invalid parameters"]);
        exit;
    }

    $conn->begin_transaction();

    try {
        if ($action === 'like') {
            // Like action
            $stmt = $conn->prepare("INSERT INTO review_likes (review_id, user_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $review_id, $user_id);
            $stmt->execute();
            
            $update = $conn->prepare("UPDATE reviews SET likes = likes + 1 WHERE id = ?");
            $update->bind_param("i", $review_id);
            $update->execute();
        } 
        elseif ($action === 'unlike') {
            // Unlike action
            $stmt = $conn->prepare("DELETE FROM review_likes WHERE review_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $review_id, $user_id);
            $stmt->execute();
            
            $update = $conn->prepare("UPDATE reviews SET likes = GREATEST(0, likes - 1) WHERE id = ?");
            $update->bind_param("i", $review_id);
            $update->execute();
        }

        // Get updated like count
        $result = $conn->query("SELECT likes FROM reviews WHERE id = $review_id");
        $likes = $result->fetch_assoc()['likes'];

        $conn->commit();

        echo json_encode([
            "status" => "success",
            "likes" => $likes,
            "is_liked" => $action === 'like'
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(["error" => $e->getMessage()]);
    }
}
?>