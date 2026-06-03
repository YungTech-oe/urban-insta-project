<?php
include "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = $_POST['id'];

    // Get file path first
    $stmt = $pdo->prepare("SELECT media FROM posts WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $post = $stmt->fetch();

    if ($post) {
        $filePath = "../" . $post['media'];

        // Delete file from server
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        // Delete from DB
        $stmt = $pdo->prepare("DELETE FROM posts WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    header("Location: dashboard.php");
}
