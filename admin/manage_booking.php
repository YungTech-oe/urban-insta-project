<?php
include "../config/db.php";
include "../config/session.php";
include "../config/role_guard.php";
requireEditorSame();

// Check if there is a session for the admin on the broswer
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php?error=" . urlencode("Please login first."));
    die();
}

$errors = [];

// ══════════════════════════════
// HANDLE DELETE
// ══════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $bookingId = intval($_POST['booking_id'] ?? 0);
    if ($bookingId > 0) {
        $deleteStmt = $pdo->prepare("DELETE FROM bookings WHERE id = :id");
        $deleteStmt->execute([':id' => $bookingId]);
        $_SESSION["success"] = "Booking deleted successfully!";
    } else {
        $_SESSION["error"] = "Invalid booking ID.";
    }
    header("Location: manage_booking.php");
    die();
}


// ══════════════════════════════
// HANDLE STATUS UPDATE
// ══════════════════════════════
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? '') === "status") {
    $bookingId = intval($_POST["booking_id"] ?? 0);
    $newStatus = trim($_POST["status"] ?? '');

    if ($bookingId > 0 && in_array($newStatus, ['pending', 'approved', 'rejected'])) {
        $updateStmt = $pdo->prepare("UPDATE bookings SET status = :status WHERE id = :id");
        $updateStmt->execute([':status' => $newStatus, ':id' => $bookingId]);

        $_SESSION["success"] = "Booking status updated successfully!";
    } else {
        $_SESSION["error"] = "Invalid booking ID or status.";
    }
    header("Location: manage_booking.php");
    die();
}

// ══════════════════════════════
// HANDLE EDIT
// ══════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    # Extract and validate form data
    $bookingId = intval($_POST['booking_id'] ?? 0);
    $fullname    = trim($_POST['fullname']    ?? '');
    $email       = trim($_POST['email']       ?? '');
    $phone       = trim($_POST['phone']       ?? '');
    $event_type  = trim($_POST['event_type']  ?? '');
    $guests      = intval($_POST['guests']    ?? 0);
    $notes       = trim($_POST['notes']       ?? '');
    $status      = trim($_POST['status']      ?? 'pending');
    $start_date  = trim($_POST['start_date']  ?? '');
    $end_date    = trim($_POST['end_date']    ?? '');

    if (empty($fullname)) {
        $errors[] = "Full name is required.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "A valid email address is required.";
    }
    if (empty($phone) || !preg_match('/^\+?[0-9\s\-]+$/', $phone)) {
        $errors[] = "A valid phone number is required.";
    }
    if (empty($event_type)) {
        $errors[] = "Venue / Space is required.";
    }
    if ($guests <= 0) {
        $errors[] = "Number of guests must be greater than zero.";
    }
    if (empty($start_date) || empty($end_date)) {
        $errors[] = "Start and end dates are required.";
    } elseif (strtotime($end_date) < strtotime($start_date)) {
        $errors[] = "End date cannot be earlier than start date.";
    }

    if (empty($errors) && $bookingId > 0) {
        $updateStmt = $pdo->prepare("UPDATE bookings SET fullname = :fullname, email = :email, phone = :phone, event_type = :event_type, guests = :guests, notes = :notes, status = :status, start_date = :start_date, end_date = :end_date WHERE id = :id");
        $updated = $updateStmt->execute([
            ':fullname' => $fullname,
            ':email' => $email,
            ':phone' => $phone,
            ':event_type' => $event_type,
            ':guests' => $guests,
            ':notes' => $notes,
            ':status' => $status,
            ':start_date' => $start_date,
            ':end_date' => $end_date,
            ':id' => $bookingId
        ]);

        if ($updated) {
            $_SESSION["success"] = "Booking for <strong>" . htmlspecialchars($fullname) . "</strong> updated successfully!";
        } else {
            $_SESSION["error"] = "Failed to update booking.";
        }
        header("Location: manage_booking.php");
        die();
    }
}

// ══════════════════════════════
// FILTER & SEARCH
// ══════════════════════════════
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');

$where = "WHERE 1=1";
$params = [];

if ($search !== '') {
    $where .= " AND (fullname LIKE :search OR email LIKE :search)";
    $params[':search'] = "%$search%";
}

if (in_array($statusFilter, ['pending', 'approved', 'rejected'])) {
    $where .= " AND status = :status";
    $params[':status'] = $statusFilter;
}

if ($dateFrom !== '') {
    $where .= " AND start_date >= :date_from";
    $params[':date_from'] = $dateFrom;
}
if ($dateTo !== '') {
    $where .= " AND start_date <= :date_to";
    $params[':date_to'] = $dateTo;
}

