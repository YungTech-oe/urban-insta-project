<?php
include "../config/db.php";

header("Content-Type: application/json");

// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

$postId = $_POST['post_id'] ?? null;
$action = $_POST['action'] ?? null;

if (!$postId || !$action) {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

// Validate post ID
if (!filter_var($postId, FILTER_VALIDATE_INT) || (int)$postId <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid post ID"]);
    exit;
}

$postId = (int)$postId; // Sanitize post ID

// =======================
// GET USER IP ADDRESS
// =======================
function getUserIp()
{
    // Check for shared internet/ISP IP
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        // Check for IPs passing through proxies: "client, proxy1, proxy2" — take the first one
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return trim($ip);
}

$userIp = getUserIp();

// =======================
// CHECK IF USER HAS ALREADY LIKED THE POST
// =======================
$checkStmt = $pdo->prepare("SELECT id FROM post_likes WHERE post_id = :post_id AND ip_address = :ip");
$checkStmt->execute([':post_id' => $postId, ':ip' => $userIp]);
$alreadyLiked = $checkStmt->fetchColumn();

// LIKE
if ($action === "like") {

    // block multiple likes from the same IP
    if ($alreadyLiked) {
        echo json_encode(["status" => "error", "message" => "You have already liked this post"]);
        exit;
    }

    // insert like record
    $insertStmt = $pdo->prepare("INSERT INTO post_likes (post_id, ip_address) VALUES (:post_id, :ip)");
    $insertStmt->execute([':post_id' => $postId, ':ip' => $userIp]);

    // Increment like count
    $stmt = $pdo->prepare("UPDATE posts SET likes = likes + 1 WHERE id = :id");
    $stmt->execute([':id' => $postId]);
}

// UNLIKE
elseif ($action === "unlike") {

    // can only unlike if they have previously liked
    if (!$alreadyLiked) {
        echo json_encode(["status" => "error", "message" => "You have not liked this post"]);
        exit;
    }

    // delete like record
    $deleteStmt = $pdo->prepare("DELETE FROM post_likes WHERE post_id = :post_id AND ip_address = :ip");
    $deleteStmt->execute([':post_id' => $postId, ':ip' => $userIp]);

    // Decrement like count (but not below 0)
    $stmt = $pdo->prepare("UPDATE posts SET likes = GREATEST(likes - 1, 0) WHERE id = :id");
    $stmt->execute([':id' => $postId]);
}

// Get updated likes
$stmt = $pdo->prepare("SELECT likes FROM posts WHERE id = :id");
$stmt->execute([':id' => $postId]);
$likes = $stmt->fetchColumn();

echo json_encode([
    "status" => "success",
    "likes" => (int)$likes // Ensure likes is returned as an integer
]);
