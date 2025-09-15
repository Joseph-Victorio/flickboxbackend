<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

include 'db.php';

$user_id = null;

$input = json_decode(file_get_contents("php://input"), true);
if (isset($input['user_id'])) {
    $user_id = intval($input['user_id']);
}

if (!$user_id && isset($_GET['user_id'])) {
    $user_id = intval($_GET['user_id']);
}

if (!$user_id) {
    echo json_encode(["error" => "User ID not provided"]);
    exit;
}

$sql = "
    SELECT r.*
    FROM reviews r
    JOIN review_likes rl ON r.id = rl.review_id
    WHERE rl.user_id = ?
    ORDER BY rl.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$favorites = [];
while ($row = $result->fetch_assoc()) {
    $favorites[] = $row;
}

echo json_encode($favorites);

$stmt->close();
$conn->close();