// --- Pagination Setup ---
$perPage = 12;
$currentPage = max(1, intval($_GET['page'] ?? 1));
$offset = ($currentPage - 1) * $perPage;

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings $where");
$countStmt->execute($params);
$totalBookings = $countStmt->fetchColumn();
$totalPages = max(1, ceil($totalBookings / $perPage));

$params[':limit'] = $perPage;
$params[':offset'] = $offset;

$stmt = $pdo->prepare("SELECT * FROM bookings $where ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
foreach ($params as $key => $val) {
    if ($key === ':limit' || $key === ':offset') {
        $stmt->bindValue($key, $val, PDO::PARAM_INT);
    } else {
        $stmt->bindValue($key, $val, PDO::PARAM_STR);
    }
}
$stmt->execute();
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Summary counts ---
$countByStatus = $pdo->query("SELECT status, COUNT(*) as total FROM bookings GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalPending = $countByStatus['pending'] ?? 0;
$totalApproved = $countByStatus['approved'] ?? 0;
$totalRejected = $countByStatus['rejected'] ?? 0;

$pdo = null; // close connection

$success = $_SESSION["success"] ?? '';
unset($_SESSION["success"]);
$error = $_SESSION["error"] ?? '';
unset($_SESSION["error"]);

// -- Helper: date range display
function formatDateRange($start, $end)
{
    $s      = new DateTime($start);
    $e      = new DateTime($end);
    $nights = $s->diff($e)->days;
    $days   = $nights + 1;
    return $s->format('d M Y') . ' → ' . $e->format('d M Y') . ' · ' . $days . 'd / ' . $nights . 'n';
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

    <!-- Flatpickr CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <!-- AOS: Animate on Scroll -->
    <link
        href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css"
        rel="stylesheet" />
    <!-- Manual CSS -->
    <link rel="stylesheet" href="styles/dashboard.css" />
    <link rel="stylesheet" href="styles/viewbooking.css" />

    <!-- Page Title -->
    <title>AdminPanel - Manage Bookings</title>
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
                <li data-aos="fade-right" class="nav-item dropdown"><a href="manage_admins.php" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#adminsMenu" aria-expanded="false"><i class="bi bi-person-gear"></i> Manage Admins</a>
                    <ul class="collapse list-unstyled ps-3" id="adminsMenu">
                        <li><a href="manage_admin.php" class="nav-link"><i class="bi bi-view-list"></i> View Admins</a></li>
                        <li><a href="feature/add_admin.php" class="nav-link"><i class="bi bi-person-plus"></i> Add Admin</a></li>
                    </ul>
                </li>

                <li data-aos="fade-right" class="nav-item dropdown"><a href="#" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#newsMenu" aria-expanded="false"><i class="bi bi-postcard-heart"></i> Manage Posts</a>
                    <ul class="collapse list-unstyled ps-3" id="newsMenu">
                        <li><a href="manage_post.php" class="nav-link"><i class="bi bi-view-list"></i> View Posts</a></li>
                        <li><a href="feature/add_post.php" class="nav-link"><i class="bi bi-file-earmark-plus"></i> Add Post</a></li>
                    </ul>
                </li>

                <li data-aos="fade-right" class="nav-item dropdown"><a href="#" class="nav-link dropdown-toggle active" data-bs-toggle="collapse" data-bs-target="#bookingsMenu" aria-expanded="false"><i class="bi bi-calendar-check"></i> Manage Bookings</a>
                    <ul class="collapse list-unstyled ps-3" id="bookingsMenu">
                        <li><a href="manage_booking.php" class="nav-link active"><i class="bi bi-view-list"></i> View Bookings</a></li>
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
                <span class="navbar-brand mb-0 h1">Manage Bookings</span>
            </nav>

            <!-- Page Content -->
            <div class="row mt-3">

                <div class="row">

                    <!-- ERRORS / SUCCESS -->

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
                                    <?php foreach ($errors as $e): ?>
                                        <li><?= htmlspecialchars($e) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4"></div>
                </div>

                <!-- ========== Summary Stats ========== -->
                <div class="row g-3 mb-4">

                    <!-- Pending Status -->
                    <div class="col-6 col-md-4" data-aos="fade-up" data-aos-delay="0">
                        <div class="stat-card">
                            <div class="stat-icon text-warning">🟡</div>
                            <div>
                                <div class="stat-num"><?= $totalPending ?></div>
                                <div class="stat-label">Pending</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-6 col-md-4" data-aos="fade-up" data-aos-delay="100">
                        <div class="stat-card">
                            <div class="stat-icon text-success">🟢</div>
                            <div>
                                <div class="stat-num"><?= $totalApproved ?></div>
                                <div class="stat-label">Approved</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-6 col-md-4" data-aos="fade-up" data-aos-delay="200">
                        <div class="stat-card">
                            <div class="stat-icon text-danger">🔴</div>
                            <div>
                                <div class="stat-num"><?= $totalRejected ?></div>
                                <div class="stat-label">Rejected</div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- ── Filter Bar ── -->
                <form method="GET" class="filter-bar row g-2 mb-4 align-items-end">

                    <!-- Search -->
                    <div class="col-md-3">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Name or email…" value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="col-md-2">
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="pending" <?= $statusFilter === 'pending'  ? 'selected' : '' ?>>🟡 Pending</option>
                            <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>🟢 Approved</option>
                            <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>🔴 Rejected</option>
                        </select>
                    </div>

                    <!-- Date From -->
                    <div class="col-md-2">
                        <input type="text" id="filter_date_from" name="date_from" class="form-control" placeholder="From date" value="<?= htmlspecialchars($dateFrom) ?>" autocomplete="off">
                    </div>

                    <!-- Date To -->
                    <div class="col-md-2">
                        <input type="text" id="filter_date_to" name="date_to" class="form-control" placeholder="To date" value="<?= htmlspecialchars($dateTo) ?>" autocomplete="off">
                    </div>

                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="manage_booking.php" class="btn btn-outline-secondary ms-1">Reset</a>
                    </div>
                    <div class="col-auto ms-auto text-muted small align-self-center">
                        <?= $totalBookings ?> booking<?= $totalBookings !== 1 ? 's' : '' ?> found
                    </div>
                </form>

                <!-- ── Booking Cards Grid ── -->
                <?php if (empty($bookings)): ?>
                    <div class="empty-state">
                        <i class="bi bi-calendar-x text-secondary"></i>
                        <h5>No bookings found</h5>
                        <p>Try adjusting your filters or <a href="feature/add_booking.php">add a new booking</a>.</p>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($bookings as $index => $b): ?>
                            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= min($index * 50, 400) ?>">
                                <div class="booking-card-item">
                                    <!-- Status strip on left edge -->
                                    <div class="status-strip strip-<?= $b['status'] ?>"></div>

                                    <div class="ps-2">
                                        <!-- Client name + status badge -->
                                        <div class="d-flex justify-content-between align-items-start mb-1">
                                            <div class="client-name"><?= htmlspecialchars($b['fullname']) ?></div>
                                            <span class="status-badge badge-<?= $b['status'] ?>">
                                                <?= $b['status'] === 'pending' ? '🟡' : ($b['status'] === 'approved' ? '🟢' : '🔴') ?>
                                                <?= ucfirst($b['status']) ?>
                                            </span>
                                        </div>

                                        <!-- Contact info -->
                                        <div class="client-meta">
                                            <i class="bi bi-envelope me-1"></i><?= htmlspecialchars($b['email']) ?>
                                        </div>
                                        <div class="client-meta mb-1">
                                            <i class="bi bi-telephone me-1"></i><?= htmlspecialchars($b['phone']) ?>
                                        </div>

                                        <!-- Date range pill -->
                                        <div class="date-range">
                                            <i class="bi bi-calendar-range me-1"></i>
                                            <?= formatDateRange($b['start_date'], $b['end_date']) ?>
                                        </div>

                                        <!-- Venue + guests -->
                                        <div class="d-flex gap-2 flex-wrap mb-2">
                                            <span class="venue-badge"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($b['event_type']) ?></span>
                                            <span class="venue-badge"><i class="bi bi-people me-1"></i><?= $b['guests'] ?> guests</span>
                                        </div>

                                        <?php if (!empty($b['notes'])): ?>
                                            <div class="client-meta fst-italic mb-2" style="font-size:.73rem;">
                                                <i class="bi bi-chat-left-text me-1"></i>
                                                <?= htmlspecialchars(mb_strimwidth($b['notes'], 0, 60, '…')) ?>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Action Buttons -->
                                        <div class="action-btns">
                                            <button class="btn btn-sm btn-outline-warning flex-fill btn-status"
                                                data-id="<?= $b['id'] ?>"
                                                data-status="<?= $b['status'] ?>"
                                                title="Change Status">
                                                <i class="bi bi-arrow-repeat"></i> Status
                                            </button>
                                            <button class="btn btn-sm btn-outline-light flex-fill btn-edit"
                                                data-id="<?= $b['id'] ?>"
                                                data-fullname="<?= htmlspecialchars($b['fullname'], ENT_QUOTES) ?>"
                                                data-email="<?= htmlspecialchars($b['email'], ENT_QUOTES) ?>"
                                                data-phone="<?= htmlspecialchars($b['phone'], ENT_QUOTES) ?>"
                                                data-event_type="<?= htmlspecialchars($b['event_type'], ENT_QUOTES) ?>"
                                                data-start_date="<?= $b['start_date'] ?>"
                                                data-end_date="<?= $b['end_date'] ?>"
                                                data-guests="<?= $b['guests'] ?>"
                                                data-notes="<?= htmlspecialchars($b['notes'], ENT_QUOTES) ?>"
                                                data-status="<?= $b['status'] ?>"
                                                title="Edit">
                                                <i class="bi bi-pencil-fill"></i> Edit
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger flex-fill btn-delete"
                                                data-id="<?= $b['id'] ?>"
                                                data-name="<?= htmlspecialchars($b['fullname'], ENT_QUOTES) ?>"
                                                title="Delete">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- ── Pagination ── -->
                    <?php if ($totalPages > 1): ?>
                        <nav class="mt-4">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $currentPage - 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>">
                                        <i class="bi bi-chevron-left"></i>
                                    </a>
                                </li>
                                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                    <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>">
                                            <?= $p ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $currentPage + 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>">
                                        <i class="bi bi-chevron-right"></i>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- End of content -->
            </div>
    </div>
    </main>
    </div>

    <!-- ════════════ STATUS MODAL ════════════ -->
    <div class="modal fade" id="statusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-arrow-repeat me-2"></i>Change Status</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="manage_booking.php">
                    <input type="hidden" name="action" value="status">
                    <input type="hidden" name="booking_id" id="statusBookingId">
                    <div class="modal-body">
                        <label class="form-label">Select new status</label>
                        <select name="status" id="statusSelect" class="form-select">
                            <option value="pending">🟡 Pending</option>
                            <option value="approved">🟢 Approved</option>
                            <option value="rejected">🔴 Rejected</option>
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- ════════════ EDIT MODAL ════════════ -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Booking</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="manage_booking.php">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="booking_id" id="editBookingId">
                    <div class="modal-body">

                        <p class="section-label mb-2"><i class="bi bi-person me-1"></i> Client Information</p>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="fullname" id="editFullname" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" id="editEmail" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" id="editPhone" class="form-control">
                            </div>
                        </div>

                        <hr style="border-color:#333;">
                        <p class="section-label mb-2"><i class="bi bi-calendar-event me-1"></i> Event Details</p>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Venue / Space</label>
                                <select name="event_type" id="editEventType" class="form-select">
                                    <option value="Pier 24 (The Deck)">Pier 24 (The Deck)</option>
                                    <option value="The Outdoor Turf">The Outdoor Turf</option>
                                    <option value="Both Spaces Combined">Both Spaces Combined</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Number of Guests</label>
                                <input type="number" name="guests" id="editGuests" class="form-control" min="1">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Start Date</label>
                                <input type="text" name="start_date" id="editStartDate" class="form-control" autocomplete="off">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">End Date</label>
                                <input type="text" name="end_date" id="editEndDate" class="form-control" autocomplete="off">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <select name="status" id="editStatus" class="form-select">
                                    <option value="pending">🟡 Pending</option>
                                    <option value="approved">🟢 Approved</option>
                                    <option value="rejected">🔴 Rejected</option>
                                </select>
                            </div>
                        </div>

                        <hr style="border-color:#333;">
                        <p class="section-label mb-2"><i class="bi bi-chat-left-text me-1"></i> Notes</p>
                        <textarea name="notes" id="editNotes" class="form-control" rows="3" placeholder="Additional notes…"></textarea>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- ════════════ DELETE MODAL ════════════ -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-danger">
                <div class="modal-header border-danger">
                    <h5 class="modal-title text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Delete Booking</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to permanently delete the booking for:</p>
                    <p class="fw-bold text-white" id="deleteClientName"></p>
                    <p class="text-danger small"><i class="bi bi-exclamation-circle me-1"></i>This action cannot be undone.</p>
                </div>
                <div class="modal-footer border-secondary">
                    <form method="POST" action="manage_booking.php">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="booking_id" id="deleteBookingId">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger"><i class="bi bi-trash-fill me-1"></i> Yes, Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</body>

<!-- JS: Bootstrap nd AOS Library -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Flatpickr JS -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<!-- Manual JS -->
<script src="styles/viewbooking.js"></script>
<script src="styles/script.js"></script>

</html>