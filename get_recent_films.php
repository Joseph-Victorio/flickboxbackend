<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
include 'db.php';

$sql = "SELECT id, title AS name, status, poster_path 
        FROM films 
        ORDER BY created_at DESC 
        LIMIT 4";

$result = $conn->query($sql);

$films = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $films[] = $row;
    }
}

echo json_encode(["recentFilms" => $films]);
