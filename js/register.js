/* ==========================================================================
   register.js - the Create Account button stays disabled until the
   terms box is ticked. Field checks are done by app.js and by PHP.
   ========================================================================== */
const terms = document.getElementById("terms");
const registerButton = document.getElementById("register-button");

function updateRegisterButton() {
  registerButton.disabled = !terms.checked;
}

terms.addEventListener("change", updateRegisterButton);
updateRegisterButton();

/* AJAX: when the visitor leaves the email field, ask PHP whether the email
   is free. The page does not reload. PHP checks again when the form is sent. */
const emailField = document.getElementById("email");

async function checkEmail() {
  const email = emailField.value.trim();
  if (checkField(emailField) !== "") {
    return;   // app.js already shows what is wrong
  }
  try {
    const response = await fetch("api/email-check.php?email=" + encodeURIComponent(email));
    const data = await response.json();
    // The visitor may have changed the field while we were waiting
    if (response.ok && !data.available && email === emailField.value.trim()) {
      showFieldError(emailField, "An account with this email already exists.");
    }
  } catch (error) {
    console.log("Email check failed", error);
  }
}

emailField.addEventListener("blur", checkEmail);
