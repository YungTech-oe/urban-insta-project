<?php

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $email = trim($_POST['email']);
    $pwd = $_POST['pwd'];

    try {
        require_once "../../config/db.php";

        // ERRORS HANDLING
        $old_input = [];
        $errors = [];

        // form validation
        if (empty($firstname)) {
            $errors['firstname'] = "❌ Firstname is required";
        }
        if (empty($lastname)) {
            $errors['lastname'] = "❌ Lastname is required";
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "❌ A valid email is required";
        }
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            $errors["email"] = "Email already registered.";
        }

        // Password validation
        if (empty($pwd)) {
            $errors['pwd'] = "❌ Password is required";
        } elseif (strlen($pwd) < 8) {
            $errors['pwd'] = "❌ Password must be at least 8 characters long";
        } elseif (!preg_match('/[A-Z]/', $pwd) || !preg_match('/[a-z]/', $pwd) || !preg_match('/[0-9]/', $pwd) || !preg_match('/[\W]/', $pwd)) {
            $errors['pwd'] = "❌ Password must include uppercase, lowercase, number, and special character.";
        }

        require_once "../../config/session.php";

        // Preserve old input values
        $old = [
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => $email
        ];

        // If there are errors, redirect back with errors and old input
        if (count($errors) > 0) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old'] = $old;
            header("Location: ../create.admin.php");
            die();
        }



        // Hash the password
        $options = [
            'cost' => 12
        ];
        $hashedPwd = password_hash($pwd, PASSWORD_BCRYPT, $options);

        // Insert new admin into the database
        $query = "INSERT INTO admins (firstname, lastname, email, pwd)VALUES(:firstname, :lastname, :email, :pwd);";

        $stmt = $pdo->prepare($query);

        $stmt->bindParam('firstname', $firstname);
        $stmt->bindParam('lastname', $lastname);
        $stmt->bindParam('email', $email);
        $stmt->bindParam('pwd', $hashedPwd);
        $accept = $stmt->execute();

        if ($accept) {
            $_SESSION['success'] = "Registration Successful!";
            header("Location: ../login.php");
            die();
        }
    } catch (PDOException $e) {
        die("Connection failed " . $e->getMessage());
    }
} else {
    header("Location: ../signup.admin.php");
    die();
}
