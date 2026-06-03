<?php
require_once "../config/db.php";
require_once "../config/session.php";

$success = $_SESSION["success"] ?? '';
unset($_SESSION["success"]);

?>

<!DOCTYPE html>
<html lang="en">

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
    <link rel="stylesheet" href="styles/login.css" />

    <title>Admin - Login</title>
</head>

<body>
    <!-- Navigation Section -->

    <div class="bg-overlay"></div>

    <section class="login-wrapper">

        <div class="login-card">

            <h2 class="brand">Urban Garden</h2>
            <p class="subtitle">Admin Access</p>

            <form action="include/login.inc.php" method="POST">

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert error">
                        <?= htmlspecialchars($_GET['error']) ?>
                    </div>
                <?php endif; ?>

                <div class="input-group">
                    <input type="text" name="email" required>
                    <label>Email</label>
                </div>

                <div class="input-group">
                    <input type="password" name="pwd" required>
                    <label>Password</label>
                </div>

                <button type="submit" name="submit" class="login-btn">
                    Login
                </button>

            </form>

        </div>

    </section>

    <!-- JS: Bootstrap nd AOS Library -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</body>

</html>