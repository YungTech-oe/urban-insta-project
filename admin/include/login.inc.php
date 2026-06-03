<?php

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $pwd = $_POST['pwd'];

    try {
        require_once "../../config/db.php";

        if (empty($email) || empty($pwd)) {
            header("Location: ../login.php?error=" . urlencode("Please enter both fields."));
            die();
        }


        // Fetch admin by email;
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$admin) {
            header("Location: ../login.php?error=" . urlencode("Invalid Email or Password"));
            die();
        }

        // Verify password
        if (!password_verify($pwd, $admin['pwd'])) {
            header("Location: ../login.php?error=" . urlencode("Password not valid!"));
            die();
        }

        require_once "../../config/session.php";

        $newSessionId = session_create_id();
        $sessionId = $newSessionId . "_" . $admin['id'];
        session_id($sessionId);

        $_SESSION["admin_id"] = $admin['id'];
        $_SESSION["admin_role"] = $admin['role'];
        $_SESSION['success'] = "Login Successful!";
        $_SESSION['last_regeneration'] = time();

        header("Location: ../index.php?id=" . $admin['id']);
        die();
    } catch (PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
} else {
    header("Location: ../login.php");
    die();
}
