AOS.init({ duration: 1200, once: true });

// side bar toggle
const sidebar = document.getElementById('sidebar');
const openSidebar = document.getElementById('openSidebar');
const closeSidebar = document.getElementById('closeSidebar');

openSidebar.addEventListener('click', () => {
    sidebar.classList.add('active');
});

closeSidebar.addEventListener('click', () => {
    sidebar.classList.remove('active');
});


// ── Edit Modal ──
document.querySelectorAll(".btn-edit").forEach(btn => {
    btn.addEventListener("click", (e) => {
        e.stopPropagation();
        const id = btn.dataset.id;
        const description = btn.dataset.description;
        const src = btn.dataset.src;
        const type = btn.dataset.type;

        document.getElementById("editPostId").value = id;
        document.getElementById("editDescription").value = description;

        // Render media preview
        const preview = document.getElementById("previewMedia");
        if (type === "image") {
            preview.innerHTML = `<img src="${src}" alt="Post preview" style="max-height:260px;object-fit:contain;border-radius:8px;background:#000;width:100%">`;
        } else {
            preview.innerHTML = `<video src="${src}" controls style="max-height:260px;width:100%;border-radius:8px;background:#000"></video>`;
        }

        new bootstrap.Modal(document.getElementById("editModal")).show();
    });
});


// ── Delete Modal ──
document.querySelectorAll(".btn-delete").forEach(btn => {
    btn.addEventListener("click", (e) => {
        e.stopPropagation();
        const id = btn.dataset.id;
        const caption = btn.dataset.caption;

        document.getElementById("deletePostId").value = id;
        document.getElementById("deleteCaption").textContent = caption;

        new bootstrap.Modal(document.getElementById("deleteModal")).show();
    });
});

// ── Stop video when edit modal closes ──
document.getElementById("editModal").addEventListener("hidden.bs.modal", () => {
    const video = document.querySelector("#previewMedia video");
    if (video) { video.pause(); video.currentTime = 0; }
});


/*=====================
MANAGE ADMIN PAGE:
=====================*/
// Delete confirmation
del = document.getElementById('del');
del.addEventListener('click', function (e) {
    const response = confirm("Are you sure you want to delete Admin? Action is irreversible!");
    if (!response) {
        e.preventDefault();
    }
});