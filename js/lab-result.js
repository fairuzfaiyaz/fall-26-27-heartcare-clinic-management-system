/* ==========================================================================
   lab-result.js - while the technician types a result, shows whether it is
   Low, Normal or High for the range in data-low and data-high. This is only
   a preview: result_flag() in PHP decides the saved flag.
   ========================================================================== */
function showFlag(input) {
  const preview = document.querySelector('[data-flag-for="' + input.id + '"]');
  const label = document.createElement("span");
  const value = input.value.trim();

  if (value === "" || isNaN(Number(value))) {
    label.className = "muted";
    label.textContent = "No result";
  } else {
    let flag = "Normal";
    if (Number(value) < Number(input.dataset.low)) {
      flag = "Low";
    } else if (Number(value) > Number(input.dataset.high)) {
      flag = "High";
    }
    label.className = "badge badge--" + flag.toLowerCase();
    label.textContent = flag;
  }
  preview.textContent = "";
  preview.appendChild(label);
}

document.querySelectorAll("input[data-low]").forEach(function (input) {
  input.addEventListener("input", function () {
    showFlag(input);
  });
});
