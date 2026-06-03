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

$errors = [];

// ── Fetch all approved booked date ranges to block them ──
$bookedStmt = $pdo->prepare("SELECT start_date, end_date FROM bookings WHERE status = 'approved'");
$bookedStmt->execute();
$bookedRanges = $bookedStmt->fetchAll(PDO::FETCH_ASSOC);

// ── Build a flat array of all individual blocked dates from approved ranges ──
$blockedDates = [];
foreach ($bookedRanges as $range) {

    $startDate = new DateTime($range['start_date']);
    $endDate = new DateTime($range['end_date']);
    $endDate->modify('+1 day'); // Include the end date in the range

    $interval = new DateInterval('P1D');
    $period = new DatePeriod($startDate, $interval, $endDate);

    foreach ($period as $date) {
        $blockedDates[] = $date->format('Y-m-d');
    }
}
$blockedDates = array_unique($blockedDates); // Remove duplicates

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname    = trim($_POST['fullname']    ?? '');
    $email       = trim($_POST['email']       ?? '');
    $phone       = trim($_POST['phone']       ?? '');
    $event_type  = trim($_POST['event_type']  ?? '');
    $guests      = intval($_POST['guests']    ?? 0);
    $notes       = trim($_POST['notes']       ?? '');
    $status      = trim($_POST['status']      ?? 'pending');
    $start_date  = trim($_POST['start_date']  ?? '');
    $end_date    = trim($_POST['end_date']    ?? '');

    // == Basic validation ==
    if (empty($fullname)) {
        $errors[] = "Fullname is required.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "A valid email is required.";
    }
    if (empty($phone) || !preg_match('/^\+?[0-9\s\-]+$/', $phone)) {
        $errors[] = "A valid phone number is required.";
    }
    if (empty($event_type)) {
        $errors[] = "Venue / space is required.";
    }
    if (empty($start_date)) {
        $errors[] = "Start date is required.";
    } elseif (strtotime($start_date) < strtotime('today')) {
        $errors[] = "Start date cannot be in the past.";
    }
    if (empty($end_date)) {
        $errors[] = "End date is required.";
    } elseif (!empty($start_date) && strtotime($end_date) < strtotime($start_date)) {
        $errors[] = "End date cannot be before the start date.";
    }
    if ($guests <= 0) {
        $errors[] = "Number of guests must be at least 1.";
    }
    if (!in_array($status, ['pending', 'approved', 'rejected'])) {
        $errors[] = "Invalid status selected.";
    }

    // ── Check for overlap with existing approved bookings ──
    if (empty($errors) && !empty($start_date) && !empty($end_date)) {
        $overlapStmt = $pdo->prepare("SELECT COUNT(*)
            FROM bookings
            WHERE status = 'approved'
            AND start_date <= :end_date
            AND end_date   >= :start_date
        ");
        $overlapStmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
        $overlap = $overlapStmt->fetchColumn();

        if ($overlap > 0) {
            $errors[] = "The selected dates overlap with an already approved booking. Please choose different dates.";
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO bookings (fullname, email, phone, event_type, guests, notes, status, start_date, end_date)
            VALUES (:fullname, :email, :phone, :event_type, :guests, :notes, :status, :start_date, :end_date)
        ");
        $stmt->execute([
            ':fullname'   => $fullname,
            ':email'      => $email,
            ':phone'      => $phone,
            ':event_type' => $event_type,
            ':guests'     => $guests,
            ':notes'      => $notes,
            ':status'     => $status,
            ':start_date' => $start_date,
            ':end_date'   => $end_date
        ]);

        $_SESSION['success'] = "Booking for <strong>" . htmlspecialchars($fullname) . "</strong> added successfully!";
        $pdo = null;
        header("Location: add_booking.php");
        die();
    }

    $pdo = null;
}

$success = $_SESSION["success"] ?? '';
unset($_SESSION["success"]);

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
    <!-- Flatpickr CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <!-- AOS: Animate on Scroll -->
    <link
        href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css"
        rel="stylesheet" />
    <!-- Manual CSS -->
    <link rel="stylesheet" href="../styles/dashboard.css" />
    <link rel="stylesheet" href="../styles/booking.css" />

    <!-- Page Title -->
    <title>Manage Bookings - Add Booking</title>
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

            <li data-aos="fade-right" class="nav-item dropdown"><a href="#" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#adminsMenu" aria-expanded="false"><i class="bi bi-person-gear"></i> Manage Admins</a>
                <ul class="collapse list-unstyled ps-3" id="adminsMenu">
                    <li><a href="../manage_admin.php" class="nav-link"><i class="bi bi-view-list"></i> View Admins</a></li>
                    <li><a href="#" class="nav-link"><i class="bi bi-person-plus"></i> Add Admin</a></li>
                </ul>
            </li>

            <li data-aos="fade-right" class="nav-item dropdown"><a href="#" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#newsMenu" aria-expanded="false"><i class="bi bi-postcard-heart"></i> Manage Posts</a>
                <ul class="collapse list-unstyled ps-3" id="newsMenu">
                    <li><a href="../manage_post.php" class="nav-link"><i class="bi bi-view-list"></i> View Posts</a></li>
                    <li><a href="add_post.php" class="nav-link"><i class="bi bi-file-earmark-plus"></i> Add Post</a></li>
                </ul>
            </li>

            <li data-aos="fade-right" class="nav-item dropdown"><a href="#" class="nav-link dropdown-toggle active" data-bs-toggle="collapse" data-bs-target="#bookingsMenu" aria-expanded="false"><i class="bi bi-calendar-check"></i> Manage Bookings</a>
                <ul class="collapse list-unstyled ps-3" id="bookingsMenu">
                    <li><a href="../manage_booking.php" class="nav-link"><i class="bi bi-view-list"></i> View Bookings</a></li>
                    <li><a href="add_booking.php" class="nav-link active"><i class="bi bi-calendar-plus"></i> Add Booking</a></li>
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
            <span class="navbar-brand mb-0 h1">Manage Bookings</span>
            <a href="../manage_booking.php" class="btn btn-sm btn-outline-light ms-auto">
                <i class="bi bi-view-list me-1"></i> View All Bookings
            </a>
        </nav>

        <div class="container mt-4">
            <div class="p-4">
                <div class="booking-card">
                    <!-- Header -->
                    <div class="text-center mb-4">
                        <div class="card-icon"><i class="bi bi-calendar-plus-fill"></i></div>
                        <h4 class="text-light">New Booking</h4>
                        <p class="text-muted small">Fill in the details below to add a new booking.</p>
                    </div>

                    <!-- Error / Success messages -->
                    <div class="row">
                        <div class="col-md-8">
                            <!-- Flash Success -->
                            <?php if ($success): ?>
                                <div class="alert alert-success alert-dismissible fade show">
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    <?= $success ?>
                                </div>
                            <?php endif; ?>

                            <!-- Errors -->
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
                        </div>
                        <div class="col-md-4"></div>
                    </div>

                    <!-- ── Form ── -->
                    <form method="POST" action="add_booking.php">

                        <!-- Section: Client Info -->
                        <p class="text-muted small text-uppercase fw-semibold mb-3">
                            <i class="bi bi-person me-1"></i> Client Information
                        </p>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="fullname" class="form-label text-light">Full Name <i class="bi bi-person"></i> <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    id="fullname"
                                    name="fullname"
                                    class="form-control"
                                    placeholder="e.g. John Doe"
                                    value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>"
                                    required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label text-light">Email Address <i class="bi bi-envelope"></i> <span class="text-danger">*</span></label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    class="form-control"
                                    placeholder="e.g. john@example.com"
                                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                    required>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label text-light">Phone Number <i class="bi bi-telephone"></i> <span class="text-danger">*</span></label>
                                <input
                                    type="tel"
                                    id="phone"
                                    name="phone"
                                    class="form-control"
                                    placeholder="e.g. +234 800 000 0000"
                                    value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                                    required>
                            </div>
                        </div>

                        <hr class="section-divider">

                        <!-- Section: Event Details -->
                        <p class="text-muted small text-uppercase fw-semibold mb-3">
                            <i class="bi bi-calendar-event me-1"></i> Event Details
                        </p>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="event_type" class="form-label text-light">Venue / Space <i class="bi bi-geo-alt"></i> <span class="text-danger">*</span></label>
                                <select id="event_type" name="event_type" class="form-select" required>
                                    <option value="" disabled <?= empty($_POST['event_type']) ? 'selected' : '' ?>>Select a space...</option>
                                    <option value="Pier 24 (The Deck)" <?= ($_POST['event_type'] ?? '') === 'Pier 24 (The Deck)'   ? 'selected' : '' ?>>Pier 24 (The Deck)</option>
                                    <option value="The Outdoor Turf" <?= ($_POST['event_type'] ?? '') === 'The Outdoor Turf'     ? 'selected' : '' ?>>The Outdoor Turf</option>
                                    <option value="Both Spaces Combined" <?= ($_POST['event_type'] ?? '') === 'Both Spaces Combined' ? 'selected' : '' ?>>Both Spaces Combined</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="guests" class="form-label text-light">Number of Guests <i class="bi bi-people"></i> <span class="text-danger">*</span></label>
                                <div class="d-flex align-items-center gap-3">
                                    <button type="button" class="guest-btn" id="decreaseGuests">−</button>
                                    <input
                                        type="number"
                                        id="guests"
                                        name="guests"
                                        class="form-control text-center"
                                        style="width:90px;"
                                        value="<?= htmlspecialchars($_POST['guests'] ?? '1') ?>"
                                        min="1"
                                        required>
                                    <button type="button" class="guest-btn" id="increaseGuests">+</button>
                                </div>
                            </div>

                            <!-- Start Date -->
                            <div class="col-md-6">
                                <label for="start_date" class="form-label text-light">Start Date <i class="bi bi-calendar"></i> <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    id="start_date"
                                    name="start_date"
                                    class="form-control"
                                    placeholder="Select start date"
                                    value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>"
                                    autocomplete="off"
                                    required>
                            </div>

                            <!-- End Date -->
                            <div class="col-md-6">
                                <label for="end_date" class="form-label text-light">End Date <i class="bi bi-calendar"></i> <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    id="end_date"
                                    name="end_date"
                                    class="form-control"
                                    placeholder="Select end date"
                                    value="<?= htmlspecialchars($_POST['end_date'] ?? '') ?>"
                                    autocomplete="off"
                                    required>
                            </div>

                            <!-- Date Range Summary -->
                            <div class="col-12">
                                <div id="dateSummary">
                                    <i class="bi bi-calendar-range me-1"></i>
                                    <span id="dateSummaryText"></span>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="status" class="form-label text-light">Booking Status <i class="bi bi-stoplights"></i><span class="text-danger">*</span></label>
                                <select id="status" name="status" class="form-select" required>
                                    <option value="pending" <?= ($_POST['status'] ?? 'pending') === 'pending'  ? 'selected' : '' ?>>🟡 Pending</option>
                                    <option value="approved" <?= ($_POST['status'] ?? '')        === 'approved' ? 'selected' : '' ?>>🟢 Approved</option>
                                    <option value="rejected" <?= ($_POST['status'] ?? '')        === 'rejected' ? 'selected' : '' ?>>🔴 Rejected</option>
                                </select>
                            </div>
                        </div>

                        <hr class="section-divider">

                        <!-- Section: Notes -->
                        <p class="text-muted small text-uppercase fw-semibold mb-3">
                            <i class="bi bi-chat-left-text me-1"></i> Additional Notes
                        </p>

                        <div class="mb-4">
                            <textarea
                                id="notes"
                                name="notes"
                                class="form-control"
                                rows="4"
                                placeholder="Any special requests, setup preferences, or additional info…"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                            <div class="form-text text-muted">Optional — leave blank if not needed.</div>
                        </div>

                        <!-- Buttons -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">
                                <i class="bi bi-calendar-check me-1"></i> Add Booking
                            </button>
                            <button type="reset" class="btn btn-outline-secondary" id="resetBtn">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                            </button>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </main>

</body>

<!-- JS: Bootstrap nd AOS Library -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Flatpickr JS -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<!-- Manual JS -->
<script>
    // ── Blocked dates passed from PHP ──
    const blockedDates = <?= json_encode(array_values($blockedDates)) ?>;
    const today = new Date().toISOString().split('T')[0];
</script>

<script src="../styles/booking.js"></script>
<script src="../styles/script.js"></script>

</html>