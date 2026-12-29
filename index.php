<?php
/* ==========================================================================
   index.php - every page of HeartCare starts here: index.php?page=NAME
   browser -> index.php -> controller -> model (MySQL) -> view -> browser
   The part before the first dash names the module: "doctor-schedule"
   belongs to controllers/DoctorController.php.
   ========================================================================== */
require_once __DIR__ . "/config/startup.php";
require_once __DIR__ . "/controllers/HomeController.php";
require_once __DIR__ . "/controllers/AuthController.php";
require_once __DIR__ . "/controllers/AdminController.php";
require_once __DIR__ . "/controllers/DoctorController.php";
require_once __DIR__ . "/controllers/PatientController.php";
require_once __DIR__ . "/controllers/LabController.php";

// Every form of the site passes this check, so no page can forget it.
if (is_post() && !csrf_is_valid($_POST["csrf_token"] ?? "")) {
    show_error_page(403, "This form has expired", "Go back, reload the page and send the form again.");
}

$page = current_page();

switch (explode("-", $page)[0]) {
    case "admin":
        admin_page($page);
        break;
    case "doctor":
        doctor_page($page);
        break;
    case "patient":
        patient_page($page);
        break;
    case "lab":
        lab_page($page);
        break;
    default:
        public_page($page);
}

function public_page($page)
{
    switch ($page) {
        case "home":
            show_home();
            break;
        case "login":
            show_login();
            break;
        case "register":
            show_register();
            break;
        case "logout":
            sign_out_user();
            break;
        default:
            show_error_page(404, "Page not found", "There is no page at this address.");
    }
}
