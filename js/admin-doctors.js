/* ==========================================================================
   admin-doctors.js - the doctor table of the admin.
   fetch() asks PHP for JSON and this file builds the rows, so searching
   and the Activate / Deactivate button work without reloading the page.
   ========================================================================== */
const doctorPanel = document.getElementById("doctor-panel");
const doctorList = document.getElementById("doctor-list");
const doctorSearch = document.getElementById("doctor-search");
const doctorDepartment = document.getElementById("doctor-department");
const doctorStatus = document.getElementById("doctor-status");
const doctorCount = document.getElementById("doctor-count");
let requestNumber = 0;

// One element with a class and a text. textContent never runs HTML, so a
// name like <script> is only shown as text.
function makeElement(tag, className, text) {
  const element = document.createElement(tag);
  element.className = className;
  element.textContent = text;
  return element;
}

// A cell with a main line and, when it is not empty, a small second line
function addCell(row, main, sub) {
  const cell = document.createElement("td");
  cell.appendChild(makeElement("span", "cell-main", main));
  if (sub) {
    cell.appendChild(makeElement("span", "cell-sub", sub));
  }
  row.appendChild(cell);
}

function showMessageRow(text) {
  doctorList.textContent = "";
  const row = makeElement("tr", "empty-row", "");
  const cell = makeElement("td", "", text);
  cell.colSpan = 8;
  row.appendChild(cell);
  doctorList.appendChild(row);
}

function addDoctorRow(doctor) {
  const row = document.createElement("tr");
  addCell(row, doctor.full_name, doctor.specialization + ", " + doctor.experience_years + " yrs");
  addCell(row, doctor.email, doctor.phone);
  row.appendChild(makeElement("td", "", doctor.department));
  row.appendChild(makeElement("td", "code", doctor.license_no));
  row.appendChild(makeElement("td", "nowrap", "৳" + Number(doctor.consultation_fee).toLocaleString("en-US")));
  row.appendChild(makeElement("td", "", doctor.visits));

  const statusCell = document.createElement("td");
  statusCell.appendChild(makeElement("span", "badge badge--" + doctor.status.toLowerCase(), doctor.status));
  row.appendChild(statusCell);

  const actions = makeElement("div", "row-actions", "");
  const edit = makeElement("a", "button button--light button--small", "Edit");
  edit.href = "index.php?page=admin-doctors&edit=" + doctor.doctor_id;
  actions.appendChild(edit);

  const isActive = doctor.status === "Active";
  const toggle = makeElement("button", "button button--small " + (isActive ? "button--danger" : "button--light"), isActive ? "Deactivate" : "Activate");
  toggle.type = "button";
  toggle.addEventListener("click", function () {
    changeStatus(doctor, isActive ? "Inactive" : "Active");
  });
  actions.appendChild(toggle);

  const actionCell = document.createElement("td");
  actionCell.appendChild(actions);
  row.appendChild(actionCell);
  doctorList.appendChild(row);
}

async function loadDoctors() {
  // Answers can arrive in another order than the questions were sent.
  // Only the answer to the newest question is shown.
  requestNumber++;
  const myNumber = requestNumber;
  const query = new URLSearchParams({
    q: doctorSearch.value.trim(),
    department: doctorDepartment.value,
    status: doctorStatus.value,
  });

  try {
    const response = await fetch("api/doctors.php?" + query);
    const data = await response.json();
    if (myNumber !== requestNumber) {
      return;
    }
    if (!response.ok) {
      showMessageRow(data.error);
      return;
    }
    doctorList.textContent = "";
    data.forEach(addDoctorRow);
    if (data.length === 0) {
      showMessageRow("No matching doctors.");
    }
    doctorCount.textContent = data.length + " shown";
  } catch (error) {
    showMessageRow("The list could not be loaded. Please reload the page.");
  }
}

async function changeStatus(doctor, newStatus) {
  const question = (newStatus === "Active" ? "Activate " : "Deactivate ") + doctor.full_name + "?";
  if (!confirm(question)) {
    return;
  }
  const values = new FormData();
  values.append("doctor_id", doctor.doctor_id);
  values.append("status", newStatus);
  values.append("csrf_token", doctorPanel.dataset.token);

  try {
    const response = await fetch("api/doctor-status.php", { method: "POST", body: values });
    const data = await response.json();
    if (!response.ok) {
      alert(data.error);
    }
    loadDoctors();
  } catch (error) {
    alert("The status could not be changed. Please try again.");
  }
}

doctorSearch.addEventListener("input", loadDoctors);
doctorDepartment.addEventListener("change", loadDoctors);
doctorStatus.addEventListener("change", loadDoctors);
loadDoctors();
