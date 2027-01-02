/* ==========================================================================
   lab-queue.js - the "Sample collected" button sends its form with fetch().
   The row then shows Processing and a link to enter the results. When
   JavaScript is off, the form is sent to index.php in the normal way.
   ========================================================================== */
async function collectSample(event) {
  event.preventDefault();
  const form = event.target;
  const row = form.closest("tr");
  const button = form.querySelector("button");
  button.disabled = true;

  try {
    const response = await fetch("api/collect-sample.php", { method: "POST", body: new FormData(form) });
    const data = await response.json();
    if (!response.ok) {
      alert(data.error);
      button.disabled = false;
      return;
    }

    const badge = row.querySelector("[data-status-cell] .badge");
    badge.textContent = data.status;
    badge.className = "badge badge--" + data.status.toLowerCase();

    const link = document.createElement("a");
    link.className = "button button--primary button--small";
    link.href = "index.php?page=lab-add-result&order=" + form.elements.order_id.value;
    link.textContent = "Enter results";
    form.replaceWith(link);
  } catch (error) {
    alert("The sample could not be saved. Please try again.");
    button.disabled = false;
  }
}

document.querySelectorAll("form.js-collect").forEach(function (form) {
  form.addEventListener("submit", collectSample);
});
