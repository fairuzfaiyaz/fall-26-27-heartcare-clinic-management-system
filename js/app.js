/* ==========================================================================
   HeartCare Clinic - app.js (loaded by every page)
   JavaScript here only changes the page (DOM) and checks forms before they
   are sent. The data itself comes from PHP and MySQL, and PHP checks every
   form again on the server.

   1. Menus (sidebar on dashboards, top menu on the home page)
   2. Messages, confirm boxes, show/hide panels, print buttons
   3. Password fields (show/hide and Caps Lock warning)
   4. Live search and filters for tables and lists
   5. Form validation before submit
   6. Bar charts
   ========================================================================== */

/* ---------- 1. Menus ---------- */
function setupMenus() {
  const toggle = document.getElementById("sidebar-toggle");
  const sidebar = document.getElementById("sidebar");
  const backdrop = document.getElementById("sidebar-backdrop");

  if (toggle && sidebar) {
    toggle.addEventListener("click", function () {
      const open = sidebar.classList.toggle("is-open");
      backdrop.classList.toggle("is-open", open);
      toggle.setAttribute("aria-expanded", open);
    });
    backdrop.addEventListener("click", function () {
      sidebar.classList.remove("is-open");
      backdrop.classList.remove("is-open");
      toggle.setAttribute("aria-expanded", "false");
    });
  }

  // Home page: the "Menu" button opens the navigation on small screens
  const menuButton = document.querySelector("[data-menu-toggle]");
  const nav = document.getElementById("main-navigation");
  if (menuButton && nav) {
    menuButton.addEventListener("click", function () {
      const open = nav.classList.toggle("is-open");
      menuButton.setAttribute("aria-expanded", open);
    });
    nav.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", function () {
        nav.classList.remove("is-open");
      });
    });
  }
}

/* ---------- 2. Messages, confirm boxes, panels, print ---------- */
function setupPageActions() {
  // Close button on success / error messages, and hide them after 6 s
  document.querySelectorAll("[data-dismiss]").forEach(function (alertBox) {
    const close = alertBox.querySelector(".alert__close");
    if (close) {
      close.addEventListener("click", function () {
        alertBox.remove();
      });
    }
    if (alertBox.classList.contains("alert--success")) {
      setTimeout(function () {
        alertBox.remove();
      }, 6000);
    }
  });

  // <form data-confirm="Delete this record?"> asks before it is sent
  document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      if (!confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });

  // <button data-toggle="panel-id"> shows or hides that panel
  document.querySelectorAll("[data-toggle]").forEach(function (button) {
    button.addEventListener("click", function () {
      const panel = document.getElementById(button.dataset.toggle);
      if (!panel) {
        return;
      }
      panel.classList.toggle("is-hidden");
      if (!panel.classList.contains("is-hidden")) {
        panel.scrollIntoView({ behavior: "smooth", block: "start" });
        const first = panel.querySelector("input:not([type=hidden]), select, textarea");
        if (first) {
          first.focus({ preventScroll: true });
        }
      }
    });
  });

  // <button data-print> opens the browser's Print / Save as PDF window
  document.querySelectorAll("[data-print]").forEach(function (button) {
    button.addEventListener("click", function () {
      window.print();
    });
  });

  // <select data-autosubmit> sends its form as soon as it changes
  document.querySelectorAll("[data-autosubmit]").forEach(function (field) {
    field.addEventListener("change", function () {
      field.form.submit();
    });
  });
}

/* ---------- 3. Password fields ---------- */
function setupPasswordFields() {
  document.querySelectorAll(".password-toggle").forEach(function (button) {
    button.addEventListener("click", function () {
      const input = document.getElementById(button.dataset.target);
      const show = input.type === "password";
      input.type = show ? "text" : "password";
      button.setAttribute("aria-pressed", show);
      button.setAttribute("aria-label", show ? "Hide password" : "Show password");
      button.querySelector(".eye-open").classList.toggle("is-hidden", show);
      button.querySelector(".eye-closed").classList.toggle("is-hidden", !show);
    });
  });

  // <input data-caps="warning-id"> shows a warning while Caps Lock is on
  document.querySelectorAll("[data-caps]").forEach(function (input) {
    const warning = document.getElementById(input.dataset.caps);
    input.addEventListener("keyup", function (event) {
      const on = event.getModifierState && event.getModifierState("CapsLock");
      warning.classList.toggle("is-hidden", !on);
    });
  });
}

/* ---------- 4. Live search and filters ----------
   A list (a <tbody> or any element) has an id. Each of its rows has the
   attribute data-row, plus data-* values to filter on, for example
   <tr data-row data-status="Pending">.
   Controls that work on the list:
     <input data-search="list-id">                         text search
     <select data-filter="list-id" data-key="status">      one value
     <button class="tab" data-tab="list-id" data-key="status" data-value="Paid">
     <span data-count="list-id">                           "5 shown"     */
