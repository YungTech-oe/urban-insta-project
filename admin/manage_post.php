<?php
include "../config/db.php";
include "../config/session.php";
include "../config/role_guard.php";
requireEditorSame();

// Check if there is a session for the admin on the broswer
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php?error=" . urlencode("Please log in to access the dashboard"));
    die();
}

// Delete Posts:
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['post_id'])) {
    $post_id = intval($_POST['post_id'] ?? 0);

    // Implement delete logic here
    if ($post_id > 0) {
        $stmt = $pdo->prepare("SELECT media FROM posts WHERE id = :id");
        $stmt->execute(['id' => $post_id]);

        // Check  if the row exists before deletion
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $filePath = $_SERVER['DOCUMENT_ROOT'] . "/uploads/" . $row['media'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        // Delete the post from the database
        $stmt = $pdo->prepare("DELETE FROM posts WHERE id = :id");
        $delete = $stmt->execute(['id' => $post_id]);
        header("Location: manage_post.php?success=" . urlencode("Post deleted successfully"));
        die();

        if (!$delete) {
            header("Location: manage_post.php?error=" . urlencode("Failed to delete post"));
            die();
        }
    }
}

// Edit Posts:
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'edit') {

    // Sanitize and validate input
    $post_id = intval($_POST['post_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    // Check if post ID is valid and description is not empty before updating
    if ($post_id > 0 && !empty($description)) {
        $stmt = $pdo->prepare("UPDATE posts SET description = :description WHERE id = :id");
        $update = $stmt->execute(['description' => $description, 'id' => $post_id]);

        if ($update) {
            header("Location: manage_post.php?success=" . urlencode("Post updated successfully"));
            die();
        } else {
            header("Location: manage_post.php?error=" . urlencode("Failed to update post"));
            die();
        }
    } else {
        header("Location: manage_post.php?error=" . urlencode("Invalid post ID or empty description"));
        die();
    }
}

// Paginate Posts:
$postsPerPage = 12;
$currentPage = max(1, intval($_GET['page'] ?? 1));
$offset = ($currentPage - 1) * $postsPerPage;

// Search functionality:
$search = trim($_GET['search'] ?? '');
$typeFilter = $_GET['type'] ?? '';

$where = "WHERE 1=1";
$params = [];

if ($search !== '') {
    $where .= " AND description LIKE :search";
    $params[':search'] = "%$search%";
}
if (in_array($typeFilter, ['image', 'video'])) {
    $where .= " AND type = :type";
    $params[':type'] = $typeFilter;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM posts $where");
$countStmt->execute($params);
$totalPosts = $countStmt->fetchColumn();
$totalPages = max(1, ceil($totalPosts / $postsPerPage));

$params['limit'] = $postsPerPage;
$params['offset'] = $offset;

$stmt = $pdo->prepare("SELECT * FROM posts $where ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
$pdo = null; // Close the database connection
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
    <link rel="stylesheet" href="styles/dashboard.css" />
    <link rel="stylesheet" href="styles/view.css" />

    <!-- Page Title -->
    <title>Manage Posts - Add Post</title>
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
                <li data-aos="fade-left"><a href="index.php" class="nav-link active"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li data-aos="fade-right" class="nav-item dropdown"><a href="#" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#adminsMenu" aria-expanded="false"><i class="bi bi-person-gear"></i> Manage Admins</a>
                    <ul class="collapse list-unstyled ps-3" id="adminsMenu">
                        <li><a href="manage_admin.php" class="nav-link"><i class="bi bi-view-list"></i> View Admins</a></li>
                        <li><a href="feature/add_admin.php" class="nav-link"><i class="bi bi-person-plus"></i> Add Admin</a></li>
                    </ul>
                </li>
                <li data-aos="fade-right" class="nav-item dropdown"><a href="manage_post.php" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#newsMenu" aria-expanded="false"><i class="bi bi-postcard-heart"></i> Manage Posts</a>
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
                <span class="navbar-brand mb-0 h1">View Posts</span>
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
            </div>

            <!-- Filter Options -->
            <form method="GET" class="row g-2 mb-4 align-items-center">
                <div class="col-md-5">
                    <div class="input-group shadow-sm">
                        <span class="input-group-text bg-light border-secondary text-dark">
                            <i class="bi bi-search"></i>
                        </span>
                        <input
                            type="text"
                            name="search"
                            class="form-control bg-light border-secondary text-dark"
                            placeholder="Search by caption…"
                            value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="type" class="form-select bg-light border-secondary text-dark shadow-sm">
                        <option value="">All Types</option>
                        <option value="image" <?= $typeFilter === 'image' ? 'selected' : '' ?>>Images Only</option>
                        <option value="video" <?= $typeFilter === 'video' ? 'selected' : '' ?>>Videos Only</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary shadow-sm">Filter</button>
                    <a href="manage_post.php" class="btn btn-outline-secondary ms-1 shadow-sm">Reset</a>
                </div>
                <div class="col-auto ms-auto text-muted small">
                    <?= $totalPosts ?> post<?= $totalPosts !== 1 ? 's' : '' ?> found
                </div>
            </form>


            <!-- ==== Post Grid ==== -->
            <!-- If no posts found -->
            <?php if (empty($posts)): ?>
                <div class="empty-state">
                    <i class="bi bi-images text-secondary"></i>
                    <h5>No posts found</h5>
                    <p>Try adjusting your search or <a href="feature/add_post.php">add a new post</a>.</p>
                </div>

                <!-- If posts are found -->
            <?php else: ?>
                <div class="post-grid">
                    <?php foreach ($posts as $index => $post): ?>
                        <div class="post-card" data-aos="fade-up" data-aos-delay="<?= min($index * 50, 400) ?>">

                            <!-- Type Badge -->
                            <span class="badge-type badge <?= $post['type'] === 'image' ? 'bg-primary' : 'bg-danger' ?>">
                                <i class="bi bi-<?= $post['type'] === 'image' ? 'image' : 'camera-video' ?>"></i>
                                <?= ucfirst($post['type']) ?>
                            </span>

                            <!-- Likes -->
                            <span class="likes-badge">❤️ <?= number_format($post['likes'] ?? 0) ?></span>

                            <!-- Thumbnail -->
                            <?php if ($post['type'] === 'image'): ?>
                                <img
                                    src="/urbaninsta/<?= htmlspecialchars($post['media']) ?>"
                                    alt="Post thumbnail"
                                    class="thumb"
                                    loading="lazy"> <!-- Lazy loading for better performance -->
                            <?php else: ?>
                                <video
                                    src="/urbaninsta/<?= htmlspecialchars($post['media']) ?>"
                                    class="video-thumb"
                                    muted
                                    preload="metadata"></video>
                            <?php endif; ?>

                            <!-- Hover Overlay Buttons -->
                            <div class="overlay">
                                <button
                                    class="btn btn-sm btn-light btn-edit w-50"
                                    data-id="<?= $post['id'] ?>"
                                    data-description="<?= htmlspecialchars($post['description'], ENT_QUOTES) ?>"
                                    data-src="/urbaninsta/<?= htmlspecialchars($post['media']) ?>"
                                    data-type="<?= $post['type'] ?>"
                                    title="Edit">
                                    <i class="bi bi-pencil-fill"></i> Edit
                                </button>
                                <button
                                    class="btn btn-sm btn-danger btn-delete w-50"
                                    data-id="<?= $post['id'] ?>"
                                    data-caption="<?= htmlspecialchars(mb_strimwidth($post['description'], 0, 60, '…'), ENT_QUOTES) ?>"
                                    title="Delete">
                                    <i class="bi bi-trash-fill"></i> Delete
                                </button>
                            </div>

                            <!-- Caption strip -->
                            <div class="caption" title="<?= htmlspecialchars($post['description']) ?>">
                                <?= htmlspecialchars($post['description']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>


                <!-- ── Pagination ── -->
                <?php if ($totalPages > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?page=<?= $currentPage - 1 ?>&search=<?= urlencode($search) ?>&type=<?= urlencode($typeFilter) ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                                    <a class="page-link" href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&type=<?= urlencode($typeFilter) ?>">
                                        <?= $p ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?page=<?= $currentPage + 1 ?>&search=<?= urlencode($search) ?>&type=<?= urlencode($typeFilter) ?>">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>

    <!-- ====== Edit Modal ====== -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-dark text-light border-secondary">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Post</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="post_id" id="editPostId">
                    <div class="modal-body">
                        <!-- Media Preview -->
                        <div id="previewMedia" class="mb-3 text-center"></div>
                        <!-- Caption textarea -->
                        <label for="editDescription" class="form-label fw-semibold">Caption / Description</label>
                        <textarea
                            id="editDescription"
                            name="description"
                            class="form-control bg-secondary text-light border-0"
                            rows="4"
                            placeholder="Enter caption…"
                            required></textarea>
                        <div class="form-text text-muted mt-1">
                            <i class="bi bi-info-circle"></i> Only the caption can be edited. To change the media file, delete this post and upload a new one.
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i>Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- ════════════ DELETE CONFIRM MODAL ════════════ -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark text-light border-danger">
                <div class="modal-header border-danger">
                    <h5 class="modal-title text-danger" id="deleteModalLabel">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>Delete Post
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to permanently delete this post?</p>
                    <blockquote class="blockquote border-start border-danger ps-3">
                        <p id="deleteCaption" class="mb-0 fst-italic text-muted small"></p>
                    </blockquote>
                    <p class="text-danger mt-3 small"><i class="bi bi-exclamation-circle"></i> This action cannot be undone. The media file will also be removed from the server.</p>
                </div>
                <div class="modal-footer border-secondary">
                    <form method="POST">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="post_id" id="deletePostId">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="confirmDeleteBtn" class="btn btn-danger">
                            <i class="bi bi-trash-fill me-1"></i>Yes, Delete
                        </button>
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

<!-- Manual JS -->
<script src="styles/script.js"></script>

</html>