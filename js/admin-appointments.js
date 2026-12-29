/* ==========================================================================
   admin-appointments.js - when the admin picks another doctor or date in
   the correction form, the free times come from PHP without a reload.
   ========================================================================== */
const correctForm = document.getElementById("correct-form");

async function loadFreeSlots() {
  const doctor = document.getElementById("doctor_id").value;
  const date = document.getElementById("appointment_date").value;
  const appointment = document.getElementById("appointment_id").value;
  const timeList = document.getElementById("start_time");
  const oldTime = timeList.value;

  timeList.textContent = "";
  if (date === "") {
    return;
  }

  const query = new URLSearchParams({ doctor: doctor, date: date, appointment: appointment });
  try {
    const response = await fetch("api/free-slots.php?" + query);
    const slots = await response.json();
    if (!response.ok) {
      showFieldError(timeList, slots.error);
      return;
    }
    timeList.textContent = "";
    if (slots.length === 0) {
      timeList.add(new Option("No free time on this date", ""));
    }
    slots.forEach(function (slot) {
      timeList.add(new Option(slot.label, slot.value, false, slot.value === oldTime));
    });
    showFieldError(timeList, "");
  } catch (error) {
    showFieldError(timeList, "The free times could not be loaded.");
  }
}

// The form is on the page only while an appointment is being corrected
if (correctForm) {
  document.getElementById("doctor_id").addEventListener("change", loadFreeSlots);
  document.getElementById("appointment_date").addEventListener("change", loadFreeSlots);
}
