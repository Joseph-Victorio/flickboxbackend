<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$sql = "SELECT COUNT(*) AS totalReviews FROM reviews";
$result = $conn->query($sql);

if ($result && $row = $result->fetch_assoc()) {
    echo json_encode(["totalReviews" => (int)$row['totalReviews']]);
} else {
    echo json_encode(["totalReviews" => 0, "error" => $conn->error]);
}

$conn->close();
