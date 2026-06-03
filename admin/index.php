<?php
include "../config/db.php";
include "../config/session.php";

$success = $_SESSION["success"] ?? '';
unset($_SESSION["success"]);

// Check if there is a session for the admin on the broswer
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    die();
}

// Fetch Admin Info
$id = $_SESSION['admin_id'] ?? $_GET['id'] ?? null;

if (!$id || !is_numeric($id)) {
    header("Location: login.php");
    die();
}

$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = :id");
$stmt->execute([':id' => $id]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

// NO ADMIN FOUND
if (!$admin) {
    echo "Admin not found!";
    die();
}

// Fetch posts count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM posts");
$countStmt->execute();
$totalPosts = $countStmt->fetchColumn();

// Fetch admins count
$adminStmt = $pdo->prepare("SELECT COUNT(*) FROM admins");
$adminStmt->execute();
$totalAdmins = $adminStmt->fetchColumn();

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
    <title>Admin - <?= htmlspecialchars($admin['firstname']); ?></title>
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
                <li data-aos="fade-left"><a href="#" class="nav-link active"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li data-aos="fade-right" class="nav-item dropdown"><a href="manage_admins.php" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#adminsMenu" aria-expanded="false"><i class="bi bi-person-gear"></i> Manage Admins</a>
                    <ul class="collapse list-unstyled ps-3" id="adminsMenu">
                        <li><a href="manage_admin.php" class="nav-link"><i class="bi bi-view-list"></i> View Admins</a></li>
                        <li><a href="feature/add_admin.php" class="nav-link"><i class="bi bi-person-plus"></i> Add Admin</a></li>
                    </ul>
                </li>

                <li data-aos="fade-right" class="nav-item dropdown"><a href="manage_news.php" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#newsMenu" aria-expanded="false"><i class="bi bi-postcard-heart"></i> Manage Posts</a>
                    <ul class="collapse list-unstyled ps-3" id="newsMenu">
                        <li><a href="manage_post.php" class="nav-link"><i class="bi bi-view-list"></i> View Posts</a></li>
                        <li><a href="feature/add_post.php" class="nav-link"><i class="bi bi-file-earmark-plus"></i> Add Post</a></li>
                    </ul>
                </li>

                <li data-aos="fade-right" class="nav-item dropdown"><a href="manage_bookings.php" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#bookingsMenu" aria-expanded="false"><i class="bi bi-calendar-check"></i> Manage Bookings</a>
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
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?= $success ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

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
            </div>

            <div class="content p-4">
                <h2>Welcome, Admin <?= htmlspecialchars($admin['lastname']); ?>👋</h2>
                <p>This is your dashboard area. Manage everything from here.</p>
            </div>

            <!-- Dashboard Cards -->
            <div class="container mt-4">
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="card shadow-sm boader-0">
                            <div class="card-body text-center">
                                <i class="bi bi-mortarboard-fill fs-1 text-primary"></i>
                                <h6 class="mt-2">Admins</h6>
                                <p class="fw-bold fs-5"><?= $totalAdmins ?> admin<?= $totalAdmins !== 1 ? 's' : '' ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card shadow-sm boader-0">
                            <div class="card-body text-center">
                                <i class="bi bi-person-gear text-success fs-1"></i>
                                <h6 class="mt-2">Bookings</h6>
                                <p class="fw-bold fs-5">10</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card shadow-sm boader-0">
                            <div class="card-body text-center">
                                <i class="bi bi-postcard-heart text-danger fs-1"></i>
                                <h6 class="mt-2">Insta Posts</h6>
                                <p class="fw-bold fs-5"><?= $totalPosts ?> post<?= $totalPosts !== 1 ? 's' : '' ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>

</body>

<!-- JS: Bootstrap nd AOS Library -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Manual JS -->
<script src="styles/script.js"></script>

</html>