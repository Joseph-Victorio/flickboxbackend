<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$data = json_decode(file_get_contents("php://input"), true);
$username = mysqli_real_escape_string($conn, $data['username']);
$password = $data['password'];

$sql = "SELECT id, username, password_hash, role, status 
        FROM users 
        WHERE username = '$username' LIMIT 1";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) === 0) {
    echo json_encode(["status" => "error", "message" => "Username tidak ditemukan"]);
    exit;
}

$user = mysqli_fetch_assoc($result);

if ($user['status'] === 'suspended') {
    echo json_encode([
        "status" => "error",
        "message" => "Akun Anda telah ditangguhkan. Hubungi admin."
    ]);
    exit;
}

if (!password_verify($password, $user['password_hash'])) {
    echo json_encode(["status" => "error", "message" => "Password salah"]);
    exit;
}

echo json_encode([
    "status" => "success",
    "token" => bin2hex(random_bytes(16)),
    "role" => $user['role'],
    "username" => $user['username'],
    "user_id" => $user['id']
]);
