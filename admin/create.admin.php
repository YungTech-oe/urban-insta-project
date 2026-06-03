<?php
require "../config/db.php"; // Connection(Database) file
require "../config/session.php";

$errors = $_SESSION["errors"] ?? [];
$old = $_SESSION["old"] ?? [];
unset($_SESSION["errors"], $_SESSION["old"]);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <!-- SEO Sections -->
    <meta name="author" content="Ogah Emmanuel" />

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
    <link rel="stylesheet" href="styles/createadmin.css" />

    <title>Urban Garden admin - School Admin</title>
</head>

<body>

    <canvas id="particles"></canvas>
    <div class="bg-overlay"></div>

    <section class="login-wrapper">

        <div class="login-card">

            <h2 class="brand">Urban Garden</h2>
            <p class="subtitle">Admin Access</p>

            <form action="include/login.inc.php" method="POST">

                <div class="input-group">
                    <input type="text" name="email" required>
                    <label>Email</label>
                </div>

                <div class="input-group">
                    <input type="password" name="pwd" required>
                    <label>Password</label>
                </div>

                <button type="submit" class="login-btn">
                    Login
                </button>

            </form>

        </div>

    </section>


    <script>
        const canvas = document.getElementById("particles");
        const ctx = canvas.getContext("2d");

        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;

        let particles = [];

        for (let i = 0; i < 80; i++) {
            particles.push({
                x: Math.random() * canvas.width,
                y: Math.random() * canvas.height,
                r: Math.random() * 2,
                dx: Math.random() - 0.5,
                dy: Math.random() - 0.5
            });
        }

        function animateParticles() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            particles.forEach(p => {
                p.x += p.dx;
                p.y += p.dy;

                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fillStyle = "rgba(212,175,55,0.5)";
                ctx.fill();
            });

            requestAnimationFrame(animateParticles);
        }

        animateParticles();
    </script>

    <script>
        const card = document.querySelector(".login-card");

        document.addEventListener("mousemove", (e) => {
            let x = (window.innerWidth / 2 - e.pageX) / 25;
            let y = (window.innerHeight / 2 - e.pageY) / 25;

            card.style.transform = `rotateY(${x}deg) rotateX(${y}deg)`;
        });
    </script>

</body>

</html>