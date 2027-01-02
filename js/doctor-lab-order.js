/* ==========================================================================
   doctor-lab-order.js - the order summary next to the test list.
   Ticking a test adds it to the summary and updates the total price.
   PHP calculates the real invoice from the database prices.
   ========================================================================== */
const orderForm = document.getElementById("order-form");

if (orderForm) {
  const boxes = orderForm.querySelectorAll('input[name="tests[]"]');
  const summary = document.getElementById("order-summary");
  const totalBox = document.getElementById("order-total");
  const errorBox = document.getElementById("err-tests");

  function updateSummary() {
    let total = 0;
    summary.textContent = "";

    boxes.forEach(function (box) {
      if (!box.checked) {
        return;
      }
      total += Number(box.dataset.price);
      const line = document.createElement("div");
      line.className = "list-item";
      const name = document.createElement("span");
      name.className = "list-item__body";
      name.textContent = box.dataset.name;
      const price = document.createElement("strong");
      price.textContent = "৳" + Number(box.dataset.price).toLocaleString("en-US");
      line.appendChild(name);
      line.appendChild(price);
      summary.appendChild(line);
    });

    if (total === 0) {
      const line = document.createElement("p");
      line.className = "muted";
      line.textContent = "No tests selected.";
      summary.appendChild(line);
    } else {
      errorBox.textContent = "";
    }
    totalBox.textContent = "৳" + total.toLocaleString("en-US");
  }

  boxes.forEach(function (box) {
    box.addEventListener("change", updateSummary);
  });
  updateSummary();

  orderForm.addEventListener("submit", function (event) {
    const anyChecked = Array.from(boxes).some(function (box) {
      return box.checked;
    });
    if (!anyChecked) {
      event.preventDefault();
      errorBox.textContent = "Select at least one test.";
      errorBox.scrollIntoView({ behavior: "smooth", block: "center" });
    }
  });
}
