<?php
header("Content-Type: application/json");

require __DIR__ . '/../vendor/autoload.php';

use Predis\Client as RedisClient;

$conn = new mysqli(
    $_ENV['MYSQL_HOST'],
    $_ENV['MYSQL_USER'],
    $_ENV['MYSQL_PASSWORD']
);

if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

$conn->query("CREATE DATABASE IF NOT EXISTS userdb");
$conn->select_db("userdb");

$rawInput = file_get_contents("php://input");
$data = json_decode($rawInput, true);

if (!is_array($data) || empty($data)) {
    $data = $_POST;
}

$email = trim($data['email'] ?? '');
$password = trim($data['password'] ?? '');

if ($email === '' || $password === '') {
    echo json_encode(["status" => "error", "message" => "Email and password are required"]);
    exit;
}

$stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "User not found"]);
    $stmt->close();
    $conn->close();
    exit;
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user['password'])) {
    echo json_encode(["status" => "error", "message" => "Invalid password"]);
    $stmt->close();
    $conn->close();
    exit;
}

try {
    $redis = new RedisClient([
        "host" => "127.0.0.1",
        "port" => 6379
    ]);

    $token = bin2hex(random_bytes(32));
    $redis->setex("session:" . $token, 3600, json_encode([
        "user_id" => (int) $user['id'],
        "email" => $user['email']
    ]));

    echo json_encode([
        "status" => "success",
        "token" => $token,
        "message" => "Login successful"
    ]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Redis connection failed"]);
}

$stmt->close();
$conn->close();
?>