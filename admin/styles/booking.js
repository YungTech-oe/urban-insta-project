
// ── Date summary pill ──
function updateSummary() {
    const start = document.getElementById('start_date').value;
    const end = document.getElementById('end_date').value;

    if (start && end) {
        const s = new Date(start);
        const e = new Date(end);
        const nights = Math.round((e - s) / (1000 * 60 * 60 * 24));
        const days = nights + 1;
        const fmt = {
            day: 'numeric',
            month: 'short',
            year: 'numeric'
        };

        document.getElementById('dateSummaryText').textContent =
            `${s.toLocaleDateString('en-GB', fmt)} → ${e.toLocaleDateString('en-GB', fmt)}  ·  ${days} day${days !== 1 ? 's' : ''} / ${nights} night${nights !== 1 ? 's' : ''}`;
        document.getElementById('dateSummary').style.display = 'block';
    } else {
        document.getElementById('dateSummary').style.display = 'none';
    }
}

// ── Start Date Picker ──
const startPicker = flatpickr("#start_date", {
    minDate: today,
    disable: blockedDates,
    dateFormat: "Y-m-d",
    disableMobile: true,
    onChange: function (selectedDates, dateStr) {
        // Push end date min forward to match start
        endPicker.set('minDate', dateStr);
        // Clear end if it's now invalid
        const endVal = document.getElementById('end_date').value;
        if (endVal && endVal < dateStr) endPicker.clear();
        updateSummary();
    }
});

// ── End Date Picker ──
const endPicker = flatpickr("#end_date", {
    minDate: today,
    disable: blockedDates,
    dateFormat: "Y-m-d",
    disableMobile: true,
    onChange: function () {
        updateSummary();
    }
});

// ── Guest Counter ──
const guestsInput = document.getElementById("guests");
document.getElementById("increaseGuests").addEventListener("click", () => {
    guestsInput.value = parseInt(guestsInput.value || 0) + 1;
});
document.getElementById("decreaseGuests").addEventListener("click", () => {
    const current = parseInt(guestsInput.value || 1);
    if (current > 1) guestsInput.value = current - 1;
});

// ── Reset clears flatpickr and summary too ──
document.getElementById("resetBtn").addEventListener("click", () => {
    startPicker.clear();
    endPicker.clear();
    document.getElementById('dateSummary').style.display = 'none';
});
