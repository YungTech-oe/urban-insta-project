<?php
include "../../config/db.php";
include "../../config/session.php";
include "../../config/role_guard.php";
requireEditor();

// Check if there is a session for the admin on the broswer
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php?error=" . urlencode("Please log in to access the dashboard"));
    die();
}

// VALIDATE ADMIN ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ../manage_admin.php?error=" . urlencode("Invalid admin ID."));
    die();
}

$adminId = $_GET['id'];


// Fetch Admin Info
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = :id");
$stmt->execute([':id' => $adminId]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    header("Location: ../manage_admin.php?error=" . urlencode("Admin not found."));
    die();
}

// UPDATE ADMIN:
if (isset($_POST['update_admin'])) {
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname = trim($_POST['lastname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $pwd = $_POST['pwd'] ?? '';

    // Basic validation
    if (empty($firstname) || empty($lastname) || empty($email) || !in_array($role, ['administrator', 'editor'])) {
        header("Location: edit_admin.php?id=$adminId&error=" . urlencode("Please fill in all required fields."));
        die();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: edit_admin.php?id=$adminId&error=" . urlencode("Invalid email format."));
        die();
    }

    // Check if email already exists for another admin
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = :email AND id != :id");
    $stmt->execute([':email' => $email, ':id' => $adminId]);
    if ($stmt->fetch()) {
        header("Location: edit_admin.php?id=$adminId&error=" . urlencode("Email is already registered to another admin."));
        die();
    }

    // Hash the new password if provided, otherwise keep the old password
    $hashedPassword = !empty($pwd) ? password_hash($pwd, PASSWORD_DEFAULT) : $admin['pwd'];

    // Update admin in database
    $updateStmt = $pdo->prepare("UPDATE admins SET firstname = :firstname, lastname = :lastname, email = :email, pwd = :pwd, role = :role WHERE id = :id");

    $updated = $updateStmt->execute([
        ':firstname' => $firstname,
        ':lastname' => $lastname,
        ':email' => $email,
        ':pwd' => $hashedPassword,
        ':role' => $role,
        ':id' => $adminId
    ]);

    if ($updated) {
        header("Location: ../manage_admin.php?id=$adminId&success=" . urlencode("Admin updated successfully!"));
        die();
    } else {
        header("Location: edit_admin.php?id=$adminId&error=" . urlencode("Failed to update admin."));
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
    <link rel="stylesheet" href="../styles/dashboard.css" />

    <!-- Page Title -->
    <title>Manage Admin - Edit Admin</title>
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
            <li data-aos="fade-left"><a href="../index.php" class="nav-link active"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li data-aos="fade-right" class="nav-item dropdown"><a href="../manage_admins.php" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#adminsMenu" aria-expanded="false"><i class="bi bi-person-gear"></i> Manage Admins</a>
                <ul class="collapse list-unstyled ps-3" id="adminsMenu">
                    <li><a href="../manage_admin.php" class="nav-link"><i class="bi bi-view-list"></i> View Admins</a></li>
                    <li><a href="add_admin.php" class="nav-link"><i class="bi bi-person-plus"></i> Add Admin</a></li>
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
            <span class="navbar-brand mb-0 h1">Edit Admin</span>
        </nav>

        <!-- Page Content -->
        <div class="container mt-4">

            <!-- ======= SUCCESS / ERROR ======= -->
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
                        <h5 class="mb-0">Edit Admin Account</h5>
                    </div>

                    <div class="card-body">

                        <form method="POST" class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label">Firstname:</label>
                                <input type="text" name="firstname" value="<?= htmlspecialchars($admin['firstname']) ?>" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Lastname:</label>
                                <input type="text" name="lastname" value="<?= htmlspecialchars($admin['lastname']) ?>" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Email:</label>
                                <input type="email" name="email" value="<?= htmlspecialchars($admin['email']) ?>" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Role:</label>
                                <select name="role" class="form-select" required>
                                    <option value="administrator" <?= $admin['role'] === 'administrator' ? 'selected' : '' ?>>Administrator</option>
                                    <option value="editor" <?= $admin['role'] === 'editor' ? 'selected' : '' ?>>Editor</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">New Password (optional)</label>
                                <input type="password" name="pwd" class="form-control" placeholder="Leave empty to keep old password">
                            </div>

                            <div class="col-12 mt-3">
                                <button type="submit" name="update_admin" class="btn btn-success"><i class="bi bi-check-circle"></i> Update Admin</button>
                                <a href="../manage_admin.php" class="btn btn-secondary"><i class="bi bi-box-arrow-left"></i> Back</a>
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