const listFilters = {};

function applyFilters(listId) {
  const list = document.getElementById(listId);
  if (!list) {
    return;
  }
  const state = listFilters[listId] || { text: "", values: {} };
  let shown = 0;

  list.querySelectorAll("[data-row]").forEach(function (row) {
    let visible = row.textContent.toLowerCase().includes(state.text);
    for (const key in state.values) {
      const wanted = state.values[key];
      if (wanted !== "" && row.dataset[key] !== wanted) {
        visible = false;
      }
    }
    row.classList.toggle("is-hidden", !visible);
    if (visible) {
      shown++;
    }
  });

  // "No matching records" line
  let empty = list.querySelector(".no-results");
  if (shown === 0 && !empty) {
    empty = document.createElement(list.tagName === "TBODY" ? "tr" : "div");
    empty.className = "no-results empty-row";
    const columns = list.closest("table") ? list.closest("table").rows[0].cells.length : 1;
    empty.innerHTML = list.tagName === "TBODY"
      ? '<td colspan="' + columns + '">No matching records.</td>'
      : '<p class="empty-state">No matching records.</p>';
    list.appendChild(empty);
  }
  if (empty) {
    empty.classList.toggle("is-hidden", shown > 0);
  }

  document.querySelectorAll('[data-count="' + listId + '"]').forEach(function (counter) {
    counter.textContent = shown + " shown";
  });
}

function setFilter(listId, key, value) {
  listFilters[listId] = listFilters[listId] || { text: "", values: {} };
  if (key === null) {
    listFilters[listId].text = value.trim().toLowerCase();
  } else {
    listFilters[listId].values[key] = value;
  }
  applyFilters(listId);
}

function setupFilters() {
  document.querySelectorAll("[data-search]").forEach(function (input) {
    input.addEventListener("input", function () {
      setFilter(input.dataset.search, null, input.value);
    });
  });

  document.querySelectorAll("select[data-filter]").forEach(function (select) {
    select.addEventListener("change", function () {
      setFilter(select.dataset.filter, select.dataset.key, select.value);
    });
  });

  document.querySelectorAll(".tab[data-tab]").forEach(function (tab) {
    tab.addEventListener("click", function () {
      document.querySelectorAll('.tab[data-tab="' + tab.dataset.tab + '"]').forEach(function (other) {
        other.classList.remove("is-active");
      });
      tab.classList.add("is-active");
      setFilter(tab.dataset.tab, tab.dataset.key, tab.dataset.value);
    });
  });

  // A tab that PHP marked as active (for example ?status=Pending) filters at once
  document.querySelectorAll(".tab.is-active[data-tab]").forEach(function (tab) {
    setFilter(tab.dataset.tab, tab.dataset.key, tab.dataset.value);
  });

  document.querySelectorAll("[data-count]").forEach(function (counter) {
    applyFilters(counter.dataset.count);
  });
}

/* ---------- 5. Form validation ----------
   Forms with class "js-validate" are checked here before they are sent.
   Each field lists its rules in data-rules, for example
     <input name="phone" required data-rules="phone">
   Rules: name, email, phone, password, match:otherFieldId, number,
          positive, digits4, past, future, lessthan:otherFieldId,
          notafter:otherFieldId (dates), with:otherFieldId (both or none)
   Also checked: required, minlength, and min / max of numbers and dates.
   The message goes into <small id="err-FIELDNAME">, the same element
   PHP fills when the server finds an error. */
