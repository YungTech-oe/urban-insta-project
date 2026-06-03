// ── Filter date pickers ──
flatpickr("#filter_date_from", { dateFormat: "Y-m-d", disableMobile: true });
flatpickr("#filter_date_to", { dateFormat: "Y-m-d", disableMobile: true });

// ── Edit modal date pickers ──
const editStartPicker = flatpickr("#editStartDate", {
    dateFormat: "Y-m-d", disableMobile: true,
    minDate: "today",
    onChange: function (_, dateStr) {
        editEndPicker.set('minDate', dateStr);
    }
});
const editEndPicker = flatpickr("#editEndDate", { dateFormat: "Y-m-d", disableMobile: true, minDate: "today" });

// ── Status Modal ──
document.querySelectorAll(".btn-status").forEach(btn => {
    btn.addEventListener("click", () => {
        document.getElementById("statusBookingId").value = btn.dataset.id;
        document.getElementById("statusSelect").value = btn.dataset.status;
        new bootstrap.Modal(document.getElementById("statusModal")).show();
    });
});

// ── Edit Modal ──
document.querySelectorAll(".btn-edit").forEach(btn => {
    btn.addEventListener("click", () => {
        document.getElementById("editBookingId").value = btn.dataset.id;
        document.getElementById("editFullname").value = btn.dataset.fullname;
        document.getElementById("editEmail").value = btn.dataset.email;
        document.getElementById("editPhone").value = btn.dataset.phone;
        document.getElementById("editEventType").value = btn.dataset.event_type;
        document.getElementById("editGuests").value = btn.dataset.guests;
        document.getElementById("editNotes").value = btn.dataset.notes;
        document.getElementById("editStatus").value = btn.dataset.status;

        editStartPicker.setDate(btn.dataset.start_date);
        editEndPicker.setDate(btn.dataset.end_date);

        new bootstrap.Modal(document.getElementById("editModal")).show();
    });
});

// ── Delete Modal ──
document.querySelectorAll(".btn-delete").forEach(btn => {
    btn.addEventListener("click", () => {
        document.getElementById("deleteBookingId").value = btn.dataset.id;
        document.getElementById("deleteClientName").textContent = btn.dataset.name;
        new bootstrap.Modal(document.getElementById("deleteModal")).show();
    });
});

// ── Stop edit modal date pickers on close ──
document.getElementById("editModal").addEventListener("hidden.bs.modal", () => {
    editStartPicker.clear();
    editEndPicker.clear();
});