
const grid = document.getElementById("postGrid");
const modal = document.getElementById("modal");
const modalMedia = document.getElementById("modalMedia");
const modalText = document.getElementById("modalText");
const likeCount = document.getElementById("likeCount");
const likeBtn = document.getElementById("likeBtn");
const closeBtn = document.getElementById("closeBtn");
const heartIcon = document.getElementById("heartIcon");

let currentPost = null;
let currentIndex = 0;


// ======================
// LOAD POSTS INTO GRID
// ======================

const gridItems = document.querySelectorAll(".grid-item");

// Add click listeners to each grid item
gridItems.forEach((item, index) => {
    item.addEventListener("click", () => {
        currentIndex = index;

        // Load post data from data attributes
        currentPost = {
            id: item.dataset.id,
            type: item.dataset.type,
            src: item.dataset.src,
            text: item.dataset.text,
            likes: parseInt(item.dataset.likes)
        };

        openModal();
    });
});

// ======================
// OPEN MODAL
// ======================
function openModal() {
    document.body.style.overflow = "hidden"; // Prevent background scroll

    modal.style.display = "flex";
    modal.classList.add("show");

    // BUG FIX 4: Stop any currently playing video before loading new media
    stopCurrentVideo();

    modalMedia.innerHTML = "";

    if (currentPost.type === "image") {
        modalMedia.innerHTML = `<img src="${currentPost.src}">`;
    } else {
        modalMedia.innerHTML = `<video src="${currentPost.src}" controls autoplay></video>`;
    }

    modalText.textContent = currentPost.text;

    const postKey = `liked_post_${currentPost.id}`;

    // BUG FIX 3: Read fresh like count from the grid item's data attribute (kept in sync)
    const gridItem = gridItems[currentIndex];
    currentPost.likes = parseInt(gridItem.dataset.likes);
    likeCount.textContent = currentPost.likes;

    // Set heart state based on localStorage
    if (localStorage.getItem(postKey)) {
        heartIcon.textContent = "❤️";
        likeBtn.classList.add("liked");
    } else {
        heartIcon.textContent = "🤍";
        likeBtn.classList.remove("liked");
    }
}

// Helper: stop any video currently playing in modal
function stopCurrentVideo() {
    const video = modalMedia.querySelector("video");
    if (video) {
        video.pause();
        video.currentTime = 0;
    }
}


/*=====================
    DOUBLE-TAP LIKE SECTION:
=====================*/

let lastTap = 0;
let swipeDetected = false; // BUG FIX 5: flag to separate swipe from double-tap

modalMedia.addEventListener("touchstart", () => {
    swipeDetected = false; // reset on each new touch
});

modalMedia.addEventListener("touchend", (e) => {
    if (swipeDetected) return; // BUG FIX 5: don't fire double-tap if swipe happened

    const currentTime = new Date().getTime();
    if (currentTime - lastTap < 300) {
        handleDoubleTapLike();
    }
    lastTap = currentTime;
});

// Desktop support for double-click
modalMedia.addEventListener("dblclick", () => {
    handleDoubleTapLike();
});


// Handle double-tap like action
async function handleDoubleTapLike() {
    if (!currentPost) return;

    const postKey = `liked_post_${currentPost.id}`;
    let liked = localStorage.getItem(postKey);

    // BUG FIX 1: Was inverted — should return early if ALREADY liked, not if not liked
    if (liked) return;

    try {
        const response = await fetch("admin/like.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: `post_id=${currentPost.id}&action=like`
        });

        const data = await response.json();

        if (data.status === "success") {
            likeCount.textContent = data.likes;
            currentPost.likes = data.likes;

            // BUG FIX 3: Sync updated like count back to grid item data attribute
            gridItems[currentIndex].dataset.likes = data.likes;

            localStorage.setItem(postKey, true);
            heartIcon.textContent = "❤️";
            likeBtn.classList.add("liked");

            showHeartAnimation();
        }
    } catch (error) {
        console.error("Error updating like status:", error);
    }
}


// ======================
// LIKE / UNLIKE TOGGLE
// ======================
likeBtn.addEventListener("click", async () => {
    if (!currentPost) return;

    const postKey = `liked_post_${currentPost.id}`;
    let liked = localStorage.getItem(postKey);
    let action = liked ? "unlike" : "like";

    try {
        const response = await fetch("admin/like.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: `post_id=${currentPost.id}&action=${action}`
        });

        const data = await response.json();

        if (data.status === "success") {
            likeCount.textContent = data.likes;
            currentPost.likes = data.likes;

            // BUG FIX 3: Sync updated like count back to grid item data attribute
            gridItems[currentIndex].dataset.likes = data.likes;

            if (liked) {
                localStorage.removeItem(postKey);
                heartIcon.textContent = "🤍";
                likeBtn.classList.remove("liked");
            } else {
                localStorage.setItem(postKey, true);
                heartIcon.textContent = "❤️";
                likeBtn.classList.add("liked");
            }
        }
    } catch (error) {
        console.error("Error updating like status:", error);
    }
});


// ================================
// DOUBLE CLICK ANIMATION
// ================================
function showHeartAnimation() {
    const heart = document.createElement("div");
    heart.classList.add("big-heart");
    heart.innerHTML = "❤️";

    modalMedia.appendChild(heart);

    setTimeout(() => {
        heart.remove();
    }, 600);
}

// ==========================
// SWIPE DETECTION
// ==========================
let startX = 0;

modal.addEventListener("touchstart", (e) => {
    startX = e.touches[0].clientX;
});

modal.addEventListener("touchend", (e) => {
    let endX = e.changedTouches[0].clientX;
    const diff = startX - endX;

    if (Math.abs(diff) > 50) {
        swipeDetected = true; // BUG FIX 5: mark as swipe so double-tap doesn't fire

        if (diff > 0) {
            nextPost();
        } else {
            prevPost();
        }
    }
});


// ======================
// NAVIGATION FUNCTIONS
// ======================

function nextPost() {
    if (currentIndex < gridItems.length - 1) {
        currentIndex++;
        loadPostFromGrid(currentIndex);
    }
}

function prevPost() {
    if (currentIndex > 0) {
        currentIndex--;
        loadPostFromGrid(currentIndex);
    }
}

function loadPostFromGrid(index) {
    const item = gridItems[index];
    currentPost = {
        id: item.dataset.id,
        type: item.dataset.type,
        src: item.dataset.src,
        text: item.dataset.text,
        likes: parseInt(item.dataset.likes)
    };
    openModal();
}

// ======================
// KEYBOARD NAVIGATION (bonus)
// ======================
document.addEventListener("keydown", (e) => {
    if (modal.style.display !== "flex") return;

    if (e.key === "ArrowRight") nextPost();
    if (e.key === "ArrowLeft") prevPost();
    if (e.key === "Escape") closeModal();
});


// ======================
// CLOSE MODAL
// ======================
closeBtn.addEventListener("click", closeModal);
modal.addEventListener("click", (e) => {
    if (e.target === modal) closeModal();
});

function closeModal() {
    document.body.style.overflow = "auto";

    modal.classList.remove("show");

    setTimeout(() => {
        modal.style.display = "none";
    }, 300);

    // Stop video if playing
    stopCurrentVideo();
}
