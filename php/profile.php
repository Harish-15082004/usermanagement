<?php
header("Content-Type: application/json");

require __DIR__ . '/../vendor/autoload.php';

use MongoDB\Client;
use Predis\Client as RedisClient;

$redis = new RedisClient([
    "host" => "127.0.0.1",
    "port" => 6379
]);

$mongo = new Client($_ENV['MONGO_URI']);
$collection = $mongo->usermanagement->profiles;

$token = $_GET['token'] ?? null;

if (!$token) {
    echo json_encode(["status" => "error", "message" => "Token missing"]);
    exit;
}

$sessionData = $redis->get("session:" . $token);

if (!$sessionData) {
    echo json_encode(["status" => "error", "message" => "Invalid or expired session"]);
    exit;
}

$session = json_decode($sessionData, true);
$userId = $session['user_id'] ?? null;

if (!$userId) {
    echo json_encode(["status" => "error", "message" => "Invalid session data"]);
    exit;
}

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

$userStmt = $conn->prepare("SELECT id, name, email FROM users WHERE id = ?");
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$userResult = $userStmt->get_result();
$user = $userResult->fetch_assoc();
$userStmt->close();
$conn->close();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $profile = $collection->findOne(["user_id" => (string) $userId]);
    $profileArray = $profile ? json_decode(json_encode($profile), true) : [];

    unset($profileArray['_id']);

    echo json_encode([
        "status" => "success",
        "data" => [
            "name" => $user['name'] ?? '',
            "email" => $user['email'] ?? '',
            "age" => $profileArray['age'] ?? '',
            "dob" => $profileArray['dob'] ?? '',
            "phone" => $profileArray['phone'] ?? ''
        ]
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!$input) {
        echo json_encode(["status" => "error", "message" => "Invalid input"]);
        exit;
    }

    $conn = new mysqli("localhost", "root", "");
    $conn->query("CREATE DATABASE IF NOT EXISTS userdb");
    $conn->select_db("userdb");

    $updateUserStmt = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
    $updateUserStmt->bind_param("si", $input['name'], $userId);
    $updateUserStmt->execute();
    $updateUserStmt->close();
    $conn->close();

    $collection->updateOne(
        ["user_id" => (string) $userId],
        ['$set' => [
            "user_id" => (string) $userId,
            "name" => $input['name'] ?? '',
            "age" => $input['age'] ?? '',
            "dob" => $input['dob'] ?? '',
            "phone" => $input['phone'] ?? ''
        ]],
        ["upsert" => true]
    );

    echo json_encode(["status" => "success", "message" => "Profile updated successfully"]);
    exit;
}

echo json_encode(["status" => "error", "message" => "Invalid request method"]);
?>