<?php
include "../config/db.php";

$messages = [];
// $messageType = "success"; // success or error

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $description = trim($_POST["description"] ?? "");

    if (empty($description)) {
        $messages[] = ["type" => "error", "text" => "Description cannot be empty."];
        // $messageType = "error"; // Set message type to error.
    } elseif (!isset($_FILES["media"]) || empty($_FILES["media"]["name"][0])) {
        $messages[] = ["type" => "error", "text" => "Please select at least one file."];
        // $messageType = "error";
    } else {

        $allowedImages = ['image/jpeg', 'image/png', 'image/webp'];
        $allowedVideos = ['video/mp4'];
        $maxSize = 100 * 1024 * 1024; // 100MB

        $files = $_FILES["media"];
        $totalFiles = count($files["name"]);
        $successCount = 0;

        for ($i = 0; $i < $totalFiles; $i++) {
            if ($files["error"][$i] !== 0) {
                $messages[] = ["type" => "error", "text" => htmlspecialchars($files["name"][$i]) . ' failed to upload.'];
                // $messageType = "error";
                continue;
            }

            $originalName = pathinfo(basename($files["name"][$i]), PATHINFO_FILENAME);
            $safeName = preg_replace("/[^a-zA-Z0-9_-]/", "_", $originalName);
            $tmpName = $files["tmp_name"][$i];
            $fileSize = $files["size"][$i];
            $fileMime = mime_content_type($tmpName);

            if ($fileSize > $maxSize) {
                $messages[] = ["type" => "error", "text" => htmlspecialchars($files["name"][$i]) . " exceeds the limit of 100MB."];
                // $messageType = "error";
                continue;
            }

            $uniqueId = uniqid('', true);

            $fileName = $uniqueId . "_" . $safeName;

            // Determine type and extension
            if (in_array($fileMime, $allowedImages)) {
                $extensions = [
                    'image/jpeg' => '.jpg',
                    'image/png' => '.png',
                    'image/webp' => '.webp'
                ];

                $type = "image";
                $fileName .= $extensions[$fileMime];
                $uploadPath = $_SERVER['DOCUMENT_ROOT'] . "/urban-insta/uploads/images/" . $fileName;
                $dbPath = "uploads/images/" . $fileName;
            } elseif (in_array($fileMime, $allowedVideos)) {
                $type = "video";
                $fileName .= '.mp4';
                $uploadPath = $_SERVER['DOCUMENT_ROOT'] . "/urban-insta/uploads/videos/" . $fileName;
                $dbPath = "uploads/videos/" . $fileName;
            } else {
                $messages[] = ["type" => "error", "text" => htmlspecialchars($files["name"][$i]) .  " is not supported file format. Use JPG, PNG, WEBP, or MP4."];
                // $messageType = "error";
                continue;
            }

            // Proceed if valid
            if (empty($message)) {

                if (move_uploaded_file($tmpName, $uploadPath)) {

                    $sql = "INSERT INTO posts (type, media, description) 
                        VALUES (:type, :media, :description)";

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':type' => $type,
                        ':media' => $dbPath,
                        ':description' => $description
                    ]);

                    $successCount++;
                } else {
                    $messages[] = ["type" => "error", "text" => htmlspecialchars($files["name"][$i]) . " failed to save file. Please check folder permissions."];
                    // $messageType = "error";
                }
            }
        }
        if ($successCount > 0) {
            $messages[] = ["type" => "success", "text" => "{$successCount} file(s) uploaded successfully!"];
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- SEO Sections -->
    <meta name="author" content="Ogah Emmanuel" />
    <meta
        name="description"
        content="Urban Garden is a luxurious, multipurpose outdoor event venue in the prime central area of Ikoyi, Lagos(specifically 24/26 Alexander, Ikoyi). It offers two distinct but complementary spaces: Pier 24(The Deck) and The Outdoor Turf." />
    <meta name="keywords" content="HTML, CSS, PHP, JAVASCRIPT" />

    <!-- CSS LINK -->
    <link rel="stylesheet" href="styles/admin.css" />

    <title>Upload Post</title>
</head>

<body>
    <h2>Upload New Post</h2>

    <!-- Message Container -->
    <?php if ($messages): ?>
        <?php foreach ($messages as $msg): ?>
            <div class="message <?= $msg['type'] ?>">
                <?= htmlspecialchars($msg['text']) ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div id="previewContainer"></div>

    <!-- Upload Form -->
    <form method="POST" enctype="multipart/form-data">

        <textarea
            name="description"
            placeholder="Write caption (shared across all uploaded files)..."
            required></textarea>

        <input
            type="file"
            name="media[]"
            id="mediaInput"
            accept="image/jpeg,image/png,image/webp,video/mp4" multiple
            required>

        <p class="file-hint">💡 Hold Ctrl (Windows) or Cmd (Mac) to select multiple files at once.</p>

        <button type="submit">
            Upload Post
        </button>

    </form>

    <script>
        const input = document.getElementById("mediaInput");
        const previewContainer = document.getElementById("previewContainer");

        input.addEventListener("change", () => {
            previewContainer.innerHTML = "";
            Array.from(input.files).forEach((file) => {
                const item = document.createElement("div");
                item.classList.add("preview-item");
                const url = URL.createObjectURL(file);
                const shortName = file.name.length > 14 ? file.name.slice(0, 12) + "…" : file.name;
                if (file.type.startsWith("image/")) {
                    item.innerHTML = `<img src="${url}" alt="preview"><span class="file-label">${shortName}</span>`;
                } else {
                    item.innerHTML = `<video src="${url}" muted></video><span class="file-label">🎬 ${shortName}</span>`;
                }
                previewContainer.appendChild(item);
            });
        });
    </script>
</body>

</html>