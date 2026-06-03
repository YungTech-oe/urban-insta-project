<?php
include "../config/db.php";
include "../config/session.php";
include "../config/role_guard.php";
requireEditorSame();

$success = $_SESSION["success"] ?? '';
unset($_SESSION["success"]);

// Check if there is a session for the admin on the broswer
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php?error=" . urlencode("Please login first."));
    die();
}

// EDIT ADMIN:
if (isset($_GET['delete'])) {
    $admin_id = $_GET['delete'];

    // Prevent an admin from deleting themselves
    if ($admin_id == $_SESSION['admin_id']) {
        header("Location: manage_admin.php?error=" . urlencode("You cannot delete your own account."));
        die();
    }

    $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
    $stmt->execute([$admin_id]);
    header("Location: manage_admin.php?success=" . urlencode("Admin deleted successfully!"));
    die();

    if (!$delete) {
        header("Location: manage_admin.php?error=" . urlencode("Failed to delete Admin."));
    }
}

// Fetch Admins
$stmt = $pdo->prepare("SELECT * FROM admins ORDER BY created_at DESC");
$stmt->execute();
$admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pdo = null; // close connection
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

    <!-- Page Title -->
    <title>AdminPanel - Manage Admin ?></title>
</head>

<body>

    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar d-flex flex-column p-3" id="sidebar">
            <button class="toggle-btn d-lg-none mb-3 text-danger" id="closeSidebar">
                <i class="bi bi-x-lg"></i>
            </button>
            <h4 class="text-center mb-4">Urban Garden</h4>
            <hr class="bg-light">

            <ul class="nav flex-column">
                <li data-aos="fade-left"><a href="index.php" class="nav-link"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li data-aos="fade-right" class="nav-item dropdown"><a href="manage_admins.php" class="nav-link dropdown-toggle active" data-bs-toggle="collapse" data-bs-target="#adminsMenu" aria-expanded="false"><i class="bi bi-person-gear"></i> Manage Admins</a>
                    <ul class="collapse list-unstyled ps-3" id="adminsMenu">
                        <li><a href="manage_admin.php" class="nav-link active"><i class="bi bi-view-list"></i> View Admins</a></li>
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
                        <li><a href="manage_booking.php" class="nav-link"><i class="bi bi-view-list"></i> View Bookings</a></li>
                        <li><a href="feature/add_booking.php" class="nav-link"><i class="bi bi-calendar-plus"></i> Add Booking</a></li>
                    </ul>
                </li>

                <li data-aos="fade-left"><a href="change_password.php" class="nav-link"><i class="bi bi-file-earmark-lock2"></i> Change Password</a></li>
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
                <span class="navbar-brand mb-0 h1">Admin Dashboard</span>
            </nav>

            <!-- Page Content -->
            <div class="row mt-3">
                <div class="col-md-4">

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

                </div>
                <div class="col-md-4"></div>
                <div class="col-md-4"></div>

                <!-- ========== Admin List ========== -->
                <div class="card shadow-sm p-4">
                    <div class="card-header">
                        <h5 class="card-title">Admin List</h5>
                    </div>

                    <div class="card-body">
                        <table class="table table-hover table-striped align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Full Name</th>
                                    <th>Email</th>
                                    <th> Role</th>
                                    <th>Created At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($admins)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">No admins found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($admins as $index => $admin): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($index + 1) ?></td>
                                            <td><?= htmlspecialchars($admin['firstname']) . ' ' . htmlspecialchars($admin['lastname']); ?></td>
                                            <td><?= htmlspecialchars(substr($admin['email'], 0, 15)) . '...'; ?></td>
                                            <td><?= htmlspecialchars($admin['role']) ?></td>
                                            <td><?= htmlspecialchars(date("F j, Y, g:i:a", strtotime($admin['created_at']))); ?></td>
                                            <td>
                                                <a href="feature/edit_admin.php?id=<?= htmlspecialchars($admin['id']) ?>" class="btn btn-sm btn-primary">Edit</a>
                                                <a id="del" href="manage_admin.php?delete=<?= htmlspecialchars($admin['id']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this admin?')">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <script>
        // Delete confirmation
        del = document.getElementById('del');
        del.addEventListener('click', function(e) {
            const response = confirm("Are you sure you want to delete Admin? Action is irreversible!");
            if (!response) {
                e.preventDefault();
            }
        });
    </script>
</body>

<!-- JS: Bootstrap nd AOS Library -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Manual JS -->
<script src="styles/script.js"></script>

</html>