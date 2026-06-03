<?php
// include "db.php";
include "config/db.php";

// connect to database and fetch posts
$sql = "SELECT * FROM posts ORDER BY created_at DESC;";
$stmt = $pdo->prepare($sql);
$stmt->execute();

// fetch posts as associative array
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Urban Garden Insta</title>
  <link rel="stylesheet" href="style.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>
  <div class="header">
    <div class="logo">
      <a href="index.php">
        <img src="assets/images/urbangarden_logo.png" alt="Site Logo">
      </a>
    </div>
    <h2 class="title">Pier24 & Garden Insta!</h2>

    <div class="header-links">
      <a href="#"
        target="_blank"
        rel="noopener noreferrer"
        title="DM us on Instagram" disable>
        <i class="fab fa-instagram"></i>
      </a>
      <a href="#"
        target="_blank"
        rel="noopener noreferrer"
        title="Follow us on Facebook">
        <i class="fab fa-facebook"></i>
      </a>
      <a href="#"
        target="_blank"
        rel="noopener noreferrer"
        title="Follow us on TikTok">
        <i class="fab fa-tiktok"></i>
      </a>
      <a href="https://wa.me/2349126334061"
        target="_blank"
        rel="noopener noreferrer"
        title="Chat with us on WhatsApp">
        <i class="fab fa-whatsapp"></i>
      </a>
    </div>
  </div>

  <!-- GRID -->
  <div class="grid" id="postGrid">
    <!-- Posts will go here -->
    <?php foreach ($posts as $post) : ?>

      <!-- Grid Item -->
      <div
        class="grid-item"

        data-id="<?= $post['id']; ?>"
        data-type="<?= $post['type']; ?>"
        data-src="<?= htmlspecialchars($post['media']); ?>"
        data-text="<?= htmlspecialchars($post['description'], ENT_QUOTES); ?>"
        data-likes="<?= $post['likes'] ?? 0; ?>">

        <!-- Media Content -->
        <?php if ($post['type'] === 'image') : ?>
          <img src="<?= htmlspecialchars($post['media']); ?>" alt="Post Image" />

        <?php else: ?>
          <video src="<?= htmlspecialchars($post['media']); ?>" muted></video>
        <?php endif; ?>

        <!-- Hover Overlay -->
        <!-- <div class="overlay">
          <span>❤️ <?= htmlspecialchars($post['likes'] ?? 0); ?></span>
        </div> -->

      </div>

    <?php endforeach; ?>
  </div>

  <!-- MODAL -->
  <div class="modal" id="modal">
    <span class="close" id="closeBtn">&times;</span>

    <div class="modal-content">
      <div class="modal-media" id="modalMedia"></div>

      <div class="modal-info">
        <p id="modalText"></p>

        <!-- like button -->
        <button id="likeBtn">
          <span id="heartIcon">🤍</span>
          <span id="likeCount">0</span>
        </button>
        <!-- like btn end -->
      </div>
    </div>
  </div>

  <div>
    <span>
      <a href="https://wa.me/2349126334061"
        target="_blank"
        rel="noopener noreferrer"
        class="whatsapp-float"
        title="Chat with us on WhatsApp">
        <i class="fab fa-whatsapp"></i>
      </a>
    </span>
  </div>
  <footer class="footer">
    <div class="footer-content">

      <h3 class="footer-logo">Urban Garden Insta!</h3>

      <p class="footer-text">
        A modern content showcase platform for visual storytelling.
      </p>

      <div class="footer-links">
        <a href="#"
          target="_blank"
          rel="noopener noreferrer"
          title="DM us on Instagram" disable>
          <i class="fab fa-instagram"></i>
        </a>
        <a href="#"
          target="_blank"
          rel="noopener noreferrer"
          title="Follow us on Facebook">
          <i class="fab fa-facebook"></i>
        </a>
        <a href="#"
          target="_blank"
          rel="noopener noreferrer"
          title="Follow us on TikTok">
          <i class="fab fa-tiktok"></i>
        </a>
        <a href="https://wa.me/2349126334061"
          target="_blank"
          rel="noopener noreferrer"
          title="Chat with us on WhatsApp">
          <i class="fab fa-whatsapp"></i>
        </a>
      </div>

      <p class="footer-copy">
        © <span id="year"></span> Urban Insta. All rights reserved. | YungTech Design.
      </p>

    </div>
  </footer>

  <script src="script.js"></script>
  <script>
    document.getElementById("year").textContent = new Date().getFullYear();
  </script>

</body>

<script>
  const footer = document.querySelector(".footer");

  window.addEventListener("scroll", () => {
    if (window.scrollY > window.innerHeight * 0.4) {
      footer.classList.add("show");
    } else {
      footer.classList.remove("show");
    }
  });
</script>

</html>