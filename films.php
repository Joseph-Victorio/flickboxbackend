<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');
error_reporting(E_ALL);


include 'db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $result = $conn->query("SELECT * FROM films ORDER BY id DESC");
    $films = [];

    while ($row = $result->fetch_assoc()) {
        $row['genre_ids'] = !empty($row['genre_ids'])
            ? json_decode($row['genre_ids'], true)
            : [];
        $films[] = $row;
    }

    echo json_encode($films);
    exit;
} elseif ($method === 'POST') {

    $data = json_decode(file_get_contents("php://input"), true);
    $title = $conn->real_escape_string($data['title']);
    $release_date = $conn->real_escape_string($data['release_date']);
    $overview = $conn->real_escape_string($data['overview']);
    $poster_path = $conn->real_escape_string($data['poster_path']);
    $trailer_url = $conn->real_escape_string($data['trailer_url']);
    $genres = json_encode($data['genre_ids'], JSON_UNESCAPED_UNICODE);
    $status = 'pending';

    $conn->query("INSERT INTO films (title, release_date, overview, poster_path,trailer_url, genre_ids, status)
                  VALUES ('$title', '$release_date','$overview', '$poster_path','$trailer_url', '$genres', '$status')");

    echo json_encode(["status" => "success", "id" => $conn->insert_id]);
} elseif ($method === 'PUT') {

    $data = json_decode(file_get_contents("php://input"), true);

    if (isset($data['id']) && isset($data['status'])) {
        $id = intval($data['id']);
        $status = $conn->real_escape_string($data['status']);

        $sql = "UPDATE films SET status = '$status' WHERE id = $id";
        if ($conn->query($sql) === TRUE) {
            echo json_encode(["success" => true, "message" => "Status updated"]);
        } else {
            echo json_encode(["success" => false, "message" => "Database error: " . $conn->error]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "Missing parameters"]);
    }
    exit;

    $id = intval($data['id']);
    $title = $conn->real_escape_string($data['title']);
    $release_date = $conn->real_escape_string($data['release_date']);
    $overview = $conn->real_escape_string($data['overview']);
    $poster_path = $conn->real_escape_string($data['poster_path']);
    $trailer_url = $conn->real_escape_string($data['trailer_url']);
    $genres = json_encode($data['genre_ids'], JSON_UNESCAPED_UNICODE);
    $status = $conn->real_escape_string($data['status']);

    $conn->query("UPDATE films 
                  SET title='$title', release_date='$release_date', overview='$overview', poster_path='$poster_path', trailer_url='$trailer_url', 
                      genre_ids='$genres', status='$status'
                  WHERE id=$id");

    echo json_encode(["status" => "success"]);
} elseif ($method === 'DELETE') {

    parse_str(file_get_contents("php://input"), $_DELETE);
    $id = intval($_DELETE['id']);
    $conn->query("DELETE FROM films WHERE id=$id");
    echo json_encode(["status" => "success"]);
}
