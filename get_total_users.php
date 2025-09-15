<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

include 'db.php'; 

$query = "SELECT COUNT(*) as totalUsers FROM users"; 
$result = $conn->query($query);

if ($result) {
    $row = $result->fetch_assoc();
    echo json_encode([
        "totalUsers" => (int)$row['totalUsers']
    ]);
} else {
    echo json_encode([
        "error" => "Failed to fetch total users"
    ]);
}
$conn->close();
