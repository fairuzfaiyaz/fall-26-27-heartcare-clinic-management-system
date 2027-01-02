/* ==========================================================================
   lab-dashboard.js - keeps the four numbers of the dashboard fresh.
   Every 30 seconds it asks api/lab-counts.php, so a new order of a doctor
   shows up without reloading the page.
   ========================================================================== */
async function refreshCounts() {
  try {
    const response = await fetch("api/lab-counts.php");
    if (!response.ok) {
      return;
    }
    const counts = await response.json();
    // <span data-lab-count="pending"> gets counts.pending, and so on
    document.querySelectorAll("[data-lab-count]").forEach(function (box) {
      box.textContent = counts[box.dataset.labCount];
    });
  } catch (error) {
    // No connection: the old numbers stay and the next try comes in 30 s
  }
}

setInterval(refreshCounts, 30000);
