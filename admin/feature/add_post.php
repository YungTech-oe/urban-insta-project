<?php
include "../../config/db.php";
include "../../config/session.php";
include "../../config/role_guard.php"; // Include role guard to restrict access to admins and editors
requireAdmin();


// Check if there is a session for the admin on the broswer
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php?error=" . urlencode("Please log in to access the dashboard"));
    die();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $description = trim($_POST["description"] ?? "");

    if (empty($description)) {
        header("Location: add_post.php?error=" . urlencode("Description cannot be empty."));
        die();
    } elseif (!isset($_FILES["media"]) || empty($_FILES["media"]["name"][0])) {
        header("Location: add_post.php?error=" . urlencode("Please select at least one file."));
        die();
    } else {

        $allowedImages = ['image/jpeg', 'image/png', 'image/webp'];
        // $allowedImages = ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'];
        $allowedVideos = ['video/mp4'];
        $maxSize = 100 * 1024 * 1024; // 100MB

        $files = $_FILES["media"];
        $totalFiles = count($files["name"]);
        $successCount = 0;

        for ($i = 0; $i < $totalFiles; $i++) {
            if ($files["error"][$i] !== 0) {
                header("Location: add_post.php?error=" . urlencode(htmlspecialchars($files["name"][$i]) . ' failed to upload.'));
                continue;
            }

            $originalName = pathinfo(basename($files["name"][$i]), PATHINFO_FILENAME);
            $safeName = preg_replace("/[^a-zA-Z0-9_-]/", "_", $originalName);
            $tmpName = $files["tmp_name"][$i];
            $fileSize = $files["size"][$i];
            $fileMime = mime_content_type($tmpName);

            if ($fileSize > $maxSize) {
                header("Location: add_post.php?error=" . urlencode(htmlspecialchars($files["name"][$i]) . " exceeds the limit of 100MB."));
                continue;
            }

            $uniqueId = uniqid('', true);

            $fileName = $uniqueId . "_" . $safeName;

            // Determine type and extension
            if (in_array($fileMime, $allowedImages)) {
                $extensions = [
                    'image/jpeg' => '.jpg',
                    'image/png' => '.png',
                    'image/webp' => '.webp',
                    // 'image/heic' => '.heic',
                    // 'image/heif' => '.heic',
                ];

                $type = "image";
                $fileName .= $extensions[$fileMime];
                $uploadPath = "../../uploads/images/" . $fileName;
                $dbPath = "uploads/images/" . $fileName;
            } elseif (in_array($fileMime, $allowedVideos)) {
                $type = "video";
                $fileName .= '.mp4';
                $uploadPath = "../../uploads/videos/" . $fileName;
                $dbPath = "uploads/videos/" . $fileName;
            } else {
                header("Location: add_post.php?error=" . urlencode(htmlspecialchars($files["name"][$i]) .  " is not supported file format. Use JPG, PNG, WEBP, or MP4."));
                continue;
            }

            // Proceed if valid
            if (empty($message)) {

                // Convert HEIC to JPEG if needed before moving the file
                if ($fileMime === 'image/heic' || $fileMime === 'image/heif') {
                    $imagick = new Imagick($tmpName);
                    $imagick->setImageFormat('jpeg');

                    // Change the path and DB record from HEIC to JPG
                    $uploadPath = str_replace('.heic', '.jpg', $uploadPath);
                    $dbPath = str_replace('.heic', '.jpg', $dbPath);

                    $imagick->writeImage($uploadPath);
                    $imagick->destroy();
                    $uploaded = true;
                } else {
                    $uploaded = move_uploaded_file($tmpName, $uploadPath);
                }
                // Save to database if file was successfully moved
                if ($uploaded) {

                    $sql = "INSERT INTO posts (type, media, description) 
                            VALUES (:type, :media, :description)";

                    $uploadStmt = $pdo->prepare($sql);
                    $uploadStmt->execute([
                        ':type' => $type,
                        ':media' => $dbPath,
                        ':description' => $description
                    ]);

                    $successCount++;
                } else {
                    header("Location: add_post.php?error=" . urlencode(htmlspecialchars($files["name"][$i]) . " failed to save file. Please check folder permissions."));
                }
            }
        }
        if ($successCount > 0) {
            header("Location: add_post.php?success=" . urlencode("{$successCount} file(s) uploaded successfully!"));
        }
    }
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
    <title>Manage Posts - Add Post</title>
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
            <li data-aos="fade-right" class="nav-item dropdown"><a href="manage_admins.php" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#adminsMenu" aria-expanded="false"><i class="bi bi-person-gear"></i> Manage Admins</a>
                <ul class="collapse list-unstyled ps-3" id="adminsMenu">
                    <li><a href="../manage_admin.php" class="nav-link"><i class="bi bi-view-list"></i> View Admins</a></li>
                    <li><a href="add_admin.php" class="nav-link"><i class="bi bi-person-plus"></i> Add Admin</a></li>
                </ul>
            </li>

            <li data-aos="fade-right" class="nav-item dropdown"><a href="#" class="nav-link dropdown-toggle" data-bs-toggle="collapse" data-bs-target="#newsMenu" aria-expanded="false"><i class="bi bi-postcard-heart"></i> Manage Posts</a>
                <ul class="collapse list-unstyled ps-3" id="newsMenu">
                    <li><a href="../manage_post.php" class="nav-link"><i class="bi bi-view-list"></i> View Posts</a></li>
                    <li><a href="#" class="nav-link active"><i class="bi bi-file-earmark-plus"></i> Add Post</a></li>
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
            <span class="navbar-brand mb-0 h1">Manage Posts</span>
        </nav>

        <!-- Page Content -->
        <div class="container mt-4">
            <div class="card shadow-sm p-4">
                <h4 class="mb-3">Add New Post</h4>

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

                <!-- upload New Post Form -->
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea
                            class="form-control"
                            id="description"
                            name="description"
                            placeholder="Write caption (shared across all uploaded files)..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="mediaInput" class="form-label">Media Files</label>
                        <input
                            class="form-control"
                            type="file"
                            name="media[]"
                            id="mediaInput"
                            accept="image/jpeg,image/png,image/webp,video/mp4" multiple>
                    </div>

                    <p class="file-hint">💡 Hold Ctrl (Windows) or Cmd (Mac) to select multiple files at once.</p>

                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Upload Post
                    </button>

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
<script src="../styles/script.js"></script>

</html>