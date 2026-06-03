<?php
include "../config/db.php";
include "../config/session.php";
include "../config/role_guard.php";
requireAdmin();


// Check if there is a session for the admin on the broswer
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php?error=" . urlencode("Please log in to access the dashboard"));
    die();
}

$adminId = $_SESSION['admin_id'];
$errors = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $pwd = $_POST['pwd'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';


    if (empty($currentPassword)) {
        $errors[] = "Provide current Password.";
    }
    if (empty($pwd)) {
        $errors[] = "Provide a new password";
    } elseif (strlen($pwd) < 8) {
        $errors[] = "New password must be at least 8 characters.";
    }
    if (empty($confirmPassword)) {
        $errors[] = "All fields are required.";
    } elseif ($pwd !== $confirmPassword) {
        $errors[] = "New password and confirmation do not match.";
    }

    if (empty($errors)) {
        # Fetch current hashed password from DB
        $stmt = $pdo->prepare("SELECT pwd FROM admins WHERE id = :id");
        $stmt->execute([':id' => $adminId]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$admin || !password_verify($currentPassword, $admin['pwd'])) {
            $errors[] = "Your current password is incorrect.";
        } else {
            // Hash the password
            $options = [
                'cost' => 12
            ];
            $hashedPwd = password_hash($pwd, PASSWORD_BCRYPT, $options);

            $stmt = $pdo->prepare("UPDATE admins SET pwd = :pwd WHERE id = :id");
            $stmt->execute([':pwd' => $hashedPwd, ':id' => $adminId]);

            // Logout user and redirect to login
            $pdo = null;
            session_destroy();
            header("Location: login.php?success=" . urlencode("Password changed successfully. Please log in with your new password."));
            die();
        }
    }

    $pdo = null;
}
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <!-- SEO Sections -->
    <meta name="author" content="Ogah Emmanuel" />
    <meta
        name="description"
        content="Urban Garden is a luxurious, multipurpose outdoor event venue in the prime central area of Ikoyi, Lagos(specifically 24/26 Alexander, Ikoyi). It offers two distinct but complementary spaces: Pier 24(The Deck) and The Outdoor Turf." />
    <meta name="keywords" content="HTML, CSS, PHP, JAVASCRIPT" />


    <!-- CSS: BOOTSTRAP & AOS library-->
    <!-- Boostrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css"
        rel="stylesheet" />
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" />
    <!-- AOS: Animate on Scroll -->
    <link
        href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css"
        rel="stylesheet" />
    <!-- Manual CSS -->
    <link rel="stylesheet" href="styles/dashboard.css" />
    <link rel="stylesheet" href="styles/changepwd.css" />

    <!-- Page Title -->
    <title>Manage Admin - Change Password</title>
</head>

<body>

    <!-- Sidebar -->
    <div class="sidebar d-flex flex-column p-3" id="sidebar">
        <button class="toggle-btn d-lg-none mb-3 text-danger" id="closeSidebar">
            <i class="bi bi-x-lg"></i>
        </button>
        <h4 class="text-center mb-4">Urban Garden</h4>
        <hr class="bg-light">

        <ul class="nav flex-column">
            <li data-aos="fade-left"><a href="index.php" class="nav-link"><i class="bi bi-speedometer2"></i> Dashboard</a></li>

            <li data-aos="fade-right" class="nav-item dropdown"><a href="manage_admins.php" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#adminsMenu" aria-expanded="false"><i class="bi bi-person-gear"></i> Manage Admins</a>

                <ul class="collapse list-unstyled ps-3" id="adminsMenu">
                    <li><a href="view_admin.php" class="nav-link"><i class="bi bi-view-list"></i> View Admins</a></li>
                    <li><a href="feature/add_admin.php" class="nav-link"><i class="bi bi-person-plus"></i> Add Admin</a></li>
                </ul>
            </li>

            <li data-aos="fade-right" class="nav-item dropdown"><a href="#" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#newsMenu" aria-expanded="false"><i class="bi bi-postcard-heart"></i> Manage Posts</a>
                <ul class="collapse list-unstyled ps-3" id="newsMenu">
                    <li><a href="manage_post.php" class="nav-link"><i class="bi bi-view-list"></i> View Posts</a></li>
                    <li><a href="feature/add_post.php" class="nav-link"><i class="bi bi-file-earmark-plus"></i> Add Post</a></li>
                </ul>
            </li>
            <li data-aos="fade-right" class="nav-item dropdown"><a href="#" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#bookingsMenu" aria-expanded="false"><i class="bi bi-calendar-check"></i> Manage Bookings</a>
                <ul class="collapse list-unstyled ps-3" id="bookingsMenu">
                    <li><a href="manage_booking" class="nav-link"><i class="bi bi-view-list"></i> View Bookings</a></li>
                    <li><a href="feature/add_booking" class="nav-link"><i class="bi bi-calendar-plus"></i> Add Booking</a></li>
                </ul>
            </li>

            <li data-aos="fade-left"><a href="#" class="nav-link active"><i class="bi bi-file-earmark-lock2"></i> Change Password</a></li>
            <li data-aos="fade-right"><a href="logout.php" class="nav-link text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <main class="content">

        <!-- Topbar -->
        <nav class="navbar navbar-dark bg-dark px-3">
            <button class="toggle-btn d-lg-none" id="openSidebar">
                <i class="bi bi-list"></i>
            </button>
            <span class="navbar-brand mb-0 h1">Admin Password</span>
        </nav>

        <!-- Page Content -->
        <div class="container mt-4">
            <div class="card shadow-sm p-4">
                <h4 class="mb-3">Change admin Password</h4>

                <!-- Alert Messages -->
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger mt-3 alert-dismissible fade show">
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        <?= htmlspecialchars($_GET['error']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success mt-3 alert-dismissible fade show">
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        <?= htmlspecialchars($_GET['success']); ?>
                    </div>
                <?php endif; ?>

                <!-- individual error msgs -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- upload New Post Form -->
                <form method="POST">
                    <div class="mb-3">
                        <label for="currentPwd" class="form-label">Current Password <i class="bi bi-key-fill"></i></label>
                        <input
                            class="form-control"
                            type="password"
                            id="currentPwd"
                            name="current_password"
                            placeholder="Enter your current password" />
                    </div>

                    <div class="mb-3">
                        <label for="newPwd" class="form-label">New Password <i class="bi bi-key-fill"></i></label>
                        <input
                            class="form-control"
                            type="password"
                            id="newPwd"
                            name="pwd"
                            placeholder="Enter new password (min. 8 characters)."
                            required />
                    </div>

                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm new Password <i class="bi bi-key-fill"></i></label>
                        <input
                            class="form-control"
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Confirm new password"
                            required />
                    </div>

                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Change Password
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>

                </form>
            </div>
        </div>
    </main>

</body>

<!-- JS: Bootstrap nd AOS Library -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Manual JS -->
<script src="styles/script.js"></script>

</html>