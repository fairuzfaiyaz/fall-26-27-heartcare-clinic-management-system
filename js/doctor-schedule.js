/* ==========================================================================
   doctor-schedule.js - checks the working hours before they are sent.
   validate_week() in models/WeekSchedule.php checks the same rules again.
   ========================================================================== */
const scheduleForm = document.getElementById("schedule-form");

// Returns the message for one row of the table, or "" when it is fine.
// Times such as "09:00" can be compared as text.
function checkDay(row) {
  const day = row.dataset.day;
  const value = function (name) {
    return row.querySelector('[name="' + name + "[" + day + ']"]').value;
  };
  if (!row.querySelector("input[type=checkbox]").checked) {
    return "";
  }

  const start = value("start_time");
  const end = value("end_time");
  const breakStart = value("break_start");
  const breakEnd = value("break_end");

  if (start === "" || end === "") {
    return "Enter the start and end time.";
  }
  if (start >= end) {
    return "The day must end after it starts.";
  }
  if ((breakStart === "") !== (breakEnd === "")) {
    return "Enter both break times, or leave both empty.";
  }
  if (breakStart !== "" && (breakStart >= breakEnd || breakStart <= start || breakEnd >= end)) {
    return "The break must be inside the working hours.";
  }
  return "";
}

function showDayError(row) {
  const message = checkDay(row);
  document.getElementById("err-" + row.dataset.day).textContent = message;
  return message;
}

scheduleForm.addEventListener("submit", function (event) {
  let hasError = false;
  scheduleForm.querySelectorAll("tr[data-day]").forEach(function (row) {
    if (showDayError(row) !== "") {
      hasError = true;
    }
  });
  if (hasError) {
    event.preventDefault();
  }
});

// Check a row again as soon as one of its boxes changes
scheduleForm.addEventListener("change", function (event) {
  const row = event.target.closest("tr[data-day]");
  if (row) {
    showDayError(row);
  }
});
