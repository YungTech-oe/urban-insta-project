<?php
include "../../config/db.php";
include "../../config/session.php";
include "../../config/role_guard.php";
requireEditor();

// PROTECT PAGE
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    die();
}

if (isset($_POST['add_admin'])) {
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname = trim($_POST['lastname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'admin';
    $pwd = $_POST['pwd'] ?? '';

    // Basic validation
    if (empty($firstname) || empty($lastname) || empty($email) || empty($pwd) || !in_array($role, ['admin', 'editor'])) {
        header("Location: add_admin.php?error=" . urlencode("Please fill in all required fields."));
        die();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: add_admin.php?error=" . urlencode("Invalid email format."));
        die();
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = :email");
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        header("Location: add_admin.php?error=" . urlencode("Email is already registered."));
        die();
    }

    // Hash the password
    $hashedPassword = password_hash($pwd, PASSWORD_DEFAULT);

    // Insert new admin into database
    $insertStmt = $pdo->prepare("INSERT INTO admins (firstname, lastname, email, pwd, role) VALUES (:firstname, :lastname, :email, :pwd, :role)");

    $inserted = $insertStmt->execute([
        ':firstname' => $firstname,
        ':lastname' => $lastname,
        ':email' => $email,
        ':pwd' => $hashedPassword,
        ':role' => $role
    ]);

    if ($inserted) {
        header("Location: add_admin.php?success=" . urlencode("Admin added successfully!"));
        die();
    } else {
        header("Location: add_admin.php?error=" . urlencode("Failed to add admin."));
        die();
    }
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
        content="Urban Garden Admin — Manage Posts" />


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
    <link rel="stylesheet" href="../styles/dashboard.css" />

    <!-- Page Title -->
    <title>Manage Admins - Add Admin</title>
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
            <li data-aos="fade-left"><a href="../index.php" class="nav-link"><i class="bi bi-speedometer2"></i> Dashboard</a></li>

            <li data-aos="fade-right" class="nav-item dropdown"><a href="#" class="nav-link dropdown-toggle active" data-bs-toggle="collapse" data-bs-target="#adminsMenu" aria-expanded="false"><i class="bi bi-person-gear"></i> Manage Admins</a>
                <ul class="collapse list-unstyled ps-3" id="adminsMenu">
                    <li><a href="../manage_admin.php" class="nav-link"><i class="bi bi-view-list"></i> View Admins</a></li>
                    <li><a href="#" class="nav-link active"><i class="bi bi-person-plus"></i> Add Admin</a></li>
                </ul>
            </li>

            <li data-aos="fade-right" class="nav-item dropdown"><a href="#" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#newsMenu" aria-expanded="false"><i class="bi bi-postcard-heart"></i> Manage Posts</a>
                <ul class="collapse list-unstyled ps-3" id="newsMenu">
                    <li><a href="../manage_post.php" class="nav-link"><i class="bi bi-view-list"></i> View Posts</a></li>
                    <li><a href="add_post.php" class="nav-link"><i class="bi bi-file-earmark-plus"></i> Add Post</a></li>
                </ul>
            </li>

            <li data-aos="fade-right" class="nav-item dropdown"><a href="#" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#bookingsMenu" aria-expanded="false"><i class="bi bi-calendar-check"></i> Manage Bookings</a>
                <ul class="collapse list-unstyled ps-3" id="bookingsMenu">
                    <li><a href="../manage_booking.php" class="nav-link"><i class="bi bi-view-list"></i> View Bookings</a></li>
                    <li><a href="add_booking.php" class="nav-link"><i class="bi bi-calendar-plus"></i> Add Booking</a></li>
                </ul>
            </li>

            <li data-aos="fade-left"><a href="../change_password.php" class="nav-link"><i class="bi bi-file-earmark-lock2"></i> Change Password</a></li>
            <li data-aos="fade-right"><a href="../logout.php" class="nav-link text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <main class="content">

        <!-- Topbar -->
        <nav class="navbar navbar-dark bg-dark px-3">
            <button class="toggle-btn d-lg-none" id="openSidebar">
                <i class="bi bi-list"></i>
            </button>
            <span class="navbar-brand mb-0 h1">Manage Admins</span>
        </nav>

        <div class="container mt-4">

            <!-- SUCCESS / ERROR -->
            <div class="row mt-3">
                <div class="col-md-4">
                    <?php if (isset($_GET['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                            <?= htmlspecialchars($_GET['success']); ?>
                        </div>
                    <?php elseif (isset($_GET['error'])): ?>
                        <div class="alert alert-danger">
                            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                            <?= htmlspecialchars($_GET['error']); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4"></div>
                <div class="col-md-4"></div>

                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Create Admin Account</h5>
                    </div>

                    <div class="card-body">

                        <form method="POST" class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label">Firstname <i class="bi bi-person"></i></label>
                                <input type="text" name="firstname" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Lastname <i class="bi bi-person"></i></label>
                                <input type="text" name="lastname" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Email <i class="bi bi-envelope"></i></label>
                                <input type="email" name="email" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Role <i class="bi bi-person-fill-lock"></i></label>
                                <select name="role" class="form-select" required>
                                    <option value="admin">Administrator</option>
                                    <option value="editor">Editor</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Password <i class="bi bi-file-earmark-lock2"></i></label>
                                <input type="password" name="pwd" class="form-control" required>
                            </div>

                            <div class="col-12 mt-3">
                                <button type="submit" name="add_admin" class="btn btn-success">
                                    <i class="bi bi-person-plus"></i> Add Admin
                                </button>
                                <a href="../index.php" class="btn btn-secondary">Back</a>
                            </div>

                        </form>

                    </div>
                </div>

            </div>
        </div>
    </main>

</body>

<!-- JS: Bootstrap nd AOS Library -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Manual JS -->
<script src="../styles/script.js"></script>

</html>