const patterns = {
  name: /^[A-Za-z][A-Za-z .'-]{1,99}$/,
  email: /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/,
  phone: /^01[3-9][0-9]{8}$/,
  digits4: /^[0-9]{4}$/,
};

function todayString() {
  const now = new Date();
  const month = String(now.getMonth() + 1).padStart(2, "0");
  const day = String(now.getDate()).padStart(2, "0");
  return now.getFullYear() + "-" + month + "-" + day;
}

function fieldLabel(field) {
  const label = document.querySelector('label[for="' + field.id + '"]');
  return label ? label.textContent.replace("*", "").trim() : "This field";
}

// Returns an error message, or "" when the field is fine.
function checkField(field) {
  // Radio buttons (such as time slots): one of the group must be chosen
  if (field.type === "radio") {
    const picked = field.form.querySelector('input[name="' + field.name + '"]:checked');
    return field.required && !picked ? "Please choose one option." : "";
  }

  const value = field.type === "checkbox" ? field.checked : field.value.trim();
  const label = fieldLabel(field);

  if (field.required && (value === "" || value === false)) {
    return field.type === "checkbox" ? "Please tick this box to continue." : label + " is required.";
  }
  const rules = (field.dataset.rules || "").split(" ").filter(Boolean);
  if (value === "" || value === false) {
    // with:otherField - both boxes are filled in, or none of them
    for (const rule of rules) {
      const [name, arg] = rule.split(":");
      if (name === "with" && document.getElementById(arg).value.trim() !== "") {
        return "Fill this in too, or clear " + fieldLabel(document.getElementById(arg)).toLowerCase() + ".";
      }
    }
    return "";
  }

  if (field.type === "email") {
    rules.push("email");
  }

  for (const rule of rules) {
    const [name, arg] = rule.split(":");
    if (name === "name" && !patterns.name.test(value)) {
      return "Use letters, spaces, dots or hyphens only (2 to 100 characters).";
    }
    if (name === "email" && !patterns.email.test(value)) {
      return "Enter a valid email address, such as name@example.com.";
    }
    if (name === "phone" && !patterns.phone.test(value)) {
      return "Enter an 11-digit mobile number starting with 01, such as 01712345678.";
    }
    if (name === "password" && (value.length < 8 || !/[A-Za-z]/.test(value) || !/[0-9]/.test(value))) {
      return "Use at least 8 characters with at least one letter and one number.";
    }
    if (name === "match" && value !== document.getElementById(arg).value) {
      return "The passwords do not match.";
    }
    if (name === "number" && isNaN(Number(value))) {
      return label + " must be a number.";
    }
    if (name === "positive" && !(Number(value) > 0)) {
      return label + " must be greater than 0.";
    }
    if (name === "digits4" && !patterns.digits4.test(value)) {
      return "Enter exactly 4 digits.";
    }
    if (name === "past" && value > todayString()) {
      return label + " cannot be in the future.";
    }
    if (name === "future" && value < todayString()) {
      return label + " cannot be in the past.";
    }
    if (name === "notafter") {
      const last = document.getElementById(arg).value;
      if (last !== "" && value > last) {
        return "The start date must be on or before the end date.";
      }
    }
    if (name === "lessthan") {
      const other = document.getElementById(arg).value;
      if (other !== "" && Number(value) >= Number(other)) {
        return label + " must be lower than " + fieldLabel(document.getElementById(arg)).toLowerCase() + ".";
      }
    }
  }

  if (field.minLength > 0 && value.length < field.minLength) {
    return label + " needs at least " + field.minLength + " characters.";
  }
  if (field.type === "date") {
    if (field.min !== "" && value < field.min) {
      return label + " must be " + field.min + " or later.";
    }
    if (field.max !== "" && value > field.max) {
      return label + " must be " + field.max + " or earlier.";
    }
  }
  if (field.type === "number") {
    if (field.min !== "" && Number(value) < Number(field.min)) {
      return label + " must be at least " + field.min + ".";
    }
    if (field.max !== "" && Number(value) > Number(field.max)) {
      return label + " must be at most " + field.max + ".";
    }
  }
  return "";
}

function showFieldError(field, message) {
  const box = document.getElementById("err-" + field.name.replace("[]", ""));
  if (box) {
    box.textContent = message;
  }
  field.classList.toggle("is-invalid", message !== "");
}

function setupValidation() {
  document.querySelectorAll("form.js-validate").forEach(function (form) {
    // Array fields such as medicine[] are checked by their own page script
    const fields = Array.from(form.querySelectorAll("input[name], select[name], textarea[name]")).filter(function (field) {
      return !field.name.endsWith("[]");
    });

    form.addEventListener("submit", function (event) {
      let firstBad = null;
      fields.forEach(function (field) {
        if (field.disabled || !field.isConnected || field.type === "hidden" || field.closest(".is-hidden")) {
          return;
        }
        const message = checkField(field);
        showFieldError(field, message);
        if (message && !firstBad) {
          firstBad = field;
        }
      });
      if (firstBad) {
        event.preventDefault();
        firstBad.focus();
      }
    });

    // Remove the message as soon as the field becomes valid
    fields.forEach(function (field) {
      const eventName = field.tagName === "SELECT" || field.type === "checkbox" || field.type === "radio" || field.type === "date" ? "change" : "input";
      field.addEventListener(eventName, function () {
        if (field.classList.contains("is-invalid")) {
          showFieldError(field, checkField(field));
        }
      });
      field.addEventListener("blur", function () {
        if (field.value !== "") {
          showFieldError(field, checkField(field));
        }
      });
    });
  });
}

/* ---------- 6. Bar charts ----------
   PHP writes the width of a bar into data-width="40" (percent), so the
   HTML needs no style attribute. */
function setupBars() {
  document.querySelectorAll("[data-width]").forEach(function (bar) {
    bar.style.width = bar.dataset.width + "%";
  });
}

document.addEventListener("DOMContentLoaded", function () {
  setupBars();
  setupMenus();
  setupPageActions();
  setupPasswordFields();
  setupFilters();
  setupValidation();
});
