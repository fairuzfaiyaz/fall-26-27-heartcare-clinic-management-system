/* ==========================================================================
   doctor-appointments.js - the Confirm button sends the form with fetch(),
   so the doctor stays at the same place in the list. When JavaScript is
   off, the same form is sent to index.php in the normal way.
   ========================================================================== */
async function confirmVisit(event) {
  event.preventDefault();
  const form = event.target;
  const row = form.closest("tr");
  const button = form.querySelector("button");
  button.disabled = true;

  try {
    const response = await fetch("api/confirm-appointment.php", { method: "POST", body: new FormData(form) });
    const data = await response.json();
    if (!response.ok) {
      alert(data.error);
      button.disabled = false;
      return;
    }

    // Show the new status and take the Confirm button away
    const badge = row.querySelector("[data-status-cell] .badge");
    badge.textContent = data.status;
    badge.className = "badge badge--" + data.status.toLowerCase();
    row.dataset.status = data.status;
    form.remove();
    applyFilters("appointment-list");
  } catch (error) {
    alert("The visit could not be confirmed. Please try again.");
    button.disabled = false;
  }
}

document.querySelectorAll("form.js-confirm-visit").forEach(function (form) {
  form.addEventListener("submit", confirmVisit);
});
