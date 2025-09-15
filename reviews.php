<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set("log_errors", 1);
ini_set("error_log", __DIR__ . "/php_error.log");

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$method = $_SERVER['REQUEST_METHOD'];


if ($method === 'GET') {

    $sql = "
        SELECT 
            r.*,
            u.username as reviewer,
            (SELECT ROUND(AVG(r2.rating),1) 
             FROM reviews r2 
             WHERE r2.api_movie_id = r.api_movie_id) as avg_rating,
            (SELECT COUNT(*) 
             FROM reviews r3 
             WHERE r3.api_movie_id = r.api_movie_id) as total_reviews
        FROM reviews r
        JOIN users u ON r.user_id = u.id
        ORDER BY r.created_at DESC
    ";

    $result = $conn->query($sql);

    if (!$result) {
        echo json_encode([]);
        echo json_encode(["error" => $conn->error]);
        exit;
    }

    $reviews = [];
    while ($row = $result->fetch_assoc()) {
        $reviews[] = [
            'id' => $row['id'],
            'user_id' => $row['user_id'],
            'api_movie_id' => $row['api_movie_id'],
            'movie_title' => $row['movie_title'],
            'rating' => $row['rating'],
            'review_text' => $row['review_text'],
            'poster' => $row['poster'],
            'likes' => $row['likes'],
            'created_at' => $row['created_at'],
            'reviewer' => $row['reviewer'],
            'status' => $row['status'],
            'avg_rating'    => (float)$row['avg_rating'],
            'total_reviews' => (int)$row['total_reviews']
        ];
    }
    echo json_encode($reviews);
} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    $user_id     = isset($data['user_id']) ? (int)$data['user_id'] : null;
    $api_movie_id = isset($data['api_movie_id']) ? (int)$data['api_movie_id'] : null;
    $movie_title = $data['movie_title'] ?? '';
    $rating      = isset($data['rating']) ? (int)$data['rating'] : 0;
    $review_text = $data['review_text'] ?? '';
    $poster      = $data['poster'] ?? '';
    $likes       = isset($data['likes']) ? (int)$data['likes'] : 0;
    $status      = 'approved';

    $check = $conn->prepare("SELECT id FROM reviews WHERE user_id = ? AND api_movie_id = ?");
    $check->bind_param("ii", $user_id, $api_movie_id);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        echo json_encode(["error" => "Kamu sudah pernah mereview film ini"]);
        $check->close();
        exit;
    }
    $check->close();

    $stmt = $conn->prepare("
        INSERT INTO reviews 
        (user_id, api_movie_id, movie_title, rating, review_text, poster, likes, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "iisissis",
        $user_id,
        $api_movie_id,
        $movie_title,
        $rating,
        $review_text,
        $poster,
        $likes,
        $status
    );

    if ($stmt->execute()) {
        echo json_encode(["message" => "Review added successfully"]);
    } else {
        echo json_encode([
            "error" => $stmt->error,
            "errno" => $stmt->errno,
            "error_list" => $stmt->error_list
        ]);
        error_log("MySQL Insert Error: " . $stmt->error);
    }
} elseif ($method === 'PUT') {

    $data = json_decode(file_get_contents("php://input"), true);
    $id = isset($data['id']) ? (int)$data['id'] : null;

    $movie_title = $data['movie_title'] ?? '';
    $rating      = isset($data['rating']) ? (int)$data['rating'] : 0;
    $review_text = $data['review_text'] ?? '';
    $poster      = $data['poster'] ?? '';

    $stmt = $conn->prepare("
        UPDATE reviews 
        SET movie_title = ?, rating = ?, review_text = ?, poster = ?
        WHERE id = ?
    ");
    // s = string, i = int
    $stmt->bind_param("sissi", $movie_title, $rating, $review_text, $poster, $id);

    if ($stmt->execute()) {
        echo json_encode(["message" => "Review updated successfully"]);
    } else {
        echo json_encode(["error" => $stmt->error]);
    }
} elseif ($method === 'DELETE') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
    if (!$id) {
        echo json_encode(["error" => "No ID provided"]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM reviews WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode(["message" => "Review deleted successfully"]);
    } else {
        echo json_encode(["error" => $stmt->error]);
    }
}

$conn->close();
