/* ==========================================================================
   doctor-prescription.js - add and remove medicine lines on the
   prescription form, suggest medicines while typing, and check the lines
   before the form is sent (PHP checks them again).
   ========================================================================== */
const rows = document.getElementById("medicine-rows");
const addButton = document.getElementById("add-medicine");
const MAX_MEDICINES = 10;

// Names this doctor used before, from api/medicines.php. They go into the
// <datalist> that every medicine box uses, so the browser shows them.
let known = [];

async function suggestMedicines(text) {
  try {
    const response = await fetch("api/medicines.php?" + new URLSearchParams({ q: text }));
    if (!response.ok) {
      return;
    }
    known = await response.json();
    const list = document.getElementById("medicine-list");
    list.textContent = "";
    known.forEach(function (item) {
      list.appendChild(new Option(item.medicine));
    });
  } catch (error) {
    // Suggestions only help with typing. The form works without them.
  }
}

// A chosen suggestion also fills dosage and frequency when they are empty
function fillFromSuggestion(input) {
  const item = known.find(function (one) {
    return one.medicine === input.value;
  });
  if (!item) {
    return false;
  }
  const row = input.closest(".medicine-row");
  ["dosage", "frequency"].forEach(function (name) {
    const box = row.querySelector('[name="' + name + '[]"]');
    if (box.value === "") {
      box.value = item[name];
    }
  });
  return true;
}

if (rows && addButton) {
  rows.addEventListener("input", function (event) {
    const input = event.target;
    if (input.name === "medicine[]" && !fillFromSuggestion(input) && input.value.trim().length >= 2) {
      suggestMedicines(input.value.trim());
    }
  });

  // A new line is a copy of the first one with empty boxes
  addButton.addEventListener("click", function () {
    if (rows.children.length >= MAX_MEDICINES) {
      alert("A prescription can have at most " + MAX_MEDICINES + " medicines.");
      return;
    }
    const copy = rows.children[0].cloneNode(true);
    copy.querySelectorAll("input").forEach(function (input) {
      input.value = "";
      input.classList.remove("is-invalid");
    });
    rows.appendChild(copy);
    copy.querySelector("input").focus();
  });

  // One listener on the list handles every Remove button, also new ones
  rows.addEventListener("click", function (event) {
    const button = event.target.closest("[data-remove-row]");
    if (!button) {
      return;
    }
    const row = button.closest(".medicine-row");
    if (rows.children.length === 1) {
      row.querySelectorAll("input").forEach(function (input) {
        input.value = "";
      });
    } else {
      row.remove();
    }
  });

  // Name, dosage, frequency and duration are needed on every used line
  document.getElementById("prescription-form").addEventListener("submit", function (event) {
    let used = 0;
    let complete = true;
    rows.querySelectorAll(".medicine-row").forEach(function (row) {
      const inputs = row.querySelectorAll("input");
      const values = Array.from(inputs).map(function (input) {
        return input.value.trim();
      });
      if (values.join("") === "") {
        return;
      }
      used++;
      for (let i = 0; i < 4; i++) {
        const missing = values[i] === "";
        inputs[i].classList.toggle("is-invalid", missing);
        if (missing) {
          complete = false;
        }
      }
    });

    const message = document.getElementById("err-medicine");
    if (used === 0) {
      message.textContent = "Add at least one medicine.";
    } else if (!complete) {
      message.textContent = "Every medicine needs a name, dosage, frequency and duration.";
    } else {
      message.textContent = "";
    }
    if (message.textContent !== "") {
      event.preventDefault();
      message.scrollIntoView({ behavior: "smooth", block: "center" });
    }
  });
}
