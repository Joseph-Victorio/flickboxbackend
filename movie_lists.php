<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");


ini_set('display_errors', 0); 
ini_set('log_errors', 1); 
ini_set('error_log', __DIR__ . '/error.log'); 
error_reporting(E_ALL);

include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function send_json($data, $status = 200) {
    http_response_code($status);
    ob_clean(); 
    echo json_encode($data);
    exit;
}

function db_error($stmt_or_conn) {
    send_json(["error" => $stmt_or_conn->error], 500);
}


$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {

    case 'GET':
        if (isset($_GET['id'])) {
            $list_id = intval($_GET['id']);
            $stmt = $conn->prepare("SELECT * FROM movie_lists WHERE id = ?");
            if (!$stmt) db_error($conn);
            $stmt->bind_param("i", $list_id);
            if (!$stmt->execute()) db_error($stmt);
            $list = $stmt->get_result()->fetch_assoc();

            if (!$list) {
                send_json(["error" => "List not found"], 404);
            }

            $films_stmt = $conn->prepare("SELECT * FROM movie_list_items WHERE list_id = ?");
            if (!$films_stmt) db_error($conn);
            $films_stmt->bind_param("i", $list_id);
            if (!$films_stmt->execute()) db_error($films_stmt);
            $films = $films_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            $list['films'] = $films;
            send_json($list);

        } elseif (isset($_GET['user_id'])) {
            $user_id = intval($_GET['user_id']);
            $stmt = $conn->prepare("SELECT * FROM movie_lists WHERE user_id = ? ORDER BY created_at DESC");
            if (!$stmt) db_error($conn);
            $stmt->bind_param("i", $user_id);
            if (!$stmt->execute()) db_error($stmt);
            $lists = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            foreach ($lists as &$list) {
                $films_stmt = $conn->prepare("SELECT * FROM movie_list_items WHERE list_id = ?");
                if (!$films_stmt) db_error($conn);
                $films_stmt->bind_param("i", $list['id']);
                if (!$films_stmt->execute()) db_error($films_stmt);
                $list['films'] = $films_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            }

            send_json($lists);
        } else {
            send_json(["error" => "Missing 'id' or 'user_id' parameter"], 400);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"), true);
        if (!$data || !isset($data['user_id'], $data['name'], $data['description'], $data['films'])) {
            send_json(["error" => "Missing required fields"], 400);
        }

        $user_id = intval($data['user_id']);
        $name = $data['name'];
        $description = $data['description'];
        $films = $data['films'];

        $stmt = $conn->prepare("INSERT INTO movie_lists (user_id, name, description) VALUES (?, ?, ?)");
        if (!$stmt) db_error($conn);
        $stmt->bind_param("iss", $user_id, $name, $description);
        if (!$stmt->execute()) db_error($stmt);
        $list_id = $stmt->insert_id;

        foreach ($films as $film) {
            $stmt_film = $conn->prepare("INSERT INTO movie_list_items (list_id, tmdb_id, title, year, poster, rating) VALUES (?, ?, ?, ?, ?, ?)");
            if (!$stmt_film) db_error($conn);
            $stmt_film->bind_param(
                "iisssd",
                $list_id,
                $film['id'],
                $film['title'],
                $film['year'],
                $film['poster'],
                $film['rating']
            );
            if (!$stmt_film->execute()) db_error($stmt_film);
        }

        send_json(["message" => "List created successfully", "list_id" => $list_id], 201);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents("php://input"), true);
        if (!$data || !isset($data['id'], $data['name'], $data['description'], $data['films'])) {
            send_json(["error" => "Missing required fields"], 400);
        }

        $list_id = intval($data['id']);
        $name = $data['name'];
        $description = $data['description'];
        $films = $data['films'];

        $stmt = $conn->prepare("UPDATE movie_lists SET name = ?, description = ? WHERE id = ?");
        if (!$stmt) db_error($conn);
        $stmt->bind_param("ssi", $name, $description, $list_id);
        if (!$stmt->execute()) db_error($stmt);

        $stmt = $conn->prepare("DELETE FROM movie_list_items WHERE list_id = ?");
        if (!$stmt) db_error($conn);
        $stmt->bind_param("i", $list_id);
        if (!$stmt->execute()) db_error($stmt);

        foreach ($films as $film) {
            $stmt_film = $conn->prepare("INSERT INTO movie_list_items (list_id, tmdb_id, title, year, poster, rating) VALUES (?, ?, ?, ?, ?, ?)");
            if (!$stmt_film) db_error($conn);
            $stmt_film->bind_param(
                "iisssd",
                $list_id,
                $film['id'],
                $film['title'],
                $film['year'],
                $film['poster'],
                $film['rating']
            );
            if (!$stmt_film->execute()) db_error($stmt_film);
        }

        send_json(["message" => "List updated successfully"]);
        break;

    case 'DELETE':
        if (!isset($_GET['id'])) {
            send_json(["error" => "List ID required"], 400);
        }
        $list_id = intval($_GET['id']);

        $stmt_items = $conn->prepare("DELETE FROM movie_list_items WHERE list_id = ?");
        if (!$stmt_items) db_error($conn);
        $stmt_items->bind_param("i", $list_id);
        if (!$stmt_items->execute()) db_error($stmt_items);

        $stmt = $conn->prepare("DELETE FROM movie_lists WHERE id = ?");
        if (!$stmt) db_error($conn);
        $stmt->bind_param("i", $list_id);
        if (!$stmt->execute()) db_error($stmt);

        send_json(["message" => "List deleted successfully"]);
        break;

    default:
        send_json(["error" => "Invalid request method"], 405);
}
