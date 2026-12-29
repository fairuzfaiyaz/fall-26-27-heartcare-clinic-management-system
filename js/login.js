/* ==========================================================================
   login.js - the "Use" buttons of the demo accounts fill the sign-in form.
   The password is checked by PHP (AuthController.php), never here.
   ========================================================================== */
document.querySelectorAll("[data-demo-email]").forEach(function (button) {
  button.addEventListener("click", function () {
    const email = document.getElementById("email");
    const password = document.getElementById("password");
    email.value = button.dataset.demoEmail;
    password.value = button.dataset.demoPassword;
    email.classList.remove("is-invalid");
    password.classList.remove("is-invalid");
    document.getElementById("err-email").textContent = "";
    document.getElementById("err-password").textContent = "";
    password.focus();
  });
});
