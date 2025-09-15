<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

include 'db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === "OPTIONS") {
    exit(0);
}

switch ($method) {
    case 'GET':
        $sql = "SELECT id, username, email, phone, age, role, status, created_at 
                FROM users ORDER BY created_at DESC";
        $result = mysqli_query($conn, $sql);

        if (!$result) {
            http_response_code(500);
            echo json_encode(["error" => mysqli_error($conn)]);
            exit;
        }

        $users = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $users[] = $row;
        }
        echo json_encode($users);
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data['username'], $data['email'], $data['password_hash'])) {
            http_response_code(400);
            echo json_encode(["error" => "Username, email, dan password wajib diisi"]);
            exit;
        }

        $username = mysqli_real_escape_string($conn, $data['username']);
        $email    = mysqli_real_escape_string($conn, $data['email']);
        $phone    = mysqli_real_escape_string($conn, $data['phone'] ?? '');
        $password = password_hash($data['password_hash'], PASSWORD_DEFAULT);
        $age      = mysqli_real_escape_string($conn, $data['age'] ?? '');
        $role     = mysqli_real_escape_string($conn, $data['role'] ?? 'user');
        $status   = mysqli_real_escape_string($conn, $data['status'] ?? 'active');

        $sql = "INSERT INTO users (username, email, phone, password_hash, age, role, status, created_at) 
                VALUES ('$username', '$email', '$phone', '$password', '$age', '$role', '$status', NOW())";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(["message" => "User berhasil ditambahkan"]);
        } else {
            http_response_code(500);
            echo json_encode(["error" => mysqli_error($conn)]);
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data['id'])) {
            http_response_code(400);
            echo json_encode(["error" => "ID user wajib diisi"]);
            exit;
        }

        $fields = [];
        if (!empty($data['username'])) $fields[] = "username='" . mysqli_real_escape_string($conn, $data['username']) . "'";
        if (!empty($data['email'])) $fields[]    = "email='" . mysqli_real_escape_string($conn, $data['email']) . "'";
        if (!empty($data['phone'])) $fields[]    = "phone='" . mysqli_real_escape_string($conn, $data['phone']) . "'";
        if (!empty($data['role'])) $fields[]     = "role='" . mysqli_real_escape_string($conn, $data['role']) . "'";
        if (!empty($data['status'])) $fields[]   = "status='" . mysqli_real_escape_string($conn, $data['status']) . "'";
        if (!empty($data['age'])) $fields[]      = "age='" . mysqli_real_escape_string($conn, $data['age']) . "'";

        if (!empty($data['password_hash'])) {
            $fields[] = "password_hash='" . password_hash($data['password_hash'], PASSWORD_DEFAULT) . "'";
        }

        if (empty($fields)) {
            http_response_code(400);
            echo json_encode(["error" => "Tidak ada data untuk diupdate"]);
            exit;
        }

        $id  = intval($data['id']);
        $sql = "UPDATE users SET " . implode(", ", $fields) . " WHERE id=$id";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(["message" => "User berhasil diupdate"]);
        } else {
            http_response_code(500);
            echo json_encode(["error" => mysqli_error($conn)]);
        }
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data['id'])) {
            http_response_code(400);
            echo json_encode(["error" => "ID user wajib diisi"]);
            exit;
        }

        $id = intval($data['id']);
        $sql = "DELETE FROM users WHERE id=$id";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(["message" => "User berhasil dihapus"]);
        } else {
            http_response_code(500);
            echo json_encode(["error" => mysqli_error($conn)]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Method tidak diizinkan"]);
        break;
}

mysqli_close($conn);
